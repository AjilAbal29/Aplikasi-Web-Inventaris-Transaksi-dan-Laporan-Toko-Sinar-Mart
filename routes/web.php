<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\BarangController;
use App\Http\Controllers\PenerimaanController;
use App\Http\Controllers\TransaksiController;
use App\Http\Controllers\ReturController;
use App\Http\Controllers\ShiftController;

// Redirect halaman awal ke login
Route::get('/', fn() => redirect()->route('login'));

// Tugas 2: Autentikasi
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.post');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

// Area Terproteksi Login
Route::middleware('auth')->group(function () {
    
    // Dashboard (Otomatis menyesuaikan tampilan Pemilik / Admin Gudang)
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Daftar Barang & Stok Menipis (Bisa dilihat Pemilik & Admin Gudang)
    Route::get('/barang', [BarangController::class, 'index'])->name('barang.index');

    // TUGAS 3: Khusus Admin Gudang
    Route::middleware('peran:admin_gudang')->group(function () {
        Route::get('/barang/tambah', [BarangController::class, 'create'])->name('barang.create');
        Route::post('/barang', [BarangController::class, 'store'])->name('barang.store');
        Route::get('/barang/{kode}/edit', [BarangController::class, 'edit'])->name('barang.edit');
        Route::put('/barang/{kode}', [BarangController::class, 'update'])->name('barang.update');
        Route::patch('/barang/{kode}/nonaktif', [BarangController::class, 'toggleAktif'])->name('barang.toggle');

        Route::get('/penerimaan/tambah', [PenerimaanController::class, 'create'])->name('penerimaan.create');
        Route::post('/penerimaan', [PenerimaanController::class, 'store'])->name('penerimaan.store');
    });

    // Daftar Penerimaan (Bisa dilihat Admin Gudang & Pemilik)
    Route::get('/penerimaan', [PenerimaanController::class, 'index'])->name('penerimaan.index');

    // TUGAS 4: Khusus Pemilik
    Route::middleware('peran:pemilik')->group(function () {
        // Verifikasi Penerimaan
        Route::post('/penerimaan/{id}/verifikasi', [PenerimaanController::class, 'verifikasi'])->name('penerimaan.verifikasi');

        // Status Transaksi & Tandai Duplikat
        Route::get('/transaksi', [TransaksiController::class, 'index'])->name('transaksi.index');
        Route::post('/transaksi/{id}/duplikat', [TransaksiController::class, 'tandaiDuplikat'])->name('transaksi.duplikat');

        // Persetujuan Retur
        Route::get('/retur', [ReturController::class, 'index'])->name('retur.index');
        Route::post('/retur/{id}/setujui', [ReturController::class, 'setujui'])->name('retur.setujui');

        // Ringkasan Tutup Shift
        Route::get('/shift', [ShiftController::class, 'index'])->name('shift.index');
    });
});
