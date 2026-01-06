<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Branch;
use App\Models\CashierSession;
use Illuminate\Support\Facades\Auth;

class CashierController extends Controller
{
    // 1. TAMPILAN PILIH CABANG
    public function index()
    {
        // Cek jika kasir sudah punya sesi aktif, langsung lempar ke transaksi
        if (session()->has('cashier_session')) {
            return redirect()->route('transaction.index');
        }

        // Ambil cabang yang diizinkan untuk user ini
        $user = Auth::user();
        
        // Memastikan relasi branches ada atau ambil semua jika admin/tidak dibatasi
        $branches = ($user->branches && $user->branches->count() > 0) 
                    ? $user->branches 
                    : Branch::all();

        return view('cashier.select-branch', compact('branches'));
    }

    // 2. PROSES PILIH CABANG & MULAI SESI OTOMATIS
    public function storeBranch(Request $request)
    {
        $request->validate([
            'branch_id' => 'required|exists:branches,id',
        ]);

        $branch = Branch::find($request->branch_id);

        // Cek Sesi Lama yang masih aktif
        $activeSession = CashierSession::where('user_id', Auth::id())
                            ->where('status', 'active')
                            ->first();

        if ($activeSession) {
            $session = $activeSession;
        } else {
            // BUAT SESI BARU
            // Baris 'start_cash' telah dihapus karena kolomnya tidak ada di database
            $session = CashierSession::create([
                'user_id'    => Auth::id(),
                'branch_id'  => $branch->id,
                'shift'      => 'AUTO', // Pastikan menggunakan tanda kutip ' '
                'start_time' => now(),
                'status'     => 'active'
            ]);
        }

        // Simpan data sesi ke dalam session Laravel agar bisa diakses di halaman transaksi
        session([
            'cashier_session' => [
                'id'          => $session->id,
                'branch_id'   => $branch->id,
                'branch_name' => $branch->name,
                'shift'       => $session->shift,
            ]
        ]);

        return redirect()->route('transaction.index')
            ->with('transaction_success', 'Sesi Kasir Dimulai di ' . $branch->name);
    }
}