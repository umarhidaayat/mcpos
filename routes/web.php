<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\CashierController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\MenuController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\CapitalController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\ComplianceController;
use App\Http\Controllers\AccountingController; // <--- [BARU] Tambahkan ini
use App\Http\Middleware\CheckRole; 
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;

/*
|--------------------------------------------------------------------------
| Web Routes - STRUKTUR HAK AKSES FINAL
|--------------------------------------------------------------------------
*/

// 1. ROOT (Penyortir Otomatis)
Route::get('/', function () {
    if (Auth::check()) {
        return Auth::user()->role === 'admin' 
            ? redirect()->route('admin.dashboard') 
            : redirect()->route('cashier.dashboard');
    }
    return redirect()->route('login');
});

// 2. AUTH (Tamu)
Route::middleware('guest')->group(function () {
    Route::get('login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('login', [LoginController::class, 'login']);
});

// 3. AREA YANG SUDAH LOGIN (ADMIN & KASIR BISA AKSES)
Route::middleware(['auth'])->group(function () {
    
    Route::post('logout', [LoginController::class, 'logout'])->name('logout');

    // --- A. FITUR PROFILE & UBAH PASSWORD ---
    Route::get('/settings', [ProfileController::class, 'edit'])->name('settings.index'); 
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // --- B. FITUR BERSAMA (Bisa Diakses Admin & Kasir) ---
    
    // 1. Menu Data Nasabah
    Route::get('/nasabah/data', [MenuController::class, 'nasabah'])->name('nasabah.index');
    Route::get('/nasabah/kyc', [MenuController::class, 'kyc'])->name('nasabah.kyc');

    // 2. Menu Mutasi (Laporan Transaksi)
    Route::get('/mutasi/harian', [MenuController::class, 'mutasiHarian'])->name('mutasi.harian');
    Route::get('/mutasi/bulanan', [ReportController::class, 'monthlyMutation'])->name('mutasi.bulanan');

    // 3. Keuangan Ringan (Biaya Operasional)
    Route::prefix('laporan')->group(function() {
        // Lihat Data & Input Baru
        Route::get('/biaya', [ReportController::class, 'biayaOperasional'])->name('keuangan.biaya');
        Route::post('/biaya/store', [ReportController::class, 'biayaStore'])->name('biaya.store');

        // ===> TAMBAHAN BARU (EDIT & HAPUS) <===
        Route::put('/biaya/{id}', [ReportController::class, 'biayaUpdate'])->name('biaya.update');
        Route::delete('/biaya/{id}', [ReportController::class, 'biayaDestroy'])->name('biaya.destroy');
    });
    
    // ====================================================
    // 4. AREA KHUSUS ADMIN (Kasir DILARANG Masuk)
    // ====================================================
    Route::middleware([CheckRole::class.':admin'])->group(function() {
        
        Route::get('/dashboard', [AdminController::class, 'index'])->name('dashboard');
        Route::get('/admin/dashboard', [AdminController::class, 'index'])->name('admin.dashboard');

        // MODULE: BRANCHES (KANTOR)
        Route::prefix('admin/branches')->group(function() {
            Route::get('/', [AdminController::class, 'branchIndex'])->name('admin.branches.index'); 
            Route::get('/create', [AdminController::class, 'branchCreate'])->name('cabang.create');
            Route::post('/store', [AdminController::class, 'branchStore'])->name('cabang.store');
            Route::get('/edit/{id}', [AdminController::class, 'branchEdit'])->name('cabang.edit');
            Route::put('/update/{id}', [AdminController::class, 'branchUpdate'])->name('cabang.update');
            Route::delete('/destroy/{id}', [AdminController::class, 'branchDestroy'])->name('cabang.destroy');
        });

        // MODULE: USERS (MANAJEMEN KASIR)
        Route::prefix('admin/users')->group(function() {
            Route::get('/', [AdminController::class, 'userIndex'])->name('admin.users.index');
            Route::get('/create', [AdminController::class, 'userCreate'])->name('admin.users.create');
            Route::post('/store', [AdminController::class, 'userStore'])->name('admin.users.store');
            Route::get('/edit/{id}', [AdminController::class, 'userEdit'])->name('admin.users.edit');
            Route::put('/update/{id}', [AdminController::class, 'userUpdate'])->name('admin.users.update');
            Route::delete('/destroy/{id}', [AdminController::class, 'userDestroy'])->name('admin.users.destroy');
        });

        // MODULE: VALAS (MASTER MATA UANG)
        Route::prefix('admin/currencies')->group(function() {
            Route::get('/', [AdminController::class, 'currencyIndex'])->name('admin.currencies.index');
            Route::post('/store', [AdminController::class, 'currencyStore'])->name('admin.currencies.store');
            Route::put('/update/{id}', [AdminController::class, 'currencyUpdate'])->name('admin.currencies.update');
            Route::delete('/destroy/{id}', [AdminController::class, 'currencyDestroy'])->name('admin.currencies.destroy');
        });
        
        // MODULE: MODAL HARIAN
        Route::prefix('admin/capital')->group(function() {
            Route::get('/', [CapitalController::class, 'index'])->name('admin.capital.index');
            Route::get('/create', [CapitalController::class, 'create'])->name('admin.capital.create'); 
            Route::post('/store', [CapitalController::class, 'store'])->name('admin.capital.store');
            Route::delete('/{id}', [CapitalController::class, 'destroy'])->name('admin.capital.destroy'); 
        });

        // === [BARU] MODULE: AKUNTANSI (CHART OF ACCOUNTS) ===
        Route::prefix('admin/accounting')->name('accounting.')->group(function() {
            Route::get('/coa', [AccountingController::class, 'coaIndex'])->name('coa.index');
            Route::post('/coa', [AccountingController::class, 'coaStore'])->name('coa.store');
            Route::put('/coa/{id}', [AccountingController::class, 'coaUpdate'])->name('coa.update');
            Route::delete('/coa/{id}', [AccountingController::class, 'coaDestroy'])->name('coa.destroy');
            // 2. Fixed Assets (Aset Tetap)
            Route::get('/assets', [App\Http\Controllers\AssetController::class, 'index'])->name('assets.index');
            Route::post('/assets', [App\Http\Controllers\AssetController::class, 'store'])->name('assets.store');
            Route::delete('/assets/{id}', [App\Http\Controllers\AssetController::class, 'destroy'])->name('assets.destroy');
            // 3. Journal Entries (Jurnal Umum)
            Route::get('/journals', [App\Http\Controllers\JournalController::class, 'index'])->name('journals.index');
            Route::get('/journals/create', [App\Http\Controllers\JournalController::class, 'create'])->name('journals.create');
            Route::post('/journals', [App\Http\Controllers\JournalController::class, 'store'])->name('journals.store');
            Route::delete('/journals/{id}', [App\Http\Controllers\JournalController::class, 'destroy'])->name('journals.destroy');
            });

        // MODULE: LAPORAN KEUANGAN
        Route::prefix('laporan')->name('keuangan.')->group(function() {
            Route::get('/laba-rugi', [ReportController::class, 'labaRugi'])->name('labarugi');
            
            Route::get('/ekuitas', [ReportController::class, 'ekuitas'])->name('ekuitas');
            Route::post('/ekuitas/store', [ReportController::class, 'ekuitasStore'])->name('ekuitas.store');
            Route::delete('/ekuitas/{id}', [ReportController::class, 'ekuitasDestroy'])->name('ekuitas.destroy');

            Route::get('/neraca', [ReportController::class, 'neraca'])->name('neraca');

            // Hapus Transaksi Nasabah
            Route::delete('/nasabah-transaction/{id}', [MenuController::class, 'destroy'])->name('nasabah.destroy');
        });

        // MODULE: APU-PPT (Kepatuhan)
        Route::prefix('admin/compliance')->name('compliance.')->group(function() {
            // 1. DTTOT
            Route::get('/dttot', [ComplianceController::class, 'dttotIndex'])->name('dttot.index');
            Route::post('/dttot/import', [ComplianceController::class, 'dttotStore'])->name('dttot.store');
            Route::delete('/dttot/truncate', [ComplianceController::class, 'dttotTruncate'])->name('dttot.truncate');
            Route::delete('/dttot/{id}', [ComplianceController::class, 'dttotDestroy'])->name('dttot.destroy');
            
            // 2. LTKT
            Route::get('/ltkt', [ComplianceController::class, 'ltktIndex'])->name('ltkt.index');

            // 3. LTKM
            Route::get('/ltkm', [ComplianceController::class, 'ltkmIndex'])->name('ltkm.index');
            Route::post('/ltkm/store', [ComplianceController::class, 'ltkmStore'])->name('ltkm.store');
        });
    });

    // ====================================================
    // 5. AREA KHUSUS KASIR (Admin DILARANG Masuk)
    // ====================================================
    Route::middleware([CheckRole::class.':cashier'])->group(function() {
        
        Route::get('/cashier', [CashierController::class, 'index'])->name('cashier.dashboard');
        Route::post('/cashier/select-branch', [CashierController::class, 'storeBranch'])->name('cashier.store-branch');
        Route::get('/cashier/shift', [CashierController::class, 'selectShift'])->name('cashier.select-shift');
        Route::post('/cashier/shift', [CashierController::class, 'storeShift'])->name('cashier.store-shift');

        Route::prefix('transaction')->group(function() {
            Route::get('/', [TransactionController::class, 'index'])->name('transaction.index'); 
            Route::post('/store', [TransactionController::class, 'store'])->name('transaction.store');
            Route::delete('/{id}', [TransactionController::class, 'destroy'])->name('transaction.destroy');
            Route::post('/end-shift', [TransactionController::class, 'endShift'])->name('transaction.endShift');
        });
        
    });
});