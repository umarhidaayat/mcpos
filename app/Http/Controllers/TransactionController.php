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
     * PROSES SIMPAN TRANSAKSI (PERBAIKAN LOGIC)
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
            
            // Data Nasabah
            'customer_name' => 'required|string',
            'customer_identity_no' => 'required|string',
            'source_of_funds' => 'required|string',
            'transaction_purpose' => 'required|string',
        ]);

        // 2. CEK DTTOT
        $dttotMatch = DttotList::where('name', 'LIKE', '%'.$request->customer_name.'%')->first();
        if ($dttotMatch) {
            return back()->with('dttot_block', [
                'name' => $request->customer_name,
                'match' => $dttotMatch->name,
                'source' => $dttotMatch->source_doc ?? 'Database Pemerintah'
            ])->withInput();
        }

        // ====================================================================
        // PERBAIKAN DI SINI:
        // ====================================================================
        
        // A. Generate "NO NOTA" (Satu Nota untuk Banyak Item)
        // Jika user tidak isi manual, kita buatkan otomatis sekali saja di luar loop
        $fixedNota = $request->no_nota;
        if (!$fixedNota) {
            // Contoh format Nota: INV-TAHUNBULANTANGGAL-RANDOM (INV-20250106-X9A)
            $fixedNota = 'INV-' . date('Ymd') . '-' . strtoupper(Str::random(4));
        }

        $sessionData = session('cashier_session');

        DB::beginTransaction();
        try {
            $totalIDRAll = 0;

            foreach ($request->items as $item) {
                // B. Generate "KODE TRANSAKSI UNIK" (Per Baris Item)
                // Ini digenerate DI DALAM LOOP agar setiap baris punya ID unik untuk Jurnal
                $uniqueTrxCode = 'TRX-' . strtoupper(Str::random(8));

                $totalIDR = $item['amount_foreign'] * $item['rate'];
                $totalIDRAll += $totalIDR;

                // C. Simpan Data Transaksi
                $transaction = Transaction::create([
                    // Gunakan kode unik ini untuk sistem internal/jurnal
                    'transaction_code' => $uniqueTrxCode, 
                    
                    // Gunakan No Nota yang sama untuk semua item ini (agar nanti bisa dikelompokkan saat cetak)
                    'no_nota' => $fixedNota, 

                    'branch_id' => $sessionData['branch_id'],
                    'user_id' => Auth::id(),
                    'cashier_session_id' => $sessionData['id'],
                    
                    'type' => $item['type'],
                    'currency' => $item['currency_code'],
                    'amount_foreign' => $item['amount_foreign'],
                    'rate' => $item['rate'],
                    'total_idr' => $totalIDR,

                    // Data Nasabah
                    'customer_name' => strtoupper($request->customer_name),
                    'customer_identity_no' => $request->customer_identity_no,
                    'customer_id_type' => $request->customer_id_type,
                    'customer_address' => strtoupper($request->customer_address),
                    'customer_job' => strtoupper($request->customer_job),
                    'customer_country' => strtoupper($request->customer_country),
                    'source_of_funds' => $request->source_of_funds,
                    'transaction_purpose' => $request->transaction_purpose,
                ]);

                // D. Simpan Jurnal Akuntansi
                // Sekarang aman, karena $transaction->transaction_code selalu unik setiap putaran loop
                AccountingService::recordTransaction($transaction);
            }

            DB::commit();

            return redirect()->route('transaction.index')
                             ->with('transaction_success', 'Transaksi Berhasil. Total: Rp ' . number_format($totalIDRAll) . '. No Nota: ' . $fixedNota);

        } catch (\Exception $e) {
            DB::rollBack();
            // Tampilkan error lengkap untuk debugging jika masih ada masalah
            return back()->withErrors(['msg' => 'Gagal Menyimpan: ' . $e->getMessage()])->withInput();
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