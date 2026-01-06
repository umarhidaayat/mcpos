<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Transaction;
use App\Models\Currency;
use App\Models\CashierSession;
use App\Models\DttotList;
use App\Models\Expense;
use App\Services\AccountingService; // <--- PENTING: Import Service Akuntansi
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class TransactionController extends Controller
{
    /**
     * Menampilkan Halaman Input Transaksi
     */
    public function index()
    {
        // 1. Ambil Mata Uang yang AKTIF
        $currencies = Currency::where('is_active', 1)->orderBy('code', 'asc')->get(); 
        
        // 2. Cek Sesi Kasir (Wajib ada sesi aktif)
        $sessionData = session('cashier_session');
        
        // Jika sesi browser hilang, coba cek database (restore sesi)
        if (!$sessionData) {
            $lastSession = CashierSession::where('user_id', Auth::id())
                            ->where('status', 'active')
                            ->latest('start_time')
                            ->first();

            if ($lastSession) {
                session([
                    'cashier_session' => [
                        'id' => $lastSession->id,
                        'branch_id' => $lastSession->branch_id,
                        'branch_name' => $lastSession->branch->name ?? 'CABANG',
                        'shift' => $lastSession->shift,
                    ]
                ]);
                $sessionData = session('cashier_session');
            } else {
                // Jika tidak ada sesi sama sekali, tendang ke halaman pilih shift
                return redirect()->route('cashier.dashboard');
            }
        }

        // 3. Ambil Histori Transaksi Hari Ini (Untuk tabel bawah)
        $todayTransactions = Transaction::where('cashier_session_id', $sessionData['id'] ?? 0)
                                ->orderBy('created_at', 'desc')
                                ->get();

        // 4. AMBIL DATA PELANGGAN LAMA UNTUK AUTOCOMPLETE
        $existingCustomers = Transaction::select(
                                'customer_name', 
                                'customer_identity_no', 
                                'customer_id_type', 
                                'customer_address', 
                                'customer_job', 
                                'customer_country'
                            )
                            ->whereNotNull('customer_name')
                            ->whereNotNull('customer_identity_no')
                            ->orderBy('created_at', 'desc') 
                            ->get()
                            ->unique('customer_identity_no') 
                            ->values();

        // Data dummy untuk testing jika database kosong (Opsional, bisa dihapus jika sudah live)
        if ($existingCustomers->isEmpty()) {
            $existingCustomers = collect([
                [
                    'customer_name' => 'ANTON WIJAYA (CONTOH)',
                    'customer_identity_no' => '3510029384820001',
                    'customer_id_type' => 'KTP',
                    'customer_address' => 'JL. SUDIRMAN NO. 5, JAKARTA',
                    'customer_job' => 'WIRASWASTA',
                    'customer_country' => 'INDONESIA'
                ]
            ]);
        }

        return view('cashier.transactions.index', compact('currencies', 'sessionData', 'todayTransactions', 'existingCustomers'));
    }

    /**
     * Proses Simpan Transaksi (Multi Item) + AUTO JURNAL
     */
    public function store(Request $request)
    {
        // 1. Validasi Input
        $request->validate([
            'items' => 'required|array|min:1',
            'items.*.currency_code' => 'required|exists:currencies,code',
            'items.*.amount_foreign' => 'required|numeric|min:0.01',
            'items.*.rate' => 'required|numeric|min:1',
            'items.*.type' => 'required|in:buy,sell',
            
            // Data Nasabah (Wajib untuk regulasi)
            'customer_name' => 'required|string',
            'customer_identity_no' => 'required|string',
            'source_of_funds' => 'required|string',
            'transaction_purpose' => 'required|string',
        ]);

        // 2. CEK DTTOT (DATABASE TERORIS)
        $dttotMatch = DttotList::where('name', 'LIKE', '%'.$request->customer_name.'%')->first();
        
        if ($dttotMatch) {
            return back()->with('dttot_block', [
                'name' => $request->customer_name,
                'match' => $dttotMatch->name,
                'source' => $dttotMatch->source_doc ?? 'Database Pemerintah'
            ])->withInput();
        }

        // 3. Generate Kode Transaksi Satu untuk Semua Item
        $trxCode = 'TRX-' . strtoupper(Str::random(6));
        $sessionData = session('cashier_session');

        DB::beginTransaction();
        try {
            $totalIDRAll = 0;

            foreach ($request->items as $item) {
                $totalIDR = $item['amount_foreign'] * $item['rate'];
                $totalIDRAll += $totalIDR;

                // A. Simpan Data Transaksi (Untuk Kasir)
                $transaction = Transaction::create([
                    'transaction_code' => $trxCode,
                    'branch_id' => $sessionData['branch_id'],
                    'user_id' => Auth::id(),
                    'cashier_session_id' => $sessionData['id'],
                    
                    'type' => $item['type'],
                    'currency' => $item['currency_code'],
                    'amount_foreign' => $item['amount_foreign'],
                    'rate' => $item['rate'],
                    'total_idr' => $totalIDR,

                    // Data Nasabah
                    'no_nota' => $request->no_nota ?? $trxCode,
                    'customer_name' => strtoupper($request->customer_name),
                    'customer_identity_no' => $request->customer_identity_no,
                    'customer_id_type' => $request->customer_id_type,
                    'customer_address' => strtoupper($request->customer_address),
                    'customer_job' => strtoupper($request->customer_job),
                    'customer_country' => strtoupper($request->customer_country),
                    'source_of_funds' => $request->source_of_funds,
                    'transaction_purpose' => $request->transaction_purpose,
                ]);

                // B. Simpan Jurnal Akuntansi (Untuk Laporan Keuangan)
                // Service ini otomatis mencatat Debit/Kredit sesuai jenis transaksi
                AccountingService::recordTransaction($transaction);
            }

            DB::commit();

            return redirect()->route('transaction.index')
                             ->with('transaction_success', 'Transaksi Berhasil Disimpan & Dijurnalkan. Total: Rp ' . number_format($totalIDRAll));

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withErrors(['msg' => 'Terjadi kesalahan sistem: ' . $e->getMessage()])->withInput();
        }
    }

    /**
     * Hapus Transaksi
     */
    public function destroy($id)
    {
        $trx = Transaction::findOrFail($id);
        
        // Pastikan hanya bisa hapus transaksi sesi sendiri
        if ($trx->user_id != Auth::id()) {
            return back()->withErrors(['msg' => 'Anda tidak berhak menghapus transaksi orang lain!']);
        }

        // Hapus Transaksi (Jurnal akan tertinggal jika tidak dihapus manual, 
        // tapi untuk keamanan audit biasanya jurnal dibiarkan atau dibuat jurnal pembalik. 
        // Untuk tahap ini kita hapus transaksi saja agar laporan mutasi kasir rapi).
        $trx->delete();

        return back()->with('success', 'Data transaksi berhasil dihapus.');
    }

    /**
     * Proses Tutup Shift (End Shift)
     */
    public function endShift(Request $request)
    {
        $sessionData = session('cashier_session');
        
        if ($sessionData) {
            $currentSession = CashierSession::find($sessionData['id']);

            if ($currentSession && $currentSession->status == 'active') {
                // 1. HITUNG SALDO AKHIR REAL-TIME
                
                // A. Modal Awal (Estafet dari sesi sebelumnya)
                $startCash = $currentSession->start_cash; 
                
                // B. Hitung Transaksi (Hanya milik sesi ini)
                $trx = Transaction::where('cashier_session_id', $currentSession->id)->get();
                $cashIn  = $trx->where('type', 'sell')->sum('total_idr');
                $cashOut = $trx->where('type', 'buy')->sum('total_idr');
                
                // C. Hitung Biaya (Pengeluaran selama sesi ini berlangsung)
                $expenses = Expense::where('branch_id', $currentSession->branch_id)
                            ->whereBetween('created_at', [$currentSession->start_time, now()])
                            ->sum('amount');

                // D. Saldo Akhir
                $endCash = $startCash + $cashIn - $cashOut - $expenses;

                // 2. UPDATE DATABASE (Simpan End Cash & Tutup Status)
                $currentSession->update([
                    'end_cash' => $endCash, 
                    'status' => 'closed',
                    'end_time' => now()
                ]);
            }

            // 3. LOGOUT SESSION BROWSER
            session()->forget('cashier_session');
        }

        return redirect()->route('cashier.dashboard')->with('success', 'Shift berhasil ditutup. Laporan tersimpan.');
    }
}