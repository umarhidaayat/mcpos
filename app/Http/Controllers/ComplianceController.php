<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Transaction;
use App\Models\DttotList;
use App\Models\SuspiciousReport;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Smalot\PdfParser\Parser;

class ComplianceController extends Controller
{
    // ... (Bagian DTTOT biarkan tetap sama seperti file asli Anda) ...

    public function dttotIndex(Request $request)
    {
        $query = DttotList::query();
        if ($request->has('search') && $request->search != '') {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('name', 'LIKE', '%' . $search . '%')
                  ->orWhere('description', 'LIKE', '%' . $search . '%')
                  ->orWhere('birth_info', 'LIKE', '%' . $search . '%');
            });
        }
        $lists = $query->orderBy('created_at', 'desc')->paginate(50);
        $lists->appends(['search' => $request->search]);
        return view('admin.compliance.dttot', compact('lists'));
    }

    public function dttotStore(Request $request)
    {
        $request->validate(['pdf_file' => 'required|mimes:pdf|max:10000']);
        try {
            if (!class_exists('Smalot\PdfParser\Parser')) {
                return back()->with('error', 'Library PDF Parser belum terinstall.');
            }
            $file = $request->file('pdf_file');
            $parser = new Parser();
            $pdf = $parser->parseFile($file->getPathname());
            $text = preg_replace('/\s+/', ' ', $pdf->getText());
            preg_match_all('/(\d+\.\s*Nama\s*:.*?)(?=\d+\.\s*Nama\s*:|$)/i', $text, $matches);
            
            $entries = $matches[0]; 
            $count = 0;

            foreach ($entries as $entry) {
                preg_match('/Nama\s*:\s*(.*?)(?=\s*Nama alias|\s*Tempat|\s*Kewarganegaraan)/i', $entry, $mName);
                $name = isset($mName[1]) ? substr(trim($mName[1]), 0, 250) : 'Unknown';
                
                $aliasInfo = "";
                preg_match('/Nama alias\s*:\s*(.*?)(?=\s*Tempat|\s*Kewarganegaraan)/i', $entry, $mAlias);
                if (!empty($mAlias[1]) && trim($mAlias[1]) != '-') {
                    $aliasInfo = "ALIAS: " . trim($mAlias[1]);
                }

                preg_match('/Tempat.*?Lahir\s*:\s*(.*?)(?=\s*Kewarganegaraan|\s*Alamat|\s*Keterangan)/i', $entry, $mBirth);
                $birthInfo = isset($mBirth[1]) ? trim($mBirth[1]) : '-';
                preg_match('/Alamat\s*:\s*(.*?)(?=\s*Keterangan|$)/i', $entry, $mAddress);
                $address = isset($mAddress[1]) ? trim($mAddress[1]) : '-';
                preg_match('/Kewarganegaraan\s*:\s*(.*?)(?=\s*Alamat|\s*Keterangan|$)/i', $entry, $mNation);
                $nationality = isset($mNation[1]) ? trim($mNation[1]) : 'Indonesia';

                if (strlen($name) < 3) continue;
                $description = "Import Otomatis PDF. " . $aliasInfo;

                DttotList::create([
                    'name' => strtoupper($name),
                    'birth_info' => $birthInfo,
                    'address' => $address,
                    'nationality' => $nationality,
                    'description' => $description,
                    'source_doc' => $file->getClientOriginalName()
                ]);
                $count++;
            }
            if ($count == 0) return back()->with('error', 'Gagal membaca pola data.');
            return back()->with('success', "BERHASIL! {$count} Data Terduga Teroris ditambahkan.");
        } catch (\Exception $e) {
            return back()->with('error', 'Error System: ' . $e->getMessage());
        }
    }

    public function dttotTruncate()
    {
        try { DttotList::truncate(); return back()->with('success', 'DATABASE DTTOT DIKOSONGKAN.'); } 
        catch (\Exception $e) { return back()->with('error', 'Gagal reset: ' . $e->getMessage()); }
    }

    public function dttotDestroy($id)
    {
        DttotList::findOrFail($id)->delete();
        return back()->with('success', 'Data berhasil dihapus.');
    }

    // =================================================================
    // REVISI LOGIC LTKT (PENTING: GROUP BY NO NOTA)
    // =================================================================
    public function ltktIndex(Request $request)
    {
        $month = $request->input('month', date('m'));
        $year  = $request->input('year', date('Y'));

        // 1. TRANSAKSI TUNGGAL > 100JT (REVISI: Group by No Nota)
        // Jika Nasabah beli 3 mata uang dalam 1 nota total 150jt, harus tertangkap disini.
        $singleTrx = Transaction::select(
                        'no_nota',
                        'customer_name', 
                        'customer_identity_no',
                        'customer_address',
                        'customer_job',
                        'source_of_funds',
                        'transaction_purpose',
                        'created_at',
                        // Kita ambil salah satu transaction_code sbg perwakilan (opsional)
                        DB::raw('MAX(transaction_code) as transaction_code'), 
                        // Gabungkan currency biar info lengkap (misal: USD, EUR)
                        DB::raw('GROUP_CONCAT(DISTINCT currency SEPARATOR ", ") as currency'), 
                        // Jumlahkan total valas (hanya untuk info, tp krn mata uang beda2, angka ini cm indikatif)
                        DB::raw('SUM(amount_foreign) as amount_foreign'), 
                        // INI YG UTAMA: Total Rupiah per Nota
                        DB::raw('SUM(total_idr) as total_idr') 
                    )
                    ->whereMonth('created_at', $month)
                    ->whereYear('created_at', $year)
                    // Grouping berdasarkan Nota agar item pecahan menyatu
                    ->groupBy(
                        'no_nota', 
                        'customer_name', 
                        'customer_identity_no', 
                        'customer_address',
                        'customer_job',
                        'source_of_funds',
                        'transaction_purpose',
                        'created_at'
                    )
                    // Filter: Hanya yg total notanya >= 100 Juta
                    ->having('total_idr', '>=', 100000000) 
                    ->orderByDesc('total_idr')
                    ->get();

        // 2. AKUMULASI HARIAN (Structuring)
        // Logic: Total belanja nasabah yg sama dalam 1 hari (bisa beda nota)
        $dailyAccumulation = Transaction::select(
                                'customer_name', 
                                'customer_identity_no', 
                                DB::raw('DATE(created_at) as trx_date'), 
                                DB::raw('SUM(total_idr) as total_daily'),
                                DB::raw('COUNT(DISTINCT no_nota) as freq'), // Hitung jumlah Nota, bukan jumlah item
                                DB::raw('MAX(branch_id) as branch_id')
                            )
                            ->whereMonth('created_at', $month)
                            ->whereYear('created_at', $year)
                            ->groupBy('customer_identity_no', 'customer_name', DB::raw('DATE(created_at)'))
                            // Filter >= 100jt
                            ->having('total_daily', '>=', 100000000)
                            // Filter Structuring: Jika dia transaksi > 1 Nota dalam sehari
                            ->having('freq', '>', 1) 
                            ->get();

        // 3. PROFIL RISIKO TINGGI (Top 10)
        $highRiskProfiles = Transaction::select(
                                'customer_name', 'customer_identity_no',
                                DB::raw('SUM(total_idr) as total_volume'),
                                DB::raw('COUNT(DISTINCT no_nota) as total_freq'), // Hitung per Nota
                                DB::raw('MAX(created_at) as last_trx')
                            )
                            ->whereMonth('created_at', $month)
                            ->whereYear('created_at', $year)
                            ->groupBy('customer_identity_no', 'customer_name')
                            ->orderBy('total_volume', 'desc')
                            ->limit(10) 
                            ->get();

        return view('admin.compliance.ltkt', compact('singleTrx', 'dailyAccumulation', 'highRiskProfiles', 'month', 'year'));
    }

    // ================= LTKM =================
    public function ltkmIndex()
    {
        $reports = SuspiciousReport::with('user')->orderBy('created_at', 'desc')->get();
        return view('admin.compliance.ltkm', compact('reports'));
    }

    public function ltkmStore(Request $request)
    {
        $request->validate(['customer_name' => 'required', 'suspicious_reason' => 'required']);
        SuspiciousReport::create([
            'customer_name' => strtoupper($request->customer_name),
            'identity_no' => $request->identity_no ?? '-',
            'suspicious_reason' => $request->suspicious_reason,
            'status' => 'PENDING',
            'reported_by' => Auth::id()
        ]);
        return back()->with('success', 'Laporan LTKM Berhasil Dibuat.');
    }
}