<?php

use App\Http\Controllers\Admin\PengambilanController;
use App\Http\Controllers\Admin\DataMahasiswaController;
use App\Http\Controllers\Admin\DataSeragamController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\StokSeragamController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Mahasiswa\DashboardController as MahasiswaDashboardController;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    $user = Auth::user();

    if ($user instanceof User) {
        return redirect()->route($user->dashboardRoute());
    }

    return redirect()->route('login');
});

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
});

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

Route::middleware(['auth', 'role:mahasiswa'])
    ->prefix('mahasiswa')
    ->name('mahasiswa.')
    ->group(function (): void {
        require __DIR__.'/mahasiswa.php';
    });

Route::middleware(['auth', 'role:admin,petugas'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function (): void {
        Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');

        Route::get('/data-mahasiswa', [DataMahasiswaController::class, 'index'])->name('mahasiswa.index');
        Route::post('/data-mahasiswa', [DataMahasiswaController::class, 'store'])->name('mahasiswa.store');

        Route::get('/data-seragam', [DataSeragamController::class, 'index'])->name('seragam.index');
        Route::post('/data-seragam', [DataSeragamController::class, 'store'])->name('seragam.store');
        Route::patch('/data-seragam/{id}/toggle', [DataSeragamController::class, 'toggleStatus'])->name('seragam.toggle');
        Route::post('/data-seragam/aturan', [DataSeragamController::class, 'saveAturan'])->name('seragam.aturan');

        Route::get('/stok-seragam', [StokSeragamController::class, 'index'])->name('stok.index');
        Route::post('/stok-seragam', [StokSeragamController::class, 'updateStock'])->name('stok.update');
    
        Route::put('/data-seragam/{id}', [DataSeragamController::class, 'update'])->name('seragam.update');
        
        Route::get('/pengambilan', [PengambilanController::class, 'index'])->name('pengambilan.index');
        Route::post('/pengambilan/konfirmasi', [PengambilanController::class, 'confirm'])->name('pengambilan.confirm');
        Route::patch('/pengambilan/{transaksiId}/batal', [PengambilanController::class, 'cancel'])->name('pengambilan.cancel');
    
    });
    