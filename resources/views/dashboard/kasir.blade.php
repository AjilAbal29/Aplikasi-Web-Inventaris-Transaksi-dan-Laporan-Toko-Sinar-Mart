@extends('layouts.app')

@section('content')
<h2 class="text-2xl font-bold mb-4">Portal Kasir (POS): {{ auth()->user()->nama }}</h2>

@if(!$shiftAktif)
    <!-- Form Buka Shift -->
    <div class="bg-white p-6 rounded-lg shadow max-w-md mb-6">
        <h3 class="font-bold text-lg mb-2">Buka Shift Kerja Baru</h3>
        <p class="text-sm text-slate-500 mb-4">Anda harus membuka shift sebelum mencatat transaksi penjualan.</p>
        <form action="{{ route('kasir.buka_shift') }}" method="POST">
            @csrf
            <label class="block text-sm font-medium mb-1">Modal Awal Kas (Rp)</label>
            <input type="number" name="modal_awal" value="100000" required min="0">
            <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded font-medium w-full">Buka Shift Sekarang</button>
        </form>
    </div>
@else
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
        <!-- Form Transaksi Penjualan -->
        <div class="bg-white p-6 rounded-lg shadow">
            <h3 class="font-bold text-lg mb-3">🛒 Input Transaksi Penjualan</h3>
            <form action="{{ route('kasir.transaksi') }}" method="POST">
                @csrf
                <label class="block text-sm font-medium">Pilih Barang</label>
                <select name="kode_barang" required>
                    @foreach($barangs as $b)
                        <option value="{{ $b->kode }}">{{ $b->kode }} - {{ $b->nama }} (Rp {{ number_format($b->harga_jual, 0, ',', '.') }} | Stok: {{ $b->stok }})</option>
                    @endforeach
                </select>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium">Jumlah Beli</label>
                        <input type="number" name="jumlah" value="1" required min="1">
                    </div>
                    <div>
                        <label class="block text-sm font-medium">Metode Bayar</label>
                        <select name="metode_bayar" required>
                            <option value="tunai">Tunai</option>
                            <option value="qris">QRIS</option>
                            <option value="transfer">Transfer</option>
                        </select>
                    </div>
                </div>

                <label class="block text-sm font-medium">Nominal Bayar Tunai (Rp) <span class="text-xs text-slate-400">(Diskon 5% otomatis jika > Rp100.000)</span></label>
                <input type="number" name="nominal_bayar" value="50000" required min="0">

                <button type="submit" class="bg-emerald-600 text-white px-4 py-2 rounded font-medium w-full">Proses & Simpan Transaksi</button>
            </form>
        </div>

        <!-- Form Tutup Shift -->
        <div class="bg-white p-6 rounded-lg shadow border-l-4 border-amber-500">
            <h3 class="font-bold text-lg mb-1">🔒 Tutup Shift Kasir</h3>
            <p class="text-sm text-slate-500 mb-3">Shift dibuka: <strong>{{ $shiftAktif->waktu_buka }}</strong> | Modal: <strong>Rp {{ number_format($shiftAktif->modal_awal, 0, ',', '.') }}</strong></p>
            <form action="{{ route('kasir.tutup_shift') }}" method="POST">
                @csrf
                <label class="block text-sm font-medium">Total Uang Fisik di Laci (Rp)</label>
                <input type="number" name="uang_fisik" required min="0" placeholder="Masukkan jumlah uang fisik...">

                <label class="block text-sm font-medium">Catatan Klarifikasi (Jika ada selisih)</label>
                <input type="text" name="catatan_klarifikasi" placeholder="Contoh: Ambil Rp5.000 untuk beli plastik">

                <button type="submit" onclick="return confirm('Yakin tutup dan kunci shift ini?')" class="bg-red-600 text-white px-4 py-2 rounded font-medium w-full">Tutup & Kunci Shift</button>
            </form>
        </div>
    </div>
@endif

<!-- Riwayat Transaksi Kasir Ini -->
<div class="bg-white p-5 rounded-lg shadow overflow-x-auto">
    <h3 class="font-bold text-lg mb-3">Riwayat Transaksi Terakhir Saya</h3>
    <table class="w-full text-sm text-left">
        <thead class="bg-slate-200">
            <tr>
                <th class="p-3">No. Transaksi</th>
                <th class="p-3">Waktu</th>
                <th class="p-3 text-right">Subtotal</th>
                <th class="p-3 text-right">Diskon</th>
                <th class="p-3 text-right">Total</th>
                <th class="p-3 text-center">Metode</th>
                <th class="p-3 text-right">Kembalian</th>
            </tr>
        </thead>
        <tbody>
            @forelse($transaksis as $t)
                <tr class="border-b">
                    <td class="p-3 font-mono font-bold">{{ $t->no_transaksi }}</td>
                    <td class="p-3">{{ $t->waktu }}</td>
                    <td class="p-3 text-right">Rp {{ number_format($t->subtotal, 0, ',', '.') }}</td>
                    <td class="p-3 text-right text-emerald-600">Rp {{ number_format($t->diskon, 0, ',', '.') }}</td>
                    <td class="p-3 text-right font-bold">Rp {{ number_format($t->total, 0, ',', '.') }}</td>
                    <td class="p-3 text-center uppercase">{{ $t->metode_bayar }}</td>
                    <td class="p-3 text-right">Rp {{ number_format($t->kembalian, 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr><td colspan="7" class="p-4 text-center text-slate-400">Belum ada transaksi.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
