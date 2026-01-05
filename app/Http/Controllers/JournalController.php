<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\JournalEntry;
use App\Models\JournalItem;
use App\Models\ChartOfAccount;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class JournalController extends Controller
{
    // MENAMPILKAN RIWAYAT JURNAL
    public function index(Request $request)
    {
        $entries = JournalEntry::with(['items.chartOfAccount'])
                    ->orderBy('date', 'desc')
                    ->orderBy('created_at', 'desc')
                    ->paginate(20);

        return view('admin.accounting.journal.index', compact('entries'));
    }

    // FORM INPUT JURNAL BARU
    public function create()
    {
        // Ambil semua akun untuk dropdown
        $accounts = ChartOfAccount::orderBy('code')->get();
        return view('admin.accounting.journal.create', compact('accounts'));
    }

    // SIMPAN JURNAL
    public function store(Request $request)
    {
        $request->validate([
            'date' => 'required|date',
            'description' => 'required|string',
            'details' => 'required|array|min:2', // Minimal ada 2 baris (Debit & Kredit)
            'details.*.account_id' => 'required|exists:chart_of_accounts,id',
            'details.*.debit' => 'required|numeric|min:0',
            'details.*.credit' => 'required|numeric|min:0',
        ]);

        // Validasi Balance (Total Debit harus sama dengan Total Kredit)
        $totalDebit = collect($request->details)->sum('debit');
        $totalCredit = collect($request->details)->sum('credit');

        if (abs($totalDebit - $totalCredit) > 1) { // Toleransi koma kecil
            return back()->withInput()->withErrors(['msg' => 'Jurnal TIDAK SEIMBANG (Balance)! Total Debit: ' . number_format($totalDebit) . ', Total Kredit: ' . number_format($totalCredit)]);
        }

        if ($totalDebit == 0) {
            return back()->withInput()->withErrors(['msg' => 'Nominal tidak boleh nol!']);
        }

        DB::transaction(function () use ($request) {
            // 1. Buat Header
            $entry = JournalEntry::create([
                'date' => $request->date,
                'reference_no' => 'JU-' . date('ymd') . '-' . Str::random(4), // JU = Jurnal Umum
                'description' => strtoupper($request->description),
                'created_by' => Auth::id(),
            ]);

            // 2. Buat Detail Items
            foreach ($request->details as $item) {
                if ($item['debit'] > 0 || $item['credit'] > 0) {
                    JournalItem::create([
                        'journal_entry_id' => $entry->id,
                        'account_id' => $item['account_id'],
                        'debit' => $item['debit'],
                        'credit' => $item['credit'],
                    ]);
                }
            }
        });

        return redirect()->route('accounting.journals.index')->with('success', 'Jurnal Umum Berhasil Disimpan.');
    }

    // HAPUS JURNAL (Jika salah input)
    public function destroy($id)
    {
        $entry = JournalEntry::findOrFail($id);
        $entry->delete(); // Cascade delete items
        return back()->with('success', 'Data Jurnal Dihapus.');
    }
}