@extends('layouts.app')

@section('content')
<h2 class="text-2xl font-bold mb-4">Tambah Barang Baru</h2>
<form action="{{ route('barang.store') }}" method="POST" class="bg-white p-6 rounded-lg shadow max-w-xl space-y-4">
    @csrf
    <div class="grid grid-cols-2 gap-4">
        <div>
            <label class="block text-sm font-medium mb-1">Kode Barang</label>
            <input type="text" name="kode" value="{{ old('kode') }}" required class="w-full border rounded px-3 py-2">
        </div>
        <div>
            <label class="block text-sm font-medium mb-1">Nama Barang</label>
            <input type="text" name="nama" value="{{ old('nama') }}" required class="w-full border rounded px-3 py-2">
        </div>
        <div>
            <label class="block text-sm font-medium mb-1">Kategori</label>
            <input type="text" name="kategori" value="{{ old('kategori') }}" required class="w-full border rounded px-3 py-2">
        </div>
        <div>
            <label class="block text-sm font-medium mb-1">Satuan (pcs/kg/dus)</label>
            <input type="text" name="satuan" value="{{ old('satuan') }}" required class="w-full border rounded px-3 py-2">
        </div>
        <div>
            <label class="block text-sm font-medium mb-1">Harga Beli</label>
            <input type="number" name="harga_beli" value="{{ old('harga_beli') }}" required min="0" class="w-full border rounded px-3 py-2">
        </div>
        <div>
            <label class="block text-sm font-medium mb-1">Harga Jual (≥ Beli)</label>
            <input type="number" name="harga_jual" value="{{ old('harga_jual') }}" required min="0" class="w-full border rounded px-3 py-2">
        </div>
        <div>
            <label class="block text-sm font-medium mb-1">Stok Awal</label>
            <input type="number" name="stok" value="{{ old('stok', 0) }}" required min="0" class="w-full border rounded px-3 py-2">
        </div>
        <div>
            <label class="block text-sm font-medium mb-1">Stok Minimum</label>
            <input type="number" name="stok_minimum" value="{{ old('stok_minimum', 5) }}" required min="0" class="w-full border rounded px-3 py-2">
        </div>
    </div>
    <div class="flex gap-3">
        <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded font-medium">Simpan</button>
        <a href="{{ route('barang.index') }}" class="bg-slate-300 px-4 py-2 rounded">Batal</a>
    </div>
</form>
@endsection
