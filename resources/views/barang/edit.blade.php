@extends('layouts.app')

@section('content')
<h2 class="text-2xl font-bold mb-4">Edit Barang: {{ $barang->kode }}</h2>
<form action="{{ route('barang.update', $barang->kode) }}" method="POST" class="bg-white p-6 rounded-lg shadow max-w-xl space-y-4">
    @csrf @method('PUT')
    <div class="grid grid-cols-2 gap-4">
        <div>
            <label class="block text-sm font-medium mb-1">Kode Barang</label>
            <input type="text" value="{{ $barang->kode }}" disabled class="w-full border rounded px-3 py-2 bg-slate-100">
        </div>
        <div>
            <label class="block text-sm font-medium mb-1">Nama Barang</label>
            <input type="text" name="nama" value="{{ old('nama', $barang->nama) }}" required class="w-full border rounded px-3 py-2">
        </div>
        <div>
            <label class="block text-sm font-medium mb-1">Kategori</label>
            <input type="text" name="kategori" value="{{ old('kategori', $barang->kategori) }}" required class="w-full border rounded px-3 py-2">
        </div>
        <div>
            <label class="block text-sm font-medium mb-1">Satuan</label>
            <input type="text" name="satuan" value="{{ old('satuan', $barang->satuan) }}" required class="w-full border rounded px-3 py-2">
        </div>
        <div>
            <label class="block text-sm font-medium mb-1">Harga Beli</label>
            <input type="number" name="harga_beli" value="{{ old('harga_beli', $barang->harga_beli) }}" required min="0" class="w-full border rounded px-3 py-2">
        </div>
        <div>
            <label class="block text-sm font-medium mb-1">Harga Jual</label>
            <input type="number" name="harga_jual" value="{{ old('harga_jual', $barang->harga_jual) }}" required min="0" class="w-full border rounded px-3 py-2">
        </div>
        <div>
            <label class="block text-sm font-medium mb-1">Stok</label>
            <input type="number" name="stok" value="{{ old('stok', $barang->stok) }}" required min="0" class="w-full border rounded px-3 py-2">
        </div>
        <div>
            <label class="block text-sm font-medium mb-1">Stok Minimum</label>
            <input type="number" name="stok_minimum" value="{{ old('stok_minimum', $barang->stok_minimum) }}" required min="0" class="w-full border rounded px-3 py-2">
        </div>
    </div>
    <div class="flex gap-3">
        <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded font-medium">Simpan Perubahan</button>
        <a href="{{ route('barang.index') }}" class="bg-slate-300 px-4 py-2 rounded">Batal</a>
    </div>
</form>
@endsection
