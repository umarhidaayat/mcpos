<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Branch;
use App\Models\CashierSession;
use Illuminate\Support\Facades\Auth;

class CashierController extends Controller
{
    // 1. TAMPILAN PILIH CABANG (MODERN UI)
    public function index()
    {
        // Cek jika kasir sudah punya sesi aktif, langsung lempar ke transaksi
        if (session()->has('cashier_session')) {
            return redirect()->route('transaction.index');
        }

        // Ambil cabang yang diizinkan untuk user ini
        // (Asumsi: User punya relasi branches, atau ambil semua jika tidak dibatasi)
        $user = Auth::user();
        $branches = $user->branches->count() > 0 ? $user->branches : Branch::all();

        return view('cashier.select-branch', compact('branches'));
    }

    // 2. PROSES PILIH CABANG & MULAI SESI OTOMATIS
    public function storeBranch(Request $request)
    {
        $request->validate([
            'branch_id' => 'required|exists:branches,id',
        ]);

        $branch = Branch::find($request->branch_id);

        // Cek Sesi Lama
        $activeSession = CashierSession::where('user_id', Auth::id())
                            ->where('status', 'active')
                            ->first();

        if ($activeSession) {
            $session = $activeSession;
        } else {
            // BUAT SESI BARU
            $session = CashierSession::create([
                'user_id' => Auth::id(),
                'branch_id' => $branch->id,
                
                // [UBAH DISINI] Kita isi 'AUTO' karena database sudah diperbaiki.
                // Tidak perlu lagi pilih pagi/malam.
                'shift' => 'AUTO', 
                
                'start_time' => now(),
                'start_cash' => 0, 
                'status' => 'active'
            ]);
        }

        // Simpan ke Session
        session([
            'cashier_session' => [
                'id' => $session->id,
                'branch_id' => $branch->id,
                'branch_name' => $branch->name,
                'shift' => $session->shift,
            ]
        ]);

       return redirect()->route('transaction.index')->with('transaction_success', 'Sesi Kasir Dimulai di ' . $branch->name);
    }
    
    // Function Shift lama DIHAPUS karena tidak dipakai lagi.
}