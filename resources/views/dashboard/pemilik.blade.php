@extends('layouts.app')

@section('content')
<h2 class="text-2xl font-bold mb-4">Dashboard Pemilik</h2>

<!-- Kartu Ringkasan -->
<div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
    <div class="bg-white p-5 rounded-lg shadow border-l-4 border-blue-600">
        <p class="text-sm text-slate-500">Penjualan Hari Ini</p>
        <p class="text-2xl font-bold">Rp {{ number_format($penjualanHariIni, 0, ',', '.') }}</p>
    </div>
    <div class="bg-white p-5 rounded-lg shadow border-l-4 border-indigo-600">
        <p class="text-sm text-slate-500">Jumlah Transaksi Hari Ini</p>
        <p class="text-2xl font-bold">{{ $jumlahTransaksi }} Transaksi</p>
    </div>
    <div class="bg-white p-5 rounded-lg shadow border-l-4 border-emerald-600">
        <p class="text-sm text-slate-500">Laba Kotor Hari Ini</p>
        <p class="text-2xl font-bold text-emerald-700">Rp {{ number_format($labaKotor, 0, ',', '.') }}</p>
    </div>
    <div class="bg-white p-5 rounded-lg shadow border-l-4 border-amber-500">
        <p class="text-sm text-slate-500">Penerimaan Menunggu Verifikasi</p>
        <p class="text-2xl font-bold text-amber-600">{{ $penerimaanMenunggu->count() }} Faktur</p>
    </div>
</div>

<div class="grid grid-cols-1 md:grid-cols-2 gap-6">
    <!-- Barang Terlaris -->
    <div class="bg-white p-5 rounded-lg shadow">
        <h3 class="font-bold text-lg mb-3">🏆 Barang Terlaris</h3>
        <table class="w-full text-sm text-left">
            <thead class="bg-slate-100">
                <tr>
                    <th class="p-2">Kode</th>
                    <th class="p-2">Nama Barang</th>
                    <th class="p-2 text-right">Terjual</th>
                </tr>
            </thead>
            <tbody>
                @forelse($barangTerlaris as $item)
                    <tr class="border-b">
                        <td class="p-2 font-mono">{{ $item->kode }}</td>
                        <td class="p-2">{{ $item->nama }}</td>
                        <td class="p-2 text-right font-bold">{{ $item->total_terjual }}</td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="p-3 text-center text-slate-400">Belum ada data penjualan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <!-- Peringatan Stok Menipis -->
    <div class="bg-white p-5 rounded-lg shadow">
        <h3 class="font-bold text-lg mb-3 text-red-600">⚠️ Peringatan Stok Menipis</h3>
        <table class="w-full text-sm text-left">
            <thead class="bg-red-50">
                <tr>
                    <th class="p-2">Barang</th>
                    <th class="p-2 text-center">Stok</th>
                    <th class="p-2 text-center">Minimum</th>
                </tr>
            </thead>
            <tbody>
                @forelse($stokMenipis as $b)
                    <tr class="border-b">
                        <td class="p-2 font-medium">{{ $b->nama }} ({{ $b->kode }})</td>
                        <td class="p-2 text-center font-bold text-red-600">{{ $b->stok }}</td>
                        <td class="p-2 text-center">{{ $b->stok_minimum }}</td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="p-3 text-center text-slate-400">Semua stok aman.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
