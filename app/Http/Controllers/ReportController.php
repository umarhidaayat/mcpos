<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Transaction;
use App\Models\Branch;
use App\Models\Currency;
use App\Models\Expense;         
use App\Models\InitialCapital;
use App\Models\EquityMutation;
use App\Models\ChartOfAccount;
use App\Models\JournalItem;
use App\Models\User; 
use App\Services\AccountingService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class ReportController extends Controller
{
    // =======================================================================
    // BAGIAN 1: LAPORAN OPERASIONAL (MUTASI KASIR & STOK)
    // =======================================================================

    /**
     * 1. MUTASI HARIAN
     * Laporan detail kas masuk/keluar dan pergerakan stok valas per hari.
     */
public function mutasiHarian(Request $request)
    {
        $user = Auth::user();
        $filterDate = $request->input('date', date('Y-m-d'));
        $filterShift = $request->input('shift', 'all'); 
        
        $branches = Branch::all();
        
        // --- LOGIC CABANG FINAL (Berdasarkan User.php) ---
        if ($user->role === 'admin') {
            $branchId = $request->input('branch_id');
        } else {
            // Ambil cabang pertama dari relasi branches()
            // Menggunakan optional() agar tidak error jika kasir belum di-assign cabang
            $branchId = optional($user->branches->first())->id;
        }
        
        $userId = $request->input('user_id');

        // A. List Kasir (Gunakan withoutGlobalScopes agar admin bisa lihat semua user)
        $activeCashiers = [];
        if ($user->role === 'admin') {
            $activeCashiers = User::whereHas('transactions', function($q) use ($filterDate, $branchId) {
                $q->whereDate('created_at', $filterDate);
                if($branchId) $q->where('branch_id', $branchId);
            })->get();
        }

        // B. Modal Awal (Gunakan withoutGlobalScopes agar Kasir bisa lihat inputan Admin)
        $lastCapital = InitialCapital::withoutGlobalScopes()
                        ->whereDate('date', '<=', $filterDate)
                        ->when($branchId, fn($q) => $q->where('branch_id', $branchId))
                        ->orderBy('date', 'desc')
                        ->first();

        $startCash = $lastCapital ? $lastCapital->amount : 0;
        $checkpointStocks = ($lastCapital && $lastCapital->forex_stocks) ? $lastCapital->forex_stocks : [];
        $checkpointDate = $lastCapital ? $lastCapital->date : '2000-01-01';

        // C. Hitung Rollover (Gunakan withoutGlobalScopes agar saldo estafet kasir lain terbaca)
        if ($filterDate > $checkpointDate) {
            $prevTrx = Transaction::withoutGlobalScopes()
                        ->whereDate('created_at', '>', $checkpointDate)
                        ->whereDate('created_at', '<', $filterDate);
            
            if($branchId) $prevTrx->where('branch_id', $branchId);
            
            $startCash += ((clone $prevTrx)->where('type', 'sell')->sum('total_idr') - (clone $prevTrx)->where('type', 'buy')->sum('total_idr'));
            
            // Asumsi Expense juga butuh withoutGlobalScopes jika ada scope user
            $prevCost = Expense::withoutGlobalScopes()
                        ->whereDate('date', '>', $checkpointDate)
                        ->whereDate('date', '<', $filterDate);
            if($branchId) $prevCost->where('branch_id', $branchId);
            $startCash -= $prevCost->sum('amount');
        }

        // D. Transaksi Hari Ini (Gunakan withoutGlobalScopes -> SOLUSI UTAMA)
        $qTrx = Transaction::withoutGlobalScopes()->whereDate('created_at', $filterDate);
        
        if($branchId) $qTrx->where('branch_id', $branchId);
        
        // Filter user_id HANYA jika Admin yang minta. Kasir melihat SEMUA (satu cabang).
        if ($user->role === 'admin' && $userId) {
            $qTrx->where('user_id', $userId);
        }

        $transactions = $qTrx->get();

        $cashIn  = $transactions->where('type', 'sell')->sum('total_idr');
        $cashOut = $transactions->where('type', 'buy')->sum('total_idr');
        
        // E. Biaya Operasional
        $qCost = Expense::withoutGlobalScopes()->whereDate('date', $filterDate);
        if($branchId) $qCost->where('branch_id', $branchId);
        $operationalCosts = $qCost->get();
        $expense = $operationalCosts->sum('amount');
        
        // F. Hitung Mutasi Stok Valas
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

            // Rollover Stok (Gunakan withoutGlobalScopes)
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
                    $totalValPrev = ($qtyAwal * $rateModal) + $idrPrevBuy;
                    $totalQtyPrev = $qtyAwal + $qtyPrevBuy;
                    if($totalQtyPrev > 0) $rateModal = $totalValPrev / $totalQtyPrev; 
                }
                $qtyAwal = $qtyAwal + $qtyPrevBuy - $qtyPrevSell;
            }

            // Mutasi Hari Ini (Dari variable $transactions yang sudah withoutGlobalScopes)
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

        return view('admin.reports.harian', compact('filterDate', 'filterShift', 'branchId', 'branches', 'brankas', 'valuation', 'currencyReport', 'operationalCosts', 'activeCashiers', 'userId')); 
    }

    /**
     * 2. MUTASI BULANAN
     * Laporan rekapitulasi performa bulanan (Profit Gross, Valuasi, dll).
     */
    public function monthlyMutation(Request $request)
    {
        $month = $request->input('month', date('m'));
        $year  = $request->input('year', date('Y'));
        
        $user = Auth::user();
        $branches = Branch::all();
        
        // ============================================================
        // 1. LOGIKA "STAMP" (DETEKSI CABANG SESUAI PILIHAN LOGIN)
        // ============================================================
        $branchId = null;

        if ($user->role === 'admin') {
            // Jika Admin: Ambil dari filter dropdown
            $branchId = $request->input('branch_id');
        } else {
            // Jika Kasir: PRIORITAS UTAMA -> Ambil dari SESSION (Stamp Login)
            if (session()->has('cashier_session.branch_id')) {
                $branchId = session('cashier_session.branch_id');
            } 
            
            // BACKUP: Jika Session hilang tapi DB masih aktif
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
        
        $filterMonth = $month; 
        $filterYear = $year;   

        $startDate = Carbon::createFromDate($year, $month, 1)->startOfDay();
        $endDate   = $startDate->copy()->endOfMonth()->endOfDay();

        // ============================================================
        // 2. QUERY DATA (GUNAKAN WITHOUT GLOBAL SCOPES)
        // ============================================================

        // Cari Modal Awal (Checkpoint terdekat sebelum/pada akhir bulan ini)
        // Pakai withoutGlobalScopes() agar Kasir bisa lihat modal inputan Admin
        $lastCapital = InitialCapital::withoutGlobalScopes()
                        ->whereDate('date', '<=', $endDate)
                        ->when($branchId, function($q) use ($branchId){ $q->where('branch_id', $branchId); })
                        ->orderBy('date', 'desc')
                        ->first();

        $startCash = $lastCapital ? $lastCapital->amount : 0;
        $checkpointDate = $lastCapital ? $lastCapital->date : '2000-01-01';
        $checkpointStocks = ($lastCapital && $lastCapital->forex_stocks) ? $lastCapital->forex_stocks : [];

        // Rollover Saldo Kas (Jika Modal ada di masa lalu)
        if ($startDate > $checkpointDate) {
            $prevTrx = Transaction::withoutGlobalScopes()
                        ->whereDate('created_at', '>', $checkpointDate)
                        ->whereDate('created_at', '<', $startDate); 
            
            if($branchId) $prevTrx->where('branch_id', $branchId);
            
            $startCash += ((clone $prevTrx)->where('type', 'sell')->sum('total_idr') - (clone $prevTrx)->where('type', 'buy')->sum('total_idr'));
            
            $prevCost = Expense::withoutGlobalScopes()
                        ->whereDate('date', '>', $checkpointDate)
                        ->whereDate('date', '<', $startDate);
            
            if($branchId) $prevCost->where('branch_id', $branchId);
            $startCash -= $prevCost->sum('amount');
        }

        // Ambil Data Bulan Ini
        // Filter where('branch_id', $branchId) adalah KUNCI agar data sesuai Stamp Login
        $qTrx = Transaction::withoutGlobalScopes()->whereBetween('created_at', [$startDate, $endDate]);
        
        if ($branchId) {
            $qTrx->where('branch_id', $branchId);
        } else {
            // Safety: Jika Kasir belum pilih cabang (login error), jangan tampilkan data
            if($user->role !== 'admin') $qTrx->where('id', 0);
        }

        $transactions = $qTrx->get();

        $cashIn  = $transactions->where('type', 'sell')->sum('total_idr');
        $cashOut = $transactions->where('type', 'buy')->sum('total_idr');
        
        $qCost = Expense::withoutGlobalScopes()->whereBetween('date', [$startDate, $endDate]);
        if ($branchId) $qCost->where('branch_id', $branchId);
        $expense = $qCost->sum('amount');

        $endCash = $startCash + $cashIn - $cashOut - $expense;
        
        // Hitung Valas
        $customOrder = ['USD', 'AUD', 'EUR', 'GBP', 'CHF', 'JPY', 'SGD', 'CAD', 'MYR', 'NZD', 'HKD', 'CNY', 'BND', 'SAR', 'AED', 'THB', 'PHP', 'SEK', 'NOK', 'DKK', 'KRW', 'TWD'];
        $currencies = Currency::where('is_active', 1)->get()->sortBy(fn($m) => array_search($m->code, $customOrder) === false ? 999 : array_search($m->code, $customOrder));

        $currencyReport = [];
        $valStartTotal = 0; 
        $valEndTotal = 0;

        foreach ($currencies as $curr) {
            $code = $curr->code;
            
            $stockData = $checkpointStocks[$code] ?? ['qty' => 0, 'rate' => 0];
            $qtyAwal = $stockData['qty'];
            $rateModal = $stockData['rate'];

            // Rollover Stok (Wajib withoutGlobalScopes + Filter Branch)
            if ($startDate > $checkpointDate) {
                $prevStockTrx = Transaction::withoutGlobalScopes()
                                ->where('currency', $code)
                                ->whereDate('created_at', '>', $checkpointDate)
                                ->whereDate('created_at', '<', $startDate);
                
                if($branchId) $prevStockTrx->where('branch_id', $branchId);
                
                $qtyPrevBuy = (clone $prevStockTrx)->where('type', 'buy')->sum('amount_foreign');
                $qtyPrevSell = (clone $prevStockTrx)->where('type', 'sell')->sum('amount_foreign');
                $idrPrevBuy = (clone $prevStockTrx)->where('type', 'buy')->sum('total_idr');

                if ($qtyPrevBuy > 0) {
                    $totalValPrev = ($qtyAwal * $rateModal) + $idrPrevBuy;
                    $totalQtyPrev = $qtyAwal + $qtyPrevBuy;
                    if ($totalQtyPrev > 0) $rateModal = $totalValPrev / $totalQtyPrev;
                }
                $qtyAwal = $qtyAwal + $qtyPrevBuy - $qtyPrevSell;
            }

            $valStartItem = $qtyAwal * $rateModal;
            $valStartTotal += $valStartItem;

            // Transaksi Bulan Ini (Sudah difilter di atas)
            $trxCurr = $transactions->where('currency', $code);
            $beliQty = $trxCurr->where('type', 'buy')->sum('amount_foreign');
            $beliIdr = $trxCurr->where('type', 'buy')->sum('total_idr');
            $jualQty = $trxCurr->where('type', 'sell')->sum('amount_foreign');
            $jualIdr = $trxCurr->where('type', 'sell')->sum('total_idr');

            $qtyAkhir = $qtyAwal + $beliQty - $jualQty;

            $avgRate = $rateModal;
            if ($beliQty > 0) {
                $totalVal = ($qtyAwal * $rateModal) + $beliIdr;
                $totalQty = $qtyAwal + $beliQty;
                if ($totalQty > 0) $avgRate = $totalVal / $totalQty;
            }

            $valEndItem = $qtyAkhir * $avgRate;
            $valEndTotal += $valEndItem;

            $profit = $jualIdr - ($jualQty * $avgRate); 

            $currencyReport[] = [
                'currency' => $code,
                'code' => $code,
                'name' => $curr->name,
                'awal' => ['qty' => $qtyAwal, 'rate' => $rateModal, 'total' => $valStartItem],
                'beli' => ['qty' => $beliQty, 'total' => $beliIdr],
                'jual' => ['qty' => $jualQty, 'total' => $jualIdr],
                'akhir' => ['qty' => $qtyAkhir, 'avgRate' => $avgRate, 'valuation' => $valEndItem],
                'profit_gross' => $profit
            ];
        }

        $brankas = [
            'start' => $startCash,
            'in' => $cashIn,
            'out' => $cashOut,
            'expense' => $expense,
            'end' => $endCash,
            'start_asset' => $startCash + $valStartTotal,
            'end_asset' => $endCash + $valEndTotal
        ];

        $valuation = ['start' => $valStartTotal, 'end' => $valEndTotal];

        return view('admin.reports.bulanan', compact(
            'currencyReport', 'month', 'year', 'filterMonth', 'filterYear', 
            'branches', 'branchId', 'valuation', 'brankas'
        ));
    }

    // =======================================================================
    // BAGIAN 2: BIAYA OPERASIONAL (INPUT + JURNAL OTOMATIS)
    // =======================================================================

    public function biayaOperasional(Request $request) {
        $month = $request->input('month', date('m'));
        $year = $request->input('year', date('Y'));
        $date = $request->input('date', date('Y-m-d'));
        
        $user = Auth::user();
        $branchId = ($user->role === 'admin') ? $request->input('branch_id') : ($user->branches->first()->id ?? null);

        $query = Expense::whereMonth('date', $month)->whereYear('date', $year);
        if ($branchId) $query->where('branch_id', $branchId);
        
        $expenses = $query->orderBy('date', 'desc')->get();
        $total = $expenses->sum('amount'); 
        
        return view('admin.reports.operational_cost', compact('expenses', 'month', 'year', 'date', 'total'));
    }

    public function biayaStore(Request $request) {
        $request->validate([
            'name' => 'required|string|max:255',
            'amount' => 'required|numeric|min:0',
            'date' => 'required|date',
            'category' => 'required|string',
            'branch_id' => 'nullable|exists:branches,id'
        ]);
        
        $user = Auth::user();
        $branchId = ($user->role === 'admin') ? $request->input('branch_id') : ($user->branches->first()->id ?? null);

        // 1. Simpan ke Database Expense
        $expense = Expense::create([
            'name' => strtoupper($request->name),
            'amount' => $request->amount,
            'date' => $request->date,
            'category' => $request->category,
            'description' => $request->description ?? '-',
            'branch_id' => $branchId,
            'created_by' => $user->id,
        ]);

        // 2. Jurnal Otomatis (Debit Beban, Kredit Kas)
        AccountingService::recordExpense($expense);

        return back()->with('success', 'Biaya Operasional Berhasil Disimpan & Dijurnalkan!');
    }
    /**
     * UPDATE: Mengedit Biaya Operasional & Jurnalnya
     */
    public function biayaUpdate(Request $request, $id)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'amount' => 'required|numeric|min:0',
            'date' => 'required|date',
            'category' => 'required|string',
        ]);

        $expense = Expense::findOrFail($id);
        
        // 1. Update Data di Tabel Expenses
        $expense->update([
            'name' => strtoupper($request->name),
            'amount' => $request->amount,
            'date' => $request->date,
            'category' => $request->category,
            'description' => $request->description ?? '-',
        ]);

        // 2. Update Jurnal Akuntansi Otomatis (PENTING!)
        // Ini akan merevisi angka di Laporan Laba Rugi secara otomatis
        AccountingService::updateExpenseJournal($expense);

        return back()->with('success', 'Data Biaya Berhasil Diperbarui!');
    }

    /**
     * DESTROY: Menghapus Biaya Operasional & Jurnalnya
     */
    public function biayaDestroy($id)
    {
        $expense = Expense::findOrFail($id);
        
        // 1. Hapus Jurnal Akuntansi Dulu (PENTING!)
        // Agar Laporan Laba Rugi bersih dari biaya ini
        AccountingService::deleteExpenseJournal($id);

        // 2. Baru Hapus Data Biaya dari Tabel Expenses
        $expense->delete();

        return back()->with('success', 'Data Biaya Berhasil Dihapus.');
    }
    
    // =======================================================================
    // BAGIAN 3: LAPORAN KEUANGAN (AKUNTANSI - BASED ON JOURNAL)
    // =======================================================================

    /**
     * 3. LABA RUGI (PROFIT & LOSS)
     * Mengambil data dari Jurnal Akuntansi (Revenue & Expense)
     */
    public function labaRugi(Request $request)
    {
        $month = $request->input('month', date('m'));
        $year  = $request->input('year', date('Y'));
        
        $user = Auth::user();
        $branches = Branch::all(); // Ini memperbaiki error $branches
        $branchId = ($user->role === 'admin') ? $request->input('branch_id') : ($user->branches->first()->id ?? null);
        
        // 1. Hitung Penjualan & Pembelian (Dari Tabel Transaksi) untuk HPP
        $transactions = Transaction::whereMonth('created_at', $month)->whereYear('created_at', $year);
        if($branchId) $transactions->where('branch_id', $branchId);
        $transactions = $transactions->get();

        $totalPenjualan = $transactions->where('type', 'sell')->sum('total_idr'); // Memperbaiki error $totalPenjualan
        $totalPembelian = $transactions->where('type', 'buy')->sum('total_idr');
        
        // 2. Hitung Beban (Dari Jurnal / Expense)
        $expenses = Expense::whereMonth('date', $month)
                        ->whereYear('date', $year)
                        ->when($branchId, fn($q) => $q->where('branch_id', $branchId))
                        ->select('category', DB::raw('SUM(amount) as total'))
                        ->groupBy('category')
                        ->get();
        $totalBeban = $expenses->sum('total');

        // 3. Hitung Valuasi Stok untuk HPP
        $startDate = "$year-$month-01";
        
        // Ambil Modal Checkpoint
        $lastCapital = InitialCapital::whereDate('date', '<=', $startDate)
                        ->when($branchId, fn($q) => $q->where('branch_id', $branchId))
                        ->orderBy('date', 'desc')->first();
        
        $checkpointDate = $lastCapital ? $lastCapital->date : '2000-01-01';
        $checkpointStocks = ($lastCapital && $lastCapital->forex_stocks) ? $lastCapital->forex_stocks : [];
        
        $valuasiAwalBulan = 0; 
        $nilaiStokAkhir = 0;
        $currencies = Currency::where('is_active', 1)->get();
        
        foreach($currencies as $curr){
            $code = $curr->code;
            $stockData = $checkpointStocks[$code] ?? ['qty' => 0, 'rate' => 0];
            $qtyAwal = $stockData['qty']; 
            $rateModal = $stockData['rate'];
            
            // Rollover Valuasi Awal
            if ($startDate > $checkpointDate) {
                $prev = Transaction::where('currency', $code)
                            ->whereDate('created_at', '>', $checkpointDate)
                            ->whereDate('created_at', '<', $startDate);
                if($branchId) $prev->where('branch_id', $branchId);
                
                $qtyPrevBuy = (clone $prev)->where('type', 'buy')->sum('amount_foreign');
                $qtyPrevSell = (clone $prev)->where('type', 'sell')->sum('amount_foreign');
                $idrPrevBuy = (clone $prev)->where('type', 'buy')->sum('total_idr');

                if ($qtyPrevBuy > 0) {
                    $rateModal = (($qtyAwal * $rateModal) + $idrPrevBuy) / ($qtyAwal + $qtyPrevBuy);
                }
                $qtyAwal = $qtyAwal + $qtyPrevBuy - $qtyPrevSell;
            }
            $valuasiAwalBulan += ($qtyAwal * $rateModal);

            // Hitung Akhir
            $trx = $transactions->where('currency', $code);
            $beliQty = $trx->where('type', 'buy')->sum('amount_foreign');
            $beliIdr = $trx->where('type', 'buy')->sum('total_idr');
            $jualQty = $trx->where('type', 'sell')->sum('amount_foreign');
            
            $qtyAkhir = $qtyAwal + $beliQty - $jualQty;
            $avgRate = $rateModal;
            if ($beliQty > 0) { 
                $avgRate = (($qtyAwal * $rateModal) + $beliIdr) / ($qtyAwal + $beliQty);
            }
            $nilaiStokAkhir += ($qtyAkhir * $avgRate);
        }

        // 4. Kalkulasi Final
        $hpp = $valuasiAwalBulan + $totalPembelian - $nilaiStokAkhir;
        $grossProfit = $totalPenjualan - $hpp;
        $netProfit = $grossProfit - $totalBeban;

        // Siapkan data Revenue & Expense untuk list detail (jika view butuh loop)
        $revenues = collect([]); // Opsional jika view pakai ini
        
        return view('admin.reports.profit_loss', compact(
            'month', 'year', 'branches', 
            'totalPenjualan', 'totalPembelian', 'totalBeban', 
            'valuasiAwalBulan', 'nilaiStokAkhir', 'grossProfit', 'netProfit',
            'expenses', 'revenues'
        ));
    }

    /**
     * 4. NERACA (BALANCE SHEET)
     * Snapshot posisi keuangan perusahaan (Aset = Kewajiban + Modal)
     */
   public function neraca(Request $request)
    {
        // 1. Ambil Input Tahun (Default Tahun Ini)
        $year = $request->input('year', date('Y'));
        
        // 2. Set Tanggal Cut-Off (Per 31 Desember Tahun Tersebut)
        // Neraca adalah akumulasi dari awal berdiri sampai detik ini.
        $date = \Carbon\Carbon::createFromDate($year, 12, 31)->endOfDay(); 

        // 3. Ambil Data Akun dari Jurnal
        $accounts = ChartOfAccount::whereIn('type', ['ASSET', 'LIABILITY', 'EQUITY'])
            ->with(['journalItems' => function($q) use ($date) {
                $q->whereHas('journalEntry', function($je) use ($date) {
                    $je->whereDate('date', '<=', $date); // Ambil semua jurnal s/d 31 Des
                });
            }])
            ->get();

        // 4. Hitung Saldo Per Kategori
        $assets = $accounts->where('type', 'ASSET');
        $totalAssets = 0;
        foreach ($assets as $acc) {
            if ($acc->normal_balance == 'DEBIT') {
                $acc->balance = $acc->journalItems->sum('debit') - $acc->journalItems->sum('credit');
            } else { 
                // Kontra Aset (Misal: Akum. Penyusutan)
                $acc->balance = ($acc->journalItems->sum('credit') - $acc->journalItems->sum('debit')) * -1;
            }
            $totalAssets += $acc->balance;
        }

        $liabilities = $accounts->where('type', 'LIABILITY');
        $totalLiabilities = 0;
        foreach ($liabilities as $acc) {
            $acc->balance = $acc->journalItems->sum('credit') - $acc->journalItems->sum('debit');
            $totalLiabilities += $acc->balance;
        }

        $equities = $accounts->where('type', 'EQUITY');
        $totalEquity = 0;
        foreach ($equities as $acc) {
            $acc->balance = $acc->journalItems->sum('credit') - $acc->journalItems->sum('debit');
            $totalEquity += $acc->balance;
        }

        // 5. Hitung Laba Ditahan (Revenue - Expense s/d 31 Des)
        // Ini wajib agar Balance Sheet seimbang
        $revenueTotal = JournalItem::whereHas('chartOfAccount', fn($q) => $q->where('type', 'REVENUE'))
                        ->whereHas('journalEntry', fn($q) => $q->whereDate('date', '<=', $date))
                        ->sum(DB::raw('credit - debit'));
                        
        $expenseTotal = JournalItem::whereHas('chartOfAccount', fn($q) => $q->where('type', 'EXPENSE'))
                        ->whereHas('journalEntry', fn($q) => $q->whereDate('date', '<=', $date))
                        ->sum(DB::raw('debit - credit'));

        $currentEarnings = $revenueTotal - $expenseTotal;
        $totalPasiva = $totalLiabilities + $totalEquity + $currentEarnings;

        return view('admin.reports.balance_sheet', compact(
            'year', 'date', // Kirim Tahun & Tanggal Cutoff
            'assets', 'totalAssets', 
            'liabilities', 'totalLiabilities', 
            'equities', 'totalEquity', 
            'currentEarnings', 'totalPasiva'
        ));
    }

    /**
     * 5. PERUBAHAN EKUITAS
     * Laporan history modal, laba bersih, dan prive.
     */
    public function ekuitas(Request $request) {
        $month = $request->input('month', date('m'));
        $year = $request->input('year', date('Y'));
        
        $startDate = Carbon::createFromDate($year, $month, 1)->startOfDay();
        $endDate   = $startDate->copy()->endOfMonth()->endOfDay();

        // 1. Modal Awal (Saldo Akun Equity SEBELUM bulan ini)
        $equityAccounts = ChartOfAccount::where('type', 'EQUITY')->get();
        $modalAwal = 0;
        
        foreach($equityAccounts as $acc) {
            $balance = JournalItem::where('account_id', $acc->id)
                ->whereHas('journalEntry', fn($q) => $q->whereDate('date', '<', $startDate))
                ->sum(DB::raw('credit - debit'));
            $modalAwal += $balance;
        }
        
        // Tambahkan Laba Ditahan dari periode LALU
        $prevRev = JournalItem::whereHas('chartOfAccount', fn($q) => $q->where('type', 'REVENUE'))
                    ->whereHas('journalEntry', fn($q) => $q->whereDate('date', '<', $startDate))->sum(DB::raw('credit - debit'));
        $prevExp = JournalItem::whereHas('chartOfAccount', fn($q) => $q->where('type', 'EXPENSE'))
                    ->whereHas('journalEntry', fn($q) => $q->whereDate('date', '<', $startDate))->sum(DB::raw('debit - credit'));
        $labaDitahanAwal = $prevRev - $prevExp;
        $modalAwal += $labaDitahanAwal;

        // 2. Laba Bersih BULAN INI
        $currRev = JournalItem::whereHas('chartOfAccount', fn($q) => $q->where('type', 'REVENUE'))
                    ->whereHas('journalEntry', fn($q) => $q->whereBetween('date', [$startDate, $endDate]))->sum(DB::raw('credit - debit'));
        $currExp = JournalItem::whereHas('chartOfAccount', fn($q) => $q->where('type', 'EXPENSE'))
                    ->whereHas('journalEntry', fn($q) => $q->whereBetween('date', [$startDate, $endDate]))->sum(DB::raw('debit - credit'));
        $labaBersihBulanIni = $currRev - $currExp;

        // 3. Mutasi Manual (Prive/Setor) dari tabel EquityMutation
        // (Digunakan untuk menampilkan rincian di tabel View)
        $mutations = EquityMutation::whereMonth('date', $month)->whereYear('date', $year)->get();
        $totalSetor = $mutations->where('type', 'SETOR_MODAL')->sum('amount');
        $totalPrive = $mutations->where('type', 'PRIVE')->sum('amount');

        // Modal Akhir = Awal + Laba + Setor - Prive
        // (Catatan: Total Prive/Setor di sini hanya dari tabel mutasi manual. 
        // Jika Anda sudah menjurnal Prive/Setor via Jurnal Umum, maka logic $modalAwal di atas sudah mencakupnya secara otomatis).
        $modalAkhir = $modalAwal + $labaBersihBulanIni + $totalSetor - $totalPrive;
        
        return view('admin.reports.equity', compact(
            'mutations', 'month', 'year', 
            'modalAwal', 'labaBersihBulanIni', 
            'totalSetor', 'totalPrive', 'modalAkhir'
        ));
    }

    public function ekuitasStore(Request $request) {
        $request->validate(['date'=>'required|date','type'=>'required','amount'=>'required|numeric']);
        
        // Simpan History
        EquityMutation::create($request->all());
        
        // Opsional: Bisa ditambahkan jurnal otomatis di sini jika diinginkan.
        // AccountingService::recordEquityMutation(...);

        return back()->with('success', 'Mutasi Ekuitas Berhasil Disimpan');
    }

    public function ekuitasDestroy($id) {
        EquityMutation::findOrFail($id)->delete();
        return back()->with('success', 'Data dihapus');
    }
}