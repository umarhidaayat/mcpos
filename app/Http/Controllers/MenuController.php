<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Transaction; 
use App\Models\Branch; 
use App\Models\InitialCapital;
use App\Models\Expense;
use App\Models\Currency;
use App\Models\CashierSession;
use App\Models\User; // Ditambahkan agar tidak error saat memanggil model User
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class MenuController extends Controller
{
    // ==========================================
    // 1. DATA NASABAH
    // ==========================================
    public function nasabah(Request $request)
    {
        $user = Auth::user();
        $filterDate = $request->input('date', date('Y-m-d'));
        $branches = Branch::all(); 
        
        $query = Transaction::orderBy('created_at', 'desc');

        if ($user->role === 'admin') {
            $query->whereDate('created_at', $filterDate);
            if ($request->input('branch_id')) {
                $query->where('branch_id', $request->input('branch_id'));
            }
        } else {
            if (session()->has('cashier_session')) {
                $query->where('cashier_session_id', session('cashier_session.id'));
            } else {
                $query->whereDate('created_at', $filterDate)
                      ->where('branch_id', $user->branches->first()->id ?? null);
            }
        }

        // Filter user_id (Kasir tertentu)
        $userId = $request->input('user_id');
        if ($user->role === 'admin' && $userId) {
            $query->where('user_id', $userId);
        }

        // --- UPDATE PENTING DI SINI ---
        // Kita ambil datanya, lalu Grouping berdasarkan No Nota
        // Agar di tampilan nanti 1 Nota = 1 Baris
        $rawTransactions = $query->get();
        $transactions = $rawTransactions->groupBy('no_nota');

        // Logic Filter Dropdown Kasir (Sama seperti sebelumnya)
        $activeCashiers = [];
        if ($user->role === 'admin') {
            $activeCashierIds = Transaction::whereDate('created_at', $filterDate)
                                ->when($request->branch_id, function($q) use ($request) {
                                    return $q->where('branch_id', $request->branch_id);
                                })
                                ->pluck('user_id')
                                ->unique();
            $activeCashiers = User::whereIn('id', $activeCashierIds)->get();
        }

        $branchId = $request->input('branch_id'); 

        return view('admin.customers.index', compact('transactions', 'filterDate', 'branches', 'branchId', 'activeCashiers', 'userId', 'rawTransactions'));
    }

    // ==========================================
    // 2. DATA KYC (ANALISIS RISIKO NASABAH) - REVISI GROUPING
    // ==========================================
    public function kyc(Request $request) 
    {
        $month = $request->input('month', date('m')); 
        $year = $request->input('year', date('Y'));
        
        // 1. Ambil Data & Grouping Berdasarkan Identitas Unik
        // Kita jumlahkan Volume & Frekuensi di level Database agar performa cepat
        $kycData = Transaction::select(
                        'customer_name', 
                        'customer_identity_no', 
                        'customer_country', 
                        'customer_address', 
                        'customer_job',
                        DB::raw('COUNT(*) as freq'), 
                        DB::raw('SUM(total_idr) as total_volume')
                    )
                    ->whereMonth('created_at', $month)
                    ->whereYear('created_at', $year)
                    ->whereNotNull('customer_name')
                    ->groupBy(
                        'customer_name', 
                        'customer_identity_no', 
                        'customer_country', 
                        'customer_address', 
                        'customer_job'
                    )
                    ->orderByDesc('total_volume') // Urutkan dari yg transaksinya terbesar
                    ->get();

        // 2. Analisis Risiko Per Nasabah
        $kycData->map(function ($row) {
            
            // INDIKATOR RISIKO (Bisa disesuaikan dengan SOP Perusahaan)
            // HIGH: Jika Transaksi > 100 Juta ATAU Frekuensi > 10x sebulan
            // MEDIUM: Jika Transaksi > 50 Juta ATAU Frekuensi > 5x sebulan
            
            $riskLevel = 'LOW';
            $riskColor = 'green';
            $action = 'Wajar';

            if ($row->total_volume >= 100000000 || $row->freq >= 10) {
                $riskLevel = 'HIGH';
                $riskColor = 'red';
                $action = 'Lapor LTKT';
            } elseif ($row->total_volume >= 50000000 || $row->freq >= 5) {
                $riskLevel = 'MEDIUM';
                $riskColor = 'yellow';
                $action = 'Pantau';
            }

            $row->risk_level = $riskLevel;
            $row->risk_color = $riskColor;
            $row->action = $action;

            return $row;
        });

        return view('admin.customers.kyc', compact('month', 'year', 'kycData'));
    }

    // ==========================================
    // 3. MUTASI HARIAN
    // ==========================================
    public function mutasiHarian(Request $request)
    {
        $user = Auth::user();
        $filterDate = $request->input('date', date('Y-m-d'));
        
        // ============================================================
        // 1. LOGIKA "STAMP" (DETEKSI CABANG SESUAI PILIHAN LOGIN)
        // ============================================================
        $branchId = null;

        if ($user->role === 'admin') {
            // Jika Admin: Ambil dari filter dropdown di layar
            $branchId = $request->input('branch_id');
        } else {
            // Jika Kasir: AMBIL DARI SESI LOGIN (STAMP)
            if (session()->has('cashier_session.branch_id')) {
                $branchId = session('cashier_session.branch_id');
            } 
            
            // BACKUP: Jika Session hilang tapi di DB masih aktif
            if (!$branchId) {
                $activeSession = \App\Models\CashierSession::where('user_id', $user->id)
                                    ->where('status', 'active')
                                    ->latest()
                                    ->first();
                if ($activeSession) {
                    $branchId = $activeSession->branch_id;
                }
            }
        }

        // ============================================================
        // 2. QUERY DATA (DENGAN WITHOUT GLOBAL SCOPES)
        // ============================================================
        
        $branches = Branch::all();
        $userId = $request->input('user_id');

        // A. LIST KASIR (Untuk Admin)
        $activeCashiers = [];
        if ($user->role === 'admin') {
            $activeCashiers = User::whereHas('transactions', function($q) use ($filterDate, $branchId) {
                $q->withoutGlobalScopes(); 
                $q->whereDate('created_at', $filterDate);
                if($branchId) $q->where('branch_id', $branchId);
            })->get();
        }

        // B. MODAL AWAL
        $lastCapital = InitialCapital::withoutGlobalScopes()
                        ->whereDate('date', '<=', $filterDate)
                        ->when($branchId, fn($q) => $q->where('branch_id', $branchId))
                        ->orderBy('date', 'desc')
                        ->first();

        $startCash = $lastCapital ? $lastCapital->amount : 0;
        $checkpointStocks = ($lastCapital && $lastCapital->forex_stocks) ? $lastCapital->forex_stocks : [];
        $checkpointDate = $lastCapital ? $lastCapital->date : '2000-01-01';

        // C. ROLLOVER (SALDO KEMARIN)
        if ($filterDate > $checkpointDate) {
            $prevTrx = Transaction::withoutGlobalScopes()
                        ->whereDate('created_at', '>', $checkpointDate)
                        ->whereDate('created_at', '<', $filterDate);
            
            if($branchId) $prevTrx->where('branch_id', $branchId);
            
            $startCash += ((clone $prevTrx)->where('type', 'sell')->sum('total_idr') - (clone $prevTrx)->where('type', 'buy')->sum('total_idr'));
            
            $prevCost = Expense::withoutGlobalScopes()
                        ->whereDate('date', '>', $checkpointDate)
                        ->whereDate('date', '<', $filterDate);
            if($branchId) $prevCost->where('branch_id', $branchId);
            $startCash -= $prevCost->sum('amount');
        }

        // D. TRANSAKSI HARI INI
        $qTrx = Transaction::withoutGlobalScopes()->whereDate('created_at', $filterDate);
        
        if($branchId) {
            $qTrx->where('branch_id', $branchId);
        } else {
            // Safety: Jika Kasir/Admin belum pilih cabang, kosongkan data
            if($user->role !== 'admin') $qTrx->where('id', 0);
        }

        if ($user->role === 'admin' && $userId) {
            $qTrx->where('user_id', $userId);
        }

        $transactions = $qTrx->get();

        $cashIn  = $transactions->where('type', 'sell')->sum('total_idr');
        $cashOut = $transactions->where('type', 'buy')->sum('total_idr');
        
        // E. BIAYA OPERASIONAL
        $qCost = Expense::withoutGlobalScopes()->whereDate('date', $filterDate);
        if($branchId) $qCost->where('branch_id', $branchId);
        $operationalCosts = $qCost->get();
        $expense = $operationalCosts->sum('amount');
        
        // F. HITUNG STOK VALAS
        $customOrder = ['USD', 'AUD', 'EUR', 'GBP', 'CHF', 'JPY', 'SGD', 'CAD', 'MYR', 'NZD', 'HKD', 'CNY', 'BND', 'SAR', 'AED', 'THB', 'PHP', 'SEK', 'NOK', 'DKK', 'KRW', 'TWD'];
        $currencies = Currency::where('is_active', 1)->get()->sortBy(fn($m) => array_search($m->code, $customOrder) === false ? 999 : array_search($m->code, $customOrder));

        $currencyReport = [];
        $valStartTotal = 0; 
        $valEndTotal = 0;

        foreach($currencies as $curr) {
            $code = $curr->code;
            $stockData = $checkpointStocks[$code] ?? ['qty' => 0, 'rate' => 0];
            $qtyAwal = $stockData['qty'];
            $rateModal = $stockData['rate'];

            // Rollover Stok
            if ($filterDate > $checkpointDate) {
                $prevStockTrx = Transaction::withoutGlobalScopes()
                                ->where('currency', $code)
                                ->whereDate('created_at', '>', $checkpointDate)
                                ->whereDate('created_at', '<', $filterDate);
                if($branchId) $prevStockTrx->where('branch_id', $branchId);
                
                $qtyPrevBuy = (clone $prevStockTrx)->where('type', 'buy')->sum('amount_foreign');
                $qtyPrevSell = (clone $prevStockTrx)->where('type', 'sell')->sum('amount_foreign');
                $idrPrevBuy = (clone $prevStockTrx)->where('type', 'buy')->sum('total_idr');
                
                if ($qtyPrevBuy > 0) {
                    $rateModal = (($qtyAwal * $rateModal) + $idrPrevBuy) / ($qtyAwal + $qtyPrevBuy); 
                }
                $qtyAwal = $qtyAwal + $qtyPrevBuy - $qtyPrevSell;
            }

            // Hitung Hari Ini
            $trxCurr = $transactions->where('currency', $code);
            $beliQty = $trxCurr->where('type', 'buy')->sum('amount_foreign');
            $beliIdr = $trxCurr->where('type', 'buy')->sum('total_idr');
            $jualQty = $trxCurr->where('type', 'sell')->sum('amount_foreign');
            
            $qtyAkhir = $qtyAwal + $beliQty - $jualQty;
            $avgRate = $rateModal; 
            if ($beliQty > 0) {
                $avgRate = (($qtyAwal * $rateModal) + $beliIdr) / ($qtyAwal + $beliQty);
            }

            $valStartItem = $qtyAwal * $rateModal;  
            $valEndItem   = $qtyAkhir * $avgRate;   
            
            $valStartTotal += $valStartItem;
            $valEndTotal += $valEndItem;

            $currencyReport[] = [
                'currency' => $code,
                'awal'     => ['qty' => $qtyAwal, 'rate' => $rateModal, 'total' => $valStartItem],
                'beli'     => ['qty' => $beliQty, 'total' => $beliIdr],
                'jual'     => ['qty' => $jualQty, 'total' => $trxCurr->where('type', 'sell')->sum('total_idr')],
                'akhir'    => ['qty' => $qtyAkhir, 'avgRate' => $avgRate, 'valuation' => $valEndItem]
            ];
        }

        $endCashOnly = $startCash + $cashIn - $cashOut - $expense;

        $brankas = [
            'start' => $startCash,
            'in' => $cashIn,
            'out' => $cashOut,
            'expense' => $expense,
            'end' => $endCashOnly,
            'start_asset' => $startCash + $valStartTotal, 
            'end_asset' => $endCashOnly + $valEndTotal,
            'end_valas' => $valEndTotal
        ];

        $valuation = ['start' => $valStartTotal, 'end' => $valEndTotal];

        // FIX: Hapus $filterShift dari compact di bawah ini
        return view('admin.reports.harian', compact('filterDate', 'branchId', 'branches', 'brankas', 'valuation', 'currencyReport', 'operationalCosts', 'activeCashiers', 'userId')); 
    }

    // ==========================================
    // 4. HAPUS DATA NASABAH (UPDATE: HAPUS PER NOTA)
    // ==========================================
    public function destroy($id)
    {
        if (Auth::user()->role !== 'admin') {
            return back()->with('error', 'Anda tidak memiliki akses untuk menghapus data.');
        }

        $transaction = Transaction::find($id);

        if (!$transaction) {
            return back()->with('error', 'Data tidak ditemukan.');
        }

        // UPDATE: Hapus SEMUA item dengan No Nota yang sama
        // Agar tidak ada data "yatim" yang tertinggal
        $count = Transaction::where('no_nota', $transaction->no_nota)->count();
        Transaction::where('no_nota', $transaction->no_nota)->delete();

        return back()->with('success', "Data transaksi berhasil dihapus ({$count} item dalam nota ini dibersihkan).");
    }
}