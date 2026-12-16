<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\BarangController;
use App\Http\Controllers\PenerimaanController;
use App\Http\Controllers\ReturController;
use App\Http\Controllers\TransaksiController;
use App\Http\Controllers\ShiftController;
use App\Http\Controllers\AuthController;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.post');
});


Route::get('/', function () {
    return redirect()->route('login');
});

Route::middleware(['auth'])->group(function () {
    // Dashboard Utama
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Manajemen Barang
    Route::resource('barang', BarangController::class);
    Route::patch('/barang/{barang}/toggle', [BarangController::class, 'toggle'])->name('barang.toggle');

    // Penerimaan & Pengiriman Barang
    Route::resource('penerimaan', PenerimaanController::class);
    Route::post('/penerimaan/{id}/verifikasi', [PenerimaanController::class, 'verifikasi'])->name('penerimaan.verifikasi');
    Route::post('/penerimaan/{id}/kirim', [PenerimaanController::class, 'kirim'])->name('penerimaan.kirim');

    // Retur Barang
    Route::resource('retur', ReturController::class);
    Route::post('/retur/{id}/setujui', [ReturController::class, 'setujui'])->name('retur.setujui');

    // Transaksi Kasir & Shift
    Route::resource('transaksi', TransaksiController::class);
    // Transaksi Kasir & Shift
    Route::resource('transaksi', TransaksiController::class);
    Route::post('/transaksi/{transaksi}/duplikat', [TransaksiController::class, 'duplikat'])->name('transaksi.duplikat');
    Route::resource('shift', ShiftController::class);
    Route::post('/shift/{id}/tutup', [ShiftController::class, 'tutup'])->name('shift.tutup');
});

require __DIR__.'/settings.php';
