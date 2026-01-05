<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Branch;
use App\Models\User;
use App\Models\Currency;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;

class AdminController extends Controller
{
    // ==========================================
    // 0. DASHBOARD UTAMA
    // ==========================================
    public function index()
    {
        return view('admin.dashboard'); 
    }

    // ==========================================
    // MODULE 1: MANAJEMEN KANTOR (BRANCHES)
    // ==========================================
    public function branchIndex()
    {
        // Menampilkan list cabang + menghitung jumlah kasir yang ditugaskan
        $branches = Branch::withCount('users')->orderBy('created_at', 'desc')->get();
        return view('admin.branches.index', compact('branches'));
    }

    public function branchCreate()
    {
        return view('admin.branches.create');
    }

    public function branchStore(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255|unique:branches,name',
            'address' => 'required|string|max:500',
        ]);

        Branch::create([
            'name' => strtoupper($request->name),
            'address' => strtoupper($request->address),
        ]);

        return redirect()->route('admin.branches.index')
                         ->with('success', 'Kantor Cabang Baru Berhasil Ditambahkan!');
    }

    public function branchEdit($id)
    {
        $branch = Branch::findOrFail($id);
        return view('admin.branches.edit', compact('branch'));
    }

    public function branchUpdate(Request $request, $id)
    {
        $branch = Branch::findOrFail($id);

        $request->validate([
            'name' => 'required|string|max:255|unique:branches,name,'.$branch->id,
            'address' => 'required|string|max:500',
        ]);

        $branch->update([
            'name' => strtoupper($request->name),
            'address' => strtoupper($request->address),
        ]);

        return redirect()->route('admin.branches.index')
                         ->with('success', 'Data Kantor Cabang Diperbarui!');
    }

    public function branchDestroy($id)
    {
        $branch = Branch::findOrFail($id);
        $branch->delete();

        return redirect()->route('admin.branches.index')
                         ->with('success', 'Kantor Cabang Telah Dihapus.');
    }

    // ==========================================
    // MODULE 2: MANAJEMEN PENGGUNA (USERS)
    // ==========================================
    public function userIndex()
    {
        // [MODIFIKASI] Tampilkan SEMUA user (Admin & Cashier), urutkan user terbaru
        $users = User::orderBy('created_at', 'desc')->get();
        return view('admin.users.index', compact('users'));
    }

    public function userCreate()
    {
        // Kita butuh data cabang untuk opsi "Kasir ini ditugaskan di mana?"
        $branches = Branch::all();
        return view('admin.users.create', compact('branches'));
    }

   public function userStore(Request $request)
    {
        // 1. VALIDASI DINAMIS
        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:255', 'unique:users'],
            'email' => ['nullable', 'email', 'unique:users'],
            'password' => ['required', 'confirmed', 'min:8'],
            // [MODIFIKASI] Validasi Role harus 'admin' atau 'cashier'
            'role' => ['required', 'in:admin,cashier'], 
            // [MODIFIKASI] Cabang hanya wajib jika role = cashier
            'branches' => $request->role === 'cashier' ? ['required', 'array'] : ['nullable'],
        ], [
            'name.required' => 'Nama wajib diisi.',
            'username.unique' => 'Username ini sudah dipakai.',
            'password.min' => 'Password minimal 8 karakter.',
            'branches.required' => 'Jika role Kasir, wajib pilih lokasi penugasan.',
        ]);

        // 2. SIMPAN DATA
        $user = new User();
        $user->name = strtoupper($request->name);
        $user->username = $request->username;
        $user->email = $request->email;
        $user->password = Hash::make($request->password);
        $user->role = $request->role; // [MODIFIKASI] Simpan role sesuai input
        $user->save();

        // 3. HUBUNGKAN KE CABANG (HANYA JIKA KASIR)
        if ($request->role === 'cashier' && $request->has('branches')) {
            $user->branches()->sync($request->branches);
        }

        return redirect()->route('admin.users.index')
                         ->with('success', 'Pengguna Baru Berhasil Dibuat.');
    }
    
    public function userEdit($id)
    {
        $user = User::with('branches')->findOrFail($id);
        $branches = Branch::all();
        $selectedBranches = $user->branches->pluck('id')->toArray();

        return view('admin.users.edit', compact('user', 'branches', 'selectedBranches'));
    }

    public function userUpdate(Request $request, $id)
    {
        // === [PENGAMAN BARU: PROTEKSI SUPER ADMIN] ===
        // Jika user yang mau diedit adalah ID 1 (Owner), 
        // TAPI yang login BUKAN ID 1, maka tolak!
        if ($id == 1 && auth()->user()->id != 1) {
            return back()->withErrors(['email' => 'ANDA TIDAK MEMILIKI AKSES UNTUK MENGUBAH DATA OWNER (SUPER ADMIN)!']);
        }
        // =============================================

        $user = User::findOrFail($id);

        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:255', 'unique:users,username,'.$id],
            'email' => ['nullable', 'email', 'unique:users,email,'.$id],
        ]);

        $dataToUpdate = [
            'name' => strtoupper($request->name),
            'username' => $request->username,
            'email' => $request->email,
        ];

        // Update password hanya jika diisi
        if ($request->filled('password')) {
            $request->validate([
                'password' => ['confirmed', Rules\Password::defaults()],
            ]);
            $dataToUpdate['password'] = Hash::make($request->password);
        }

        $user->update($dataToUpdate);

        // Update Cabang
        if ($request->has('branches')) {
            $user->branches()->sync($request->branches);
        } else {
            // Jika tidak ada branch yang dipilih, hapus semua relasi (detach)
            $user->branches()->detach(); 
        }

        return redirect()->route('admin.users.index')
                         ->with('success', 'Data Pengguna Berhasil Diperbarui!');
    }

    public function userDestroy($id)
    {
        // 1. Cek apakah yang mau dihapus adalah DIRI SENDIRI?
        if (auth()->user()->id == $id) {
            return back()->with('error', 'Anda tidak bisa menghapus akun Anda sendiri saat sedang login.');
        }

        // 2. Cek apakah yang mau dihapus adalah OWNER (ID 1)?
        if ($id == 1) {
            return back()->with('error', 'PELANGGARAN: Akun SUPER ADMIN (Owner) tidak bisa dihapus oleh siapapun!');
        }
        
        $user = User::findOrFail($id);
        $user->delete();
        
        return redirect()->route('admin.users.index')
                         ->with('success', 'Akun Pengguna Telah Dihapus.');
    }

    // ==========================================
    // MODULE 3: MASTER MATA UANG (CURRENCIES)
    // ==========================================
    public function currencyIndex()
    {
        $currencies = Currency::orderBy('code', 'asc')->get();
        return view('admin.currencies.index', compact('currencies'));
    }

    public function currencyStore(Request $request)
    {
        $request->validate([
            'code' => 'required|string|max:10|unique:currencies',
            'name' => 'required|string|max:100',
        ]);

        Currency::create([
            'code' => strtoupper($request->code),
            'name' => strtoupper($request->name),
            'is_active' => true,
        ]);

        return redirect()->route('admin.currencies.index')
                         ->with('success', 'Mata Uang Baru Ditambahkan!');
    }

    public function currencyUpdate(Request $request, $id)
    {
        $currency = Currency::findOrFail($id);

        $request->validate([
            'code' => 'required|string|max:10|unique:currencies,code,'.$id,
            'name' => 'required|string|max:100',
        ]);

        $currency->update([
            'code' => strtoupper($request->code),
            'name' => strtoupper($request->name),
            'is_active' => $request->has('is_active') ? 1 : 0, 
        ]);

        return redirect()->route('admin.currencies.index')
                         ->with('success', 'Data Mata Uang Diperbarui!');
    }

    public function currencyDestroy($id)
    {
        $currency = Currency::findOrFail($id);
        $currency->delete();

        return redirect()->route('admin.currencies.index')
                         ->with('success', 'Mata Uang Dihapus.');
    }
}