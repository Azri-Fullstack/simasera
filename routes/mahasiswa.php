<?php

use App\Http\Controllers\Mahasiswa\DashboardController as MahasiswaDashboardController;
use Illuminate\Support\Facades\Route;

Route::get('/dashboard', [MahasiswaDashboardController::class, 'index'])->name('dashboard');
// Teman bagian Mahasiswa cukup tambahkan route baru di bawah sini