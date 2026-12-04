<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\BarangController;
use App\Http\Controllers\PenerimaanController;
use App\Http\Controllers\TransaksiController;
use App\Http\Controllers\ReturController;
use App\Http\Controllers\ShiftController;
use App\Http\Controllers\KasirController;

// Redirect halaman awal ke login
Route::get('/', fn() => redirect()->route('login'));

// Autentikasi
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.post');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

// Area Terproteksi Login
Route::middleware('auth')->group(function () {

    // Dashboard (Otomatis menyesuaikan Pemilik, Admin Gudang, Pemasok, & Kasir)
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Daftar Barang & Stok Menipis (Pemilik & Admin Gudang)
    Route::get('/barang', [BarangController::class, 'index'])->name('barang.index');

    // Khusus Admin Gudang
    Route::middleware('peran:admin_gudang')->group(function () {
        Route::get('/barang/tambah', [BarangController::class, 'create'])->name('barang.create');
        Route::post('/barang', [BarangController::class, 'store'])->name('barang.store');
        Route::get('/barang/{kode}/edit', [BarangController::class, 'edit'])->name('barang.edit');
        Route::put('/barang/{kode}', [BarangController::class, 'update'])->name('barang.update');
        Route::patch('/barang/{kode}/nonaktif', [BarangController::class, 'toggleAktif'])->name('barang.toggle');

        Route::get('/penerimaan/tambah', [PenerimaanController::class, 'create'])->name('penerimaan.create');
        Route::post('/penerimaan', [PenerimaanController::class, 'store'])->name('penerimaan.store');
    });

    // Daftar Penerimaan (Admin Gudang & Pemilik)
    Route::get('/penerimaan', [PenerimaanController::class, 'index'])->name('penerimaan.index');

    // Khusus Pemilik
    Route::middleware('peran:pemilik')->group(function () {
        Route::post('/penerimaan/{id}/verifikasi', [PenerimaanController::class, 'verifikasi'])->name('penerimaan.verifikasi');
        Route::get('/transaksi', [TransaksiController::class, 'index'])->name('transaksi.index');
        Route::post('/transaksi/{id}/duplikat', [TransaksiController::class, 'tandaiDuplikat'])->name('transaksi.duplikat');
        Route::get('/retur', [ReturController::class, 'index'])->name('retur.index');
        Route::post('/retur/{id}/setujui', [ReturController::class, 'setujui'])->name('retur.setujui');
        Route::get('/shift', [ShiftController::class, 'index'])->name('shift.index');
    });

    // Khusus Kasir (POS Web)
    Route::middleware('peran:kasir')->prefix('kasir')->name('kasir.')->group(function () {
        Route::post('/buka-shift', [KasirController::class, 'bukaShift'])->name('buka_shift');
        Route::post('/transaksi', [KasirController::class, 'simpanTransaksi'])->name('transaksi');
        Route::post('/tutup-shift', [KasirController::class, 'tutupShift'])->name('tutup_shift');
    });

});
