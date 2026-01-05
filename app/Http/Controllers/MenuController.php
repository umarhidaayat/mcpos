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

        $activeCashiers = [];
        $userId = $request->input('user_id');

        if ($user->role === 'admin') {
            $activeCashiersQuery = Transaction::select('user_id')->distinct()->whereDate('created_at', $filterDate);
            if ($request->input('branch_id')) {
                $activeCashiersQuery->where('branch_id', $request->input('branch_id'));
            }
            $activeCashierIds = $activeCashiersQuery->pluck('user_id');
            $activeCashiers = User::whereIn('id', $activeCashierIds)->get();

            if ($userId) {
                $query->where('user_id', $userId);
            }
        }

        $transactions = $query->get();
        $branchId = $request->input('branch_id'); 

        return view('admin.customers.index', compact('transactions', 'filterDate', 'branches', 'branchId', 'activeCashiers', 'userId'));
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
        $filterShift = $request->input('shift', 'all'); 
        
        $branches = Branch::all();
        $branchId = ($user->role === 'admin') ? $request->input('branch_id') : ($user->branches->first()->id ?? null);
        $userId = $request->input('user_id');

        // Cari List Kasir
        $activeCashiers = [];
        if ($user->role === 'admin') {
            $cashierIds = Transaction::whereDate('created_at', $filterDate)
                            ->when($branchId, fn($q) => $q->where('branch_id', $branchId))
                            ->pluck('user_id')->unique();
            $activeCashiers = User::whereIn('id', $cashierIds)->get();
        }

        // Ambil Modal Awal
        $lastCapital = InitialCapital::whereDate('date', '<=', $filterDate)
                        ->when($branchId, fn($q) => $q->where('branch_id', $branchId))
                        ->orderBy('date', 'desc')
                        ->first();

        $startCash = $lastCapital ? $lastCapital->amount : 0;
        $checkpointStocks = ($lastCapital && $lastCapital->forex_stocks) ? $lastCapital->forex_stocks : [];
        $checkpointDate = $lastCapital ? $lastCapital->date : '2000-01-01';

        // Rollover
        if ($filterDate > $checkpointDate) {
            $prevTrx = Transaction::whereDate('created_at', '>', $checkpointDate)->whereDate('created_at', '<', $filterDate);
            if($branchId) $prevTrx->where('branch_id', $branchId);
            $startCash += ((clone $prevTrx)->where('type', 'sell')->sum('total_idr') - (clone $prevTrx)->where('type', 'buy')->sum('total_idr'));
            
            $prevCost = Expense::whereDate('date', '>', $checkpointDate)->whereDate('date', '<', $filterDate);
            if($branchId) $prevCost->where('branch_id', $branchId);
            $startCash -= $prevCost->sum('amount');
        }

        // Transaksi Hari Ini
        $qTrx = Transaction::whereDate('created_at', $filterDate);
        if($branchId) $qTrx->where('branch_id', $branchId);
        if ($user->role === 'admin' && $userId) $qTrx->where('user_id', $userId);
        $transactions = $qTrx->get();

        $cashIn  = $transactions->where('type', 'sell')->sum('total_idr');
        $cashOut = $transactions->where('type', 'buy')->sum('total_idr');
        
        $qCost = Expense::whereDate('date', $filterDate);
        if($branchId) $qCost->where('branch_id', $branchId);
        $operationalCosts = $qCost->get();
        $expense = $operationalCosts->sum('amount');
        
        // Hitung Stok Valas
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

            if ($filterDate > $checkpointDate) {
                $prevStockTrx = Transaction::where('currency', $code)->whereDate('created_at', '>', $checkpointDate)->whereDate('created_at', '<', $filterDate);
                if($branchId) $prevStockTrx->where('branch_id', $branchId);
                
                $qtyPrevBuy = (clone $prevStockTrx)->where('type', 'buy')->sum('amount_foreign');
                $qtyPrevSell = (clone $prevStockTrx)->where('type', 'sell')->sum('amount_foreign');
                $idrPrevBuy = (clone $prevStockTrx)->where('type', 'buy')->sum('total_idr');
                
                if ($qtyPrevBuy > 0) {
                    $rateModal = (($qtyAwal * $rateModal) + $idrPrevBuy) / ($qtyAwal + $qtyPrevBuy); 
                }
                $qtyAwal = $qtyAwal + $qtyPrevBuy - $qtyPrevSell;
            }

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

    // ==========================================
    // 4. HAPUS DATA NASABAH (Hanya Admin)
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

        $transaction->delete();
        return back()->with('success', 'Data transaksi nasabah berhasil dihapus.');
    }
}