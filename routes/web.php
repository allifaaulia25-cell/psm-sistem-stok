
<?php

use App\Http\Controllers\Ppic\RekapController;
use App\Http\Controllers\ProfilController;
use App\Http\Controllers\Guest\DashboardController;
use App\Http\Controllers\Ppic\VoucherController;
use App\Http\Controllers\Ppic\StokController;
use App\Http\Controllers\Ppic\BahanBakuController;
use App\Http\Controllers\Ppic\KualitasController;
use App\Http\Controllers\Ppic\SupplierController;
use App\Http\Controllers\Auth\GoogleController;
use App\Http\Controllers\Owner\AkunController;
use App\Http\Controllers\Owner\LogController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\LoginController;
use Illuminate\Support\Facades\Route;

// Dashboard
Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
Route::get('/stok-data', [DashboardController::class, 'stok'])
    ->middleware('throttle:60,1')
    ->name('dashboard.data');

// Login
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login']);
});

// Logout
Route::post('/logout', [LoginController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

// Profil
Route::middleware('auth')->group(function () {
    Route::get('/profil', [ProfilController::class, 'edit'])->name('profil.edit');
    Route::put('/profil', [ProfilController::class, 'update'])->name('profil.update');
});

// Register
Route::middleware('guest')->group(function () {
    Route::get('/register', [RegisterController::class, 'create'])->name('register');
    Route::post('/register', [RegisterController::class, 'store'])->name('register.store');
});

// Register dan Google
Route::middleware('guest')->group(function () {
    Route::get('/register', [RegisterController::class, 'create'])->name('register');
    Route::post('/register', [RegisterController::class, 'store'])->name('register.store');

    Route::get('/auth/google', [GoogleController::class, 'redirect'])->name('google.redirect');
    Route::get('/auth/google/callback', [GoogleController::class, 'callback']);

    Route::get('auth/google/password', [GoogleController::class, 'formPassword'])->name('google.password');
    Route::post('auth/google/password', [GoogleController::class, 'simpanPassword'])->name('google.password.store');
});

// Kelola Akun dan Log Aktivitas (owner)
Route::middleware(['auth', 'role:owner'])
    ->prefix('owner')
    ->name('owner.')
    ->group(function () {
        Route::get('/akun', [AkunController::class, 'index'])->name('akun.index');
        Route::put('/akun/{user:uuid}', [AkunController::class, 'update'])->name('akun.update');

        Route::get('/log', [LogController::class, 'index'])->name('log.index');
    });

// PPIC
Route::middleware(['auth', 'role:ppic_bahanbaku,admin,owner'])
    ->prefix('ppic')
    ->name('ppic.')
    ->group(function () {

        // Supplier
        Route::resource('supplier', SupplierController::class)->except(['show']);

        // Kualitas
        Route::resource('kualitas', KualitasController::class)
            ->parameters(['kualitas' => 'kualitas'])
            ->except(['show']);

        // Bahan Baku
        Route::resource('bahan-baku', BahanBakuController::class)
            ->parameters(['bahan-baku' => 'bahanBaku'])
            ->except(['show']);

        // Detail Stok
        Route::get('stok/{bahanBaku}', [StokController::class, 'show'])
            ->name('stok.show');

        // Barang Masuk
        Route::post('stok/{bahanBaku}/masuk', [StokController::class, 'masuk'])
            ->name('stok.masuk');

        Route::put('barang-masuk/{barangMasuk}', [StokController::class, 'updateMasuk'])
            ->name('barang-masuk.update');

        Route::delete('barang-masuk/{barangMasuk}', [StokController::class, 'destroyMasuk'])
            ->name('barang-masuk.destroy');

        // Barang Rusak
        Route::post('stok/{bahanBaku}/rusak', [\App\Http\Controllers\Ppic\RusakController::class, 'store'])
            ->name('stok.rusak');

        Route::put('rusak/{penyesuaian}', [\App\Http\Controllers\Ppic\RusakController::class, 'update'])
            ->name('rusak.update');

        Route::delete('rusak/{penyesuaian}', [\App\Http\Controllers\Ppic\RusakController::class, 'destroy'])
            ->name('rusak.destroy');

        // Voucher
        Route::get('voucher', [VoucherController::class, 'index'])
            ->name('voucher.index');

        Route::get('voucher/create', [VoucherController::class, 'create'])
            ->name('voucher.create');

        Route::post('voucher', [VoucherController::class, 'store'])
            ->name('voucher.store');

        Route::post('voucher/{voucher}/batal', [VoucherController::class, 'batal'])
            ->name('voucher.batal');

        Route::get('voucher/{voucher}/cetak', [VoucherController::class, 'cetak'])
            ->name('voucher.cetak');

        // Rekap
        Route::get('rekap', [RekapController::class, 'index'])
            ->name('rekap.index');

        Route::get('rekap/unduh', [RekapController::class, 'unduh'])
            ->name('rekap.unduh');
    });
