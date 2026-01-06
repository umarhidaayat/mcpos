<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\ChartOfAccount;
use Illuminate\Support\Facades\DB;

class AccountingController extends Controller
{
    // MENAMPILKAN DAFTAR AKUN (COA)
    public function coaIndex()
    {
        // Kita kelompokkan akun berdasarkan Tipe agar rapi di tampilan
        $accounts = ChartOfAccount::orderBy('code')->get()->groupBy('type');
        
        return view('admin.accounting.coa', compact('accounts'));
    }

    // SIMPAN AKUN BARU
    public function coaStore(Request $request)
    {
        $request->validate([
            'code' => 'required|unique:chart_of_accounts,code',
            'name' => 'required|string',
            'type' => 'required|in:ASSET,LIABILITY,EQUITY,REVENUE,EXPENSE',
            'normal_balance' => 'required|in:DEBIT,CREDIT',
        ]);

        ChartOfAccount::create([
            'code' => $request->code,
            'name' => strtoupper($request->name),
            'type' => $request->type,
            'normal_balance' => $request->normal_balance,
            'is_locked' => false // Akun buatan user bisa dihapus
        ]);

        return back()->with('success', 'Akun Baru Berhasil Ditambahkan');
    }

    // UPDATE AKUN
    public function coaUpdate(Request $request, $id)
    {
        $account = ChartOfAccount::findOrFail($id);

        $request->validate([
            'code' => 'required|unique:chart_of_accounts,code,'.$id,
            'name' => 'required|string',
        ]);

        // Jika akun terkunci (bawaan sistem), Kode & Tipe tidak boleh diganti sembarangan
        // Tapi untuk fleksibilitas, kita izinkan ganti Nama saja jika locked.
        
        $data = [
            'name' => strtoupper($request->name),
        ];

        if (!$account->is_locked) {
            $data['code'] = $request->code;
            $data['type'] = $request->type;
            $data['normal_balance'] = $request->normal_balance;
        }

        $account->update($data);

        return back()->with('success', 'Data Akun Berhasil Diperbarui');
    }

    // HAPUS AKUN
    public function coaDestroy($id)
    {
        $account = ChartOfAccount::findOrFail($id);

        if ($account->is_locked) {
            return back()->with('error', 'Akun Sistem (Bawaan) tidak boleh dihapus!');
        }

        // Cek apakah akun sudah dipakai di jurnal? (Nanti kita tambahkan validasi ini)
        // if ($account->journalItems()->exists()) { ... }

        $account->delete();
        return back()->with('success', 'Akun Berhasil Dihapus');
    }
}