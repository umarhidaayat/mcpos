<?php

namespace App\Services;

use App\Models\JournalEntry;
use App\Models\JournalItem;
use App\Models\ChartOfAccount;
use App\Models\Transaction; // Perlu akses transaksi lama untuk hitung rata-rata
use App\Models\InitialCapital; // Perlu akses modal awal
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AccountingService
{
    /**
     * Mencatat Jurnal Otomatis untuk Transaksi Valas (Jual/Beli)
     */
    public static function recordTransaction($transaction)
    {
        // 1. Buat Header Jurnal
        $entry = JournalEntry::create([
            'date' => $transaction->created_at,
            'reference_no' => $transaction->transaction_code, 
            'description' => "Transaksi {$transaction->type} {$transaction->currency} - {$transaction->customer_name}",
            'branch_id' => $transaction->branch_id,
            'created_by' => $transaction->user_id,
        ]);

        // 2. Ambil Akun-Akun Penting
        $kasAccount = ChartOfAccount::where('code', '1-1002')->first()->id ?? null; // Kas Kasir
        $persediaanAccount = ChartOfAccount::where('code', '1-1010')->first()->id ?? null; // Persediaan Valas
        $pendapatanAccount = ChartOfAccount::where('code', '4-1001')->first()->id ?? null; // Pendapatan Jual
        $hppAccount = ChartOfAccount::where('code', '5-1000')->first()->id ?? null; // HPP Valas (BEBAN)

        if (!$kasAccount || !$persediaanAccount || !$pendapatanAccount || !$hppAccount) return; 

        if ($transaction->type == 'buy') {
            // ==========================================
            // BELI VALAS (Stok Nambah, Uang Keluar)
            // ==========================================
            
            // Debit: Persediaan Valas Bertambah (ASET NAIK)
            JournalItem::create([
                'journal_entry_id' => $entry->id,
                'account_id' => $persediaanAccount,
                'debit' => $transaction->total_idr, // Sebesar uang yang kita keluarkan
                'credit' => 0
            ]);

            // Kredit: Kas Kasir Berkurang (ASET TURUN)
            JournalItem::create([
                'journal_entry_id' => $entry->id,
                'account_id' => $kasAccount,
                'debit' => 0,
                'credit' => $transaction->total_idr
            ]);

        } else {
            // ==========================================
            // JUAL VALAS (Stok Berkurang, Uang Masuk)
            // ==========================================
            
            // --- BAGIAN A: TERIMA DUIT (Harga Jual) ---
            
            // Debit: Kas Kasir Bertambah (Sebesar Total Rupiah yang diterima dari nasabah)
            JournalItem::create([
                'journal_entry_id' => $entry->id,
                'account_id' => $kasAccount,
                'debit' => $transaction->total_idr, 
                'credit' => 0
            ]);

            // Kredit: Pendapatan Penjualan (Sebesar Total Rupiah)
            JournalItem::create([
                'journal_entry_id' => $entry->id,
                'account_id' => $pendapatanAccount,
                'debit' => 0,
                'credit' => $transaction->total_idr
            ]);

            // --- BAGIAN B: BARANG KELUAR (Harga Modal / HPP) ---
            // INI YANG KEMARIN HILANG! Kita harus kurangi stok di Neraca.
            
            // 1. Hitung Modal Rata-rata (Average Rate) saat ini
            $currentAvgRate = self::calculateAverageRate($transaction->currency, $transaction->branch_id, $transaction->created_at);
            
            // 2. Hitung Total Nilai Modal barang yang dijual
            $totalModalBarang = $transaction->amount_foreign * $currentAvgRate;

            // Debit: Beban Pokok Penjualan / HPP (Beban Bertambah)
            JournalItem::create([
                'journal_entry_id' => $entry->id,
                'account_id' => $hppAccount,
                'debit' => $totalModalBarang,
                'credit' => 0
            ]);

            // Kredit: Persediaan Valas Berkurang (Aset Berkurang)
            JournalItem::create([
                'journal_entry_id' => $entry->id,
                'account_id' => $persediaanAccount,
                'debit' => 0,
                'credit' => $totalModalBarang
            ]);
        }
    }

    /**
     * Hitung Rate Rata-rata (Modal) Per Detik Ini
     * Agar Neraca Akurat Real-time
     */
    private static function calculateAverageRate($currencyCode, $branchId, $date)
    {
        // 1. Ambil Checkpoint Modal Terakhir
        $lastCapital = InitialCapital::where('branch_id', $branchId)
                        ->whereDate('date', '<=', $date)
                        ->orderBy('date', 'desc')
                        ->first();

        $qty = 0;
        $totalValuation = 0;

        // Ambil saldo awal dari Initial Capital (JSON stocks)
        if ($lastCapital && $lastCapital->forex_stocks) {
            $stocks = is_array($lastCapital->forex_stocks) ? $lastCapital->forex_stocks : json_decode($lastCapital->forex_stocks, true);
            if (isset($stocks[$currencyCode])) {
                $qty = $stocks[$currencyCode]['qty'];
                $rate = $stocks[$currencyCode]['rate'];
                $totalValuation = $qty * $rate;
            }
            $startDate = $lastCapital->date;
        } else {
            $startDate = '2000-01-01'; // Fallback
        }

        // 2. Ambil Transaksi BELI sejak modal terakhir s/d detik ini
        // Hanya transaksi BELI yang mempengaruhi harga modal rata-rata
        $buys = Transaction::where('branch_id', $branchId)
                    ->where('currency', $currencyCode)
                    ->where('type', 'buy')
                    ->where('created_at', '>', $startDate)
                    ->where('created_at', '<=', $date)
                    ->get();

        foreach ($buys as $buy) {
            // Rumus Weighted Average (Rata-rata Tertimbang)
            $totalValuation += $buy->total_idr; // Rupiah nambah
            $qty += $buy->amount_foreign;       // Qty nambah
        }

        // Cegah pembagian nol
        if ($qty <= 0) return 0;

        return $totalValuation / $qty; // Inilah HPP / Modal Rata-rata saat ini
    }

    // ... (Fungsi recordExpense biarkan tetap sama seperti yang lama) ...
    public static function recordExpense($expense)
    {
        // Copy paste isi function recordExpense dari file lama Anda di sini
        // Tidak ada perubahan untuk Expense
        
        $mapCategoryToCode = [
            'GAJI' => '6-1001', 'OPERASIONAL' => '6-1099', 'LISTRIK' => '6-1002',
            'AIR' => '6-1002', 'INTERNET' => '6-1002', 'SEWA' => '6-1003',
            'ATK' => '6-1004', 'PEMELIHARAAN' => '6-1005', 'TRANSPORT' => '6-1006',
            'PAJAK' => '6-1008', 'ENTERTAINMENT' => '6-1009', 'SEMBAHYANG' => '6-1010',
        ];

        $code = '6-1099';
        foreach ($mapCategoryToCode as $key => $val) {
            if (str_contains(strtoupper($expense->category), $key)) {
                $code = $val;
                break;
            }
        }
        $expenseAccount = ChartOfAccount::where('code', $code)->first() ?? ChartOfAccount::where('code', '6-1099')->first();
        $creditAccount = ChartOfAccount::where('code', '1-1002')->first(); 

        if ($expenseAccount && $creditAccount) {
            $entry = JournalEntry::create([
                'date' => $expense->date,
                'reference_no' => 'EXP-' . Str::random(6),
                'description' => $expense->name . ' (' . $expense->category . ')',
                'branch_id' => $expense->branch_id,
                'created_by' => $expense->created_by,
            ]);

            JournalItem::create(['journal_entry_id' => $entry->id, 'account_id' => $expenseAccount->id, 'debit' => $expense->amount, 'credit' => 0]);
            JournalItem::create(['journal_entry_id' => $entry->id, 'account_id' => $creditAccount->id, 'debit' => 0, 'credit' => $expense->amount]);
        }
    }
}