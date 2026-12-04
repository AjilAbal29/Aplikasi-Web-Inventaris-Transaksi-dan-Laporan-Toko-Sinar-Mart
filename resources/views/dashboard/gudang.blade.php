@extends('layouts.app')

@section('content')
<h2 class="text-2xl font-bold mb-4">Dashboard Admin Gudang</h2>

<div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
    <div class="bg-white p-5 rounded-lg shadow border-l-4 border-red-500">
        <p class="text-sm text-slate-500">Barang dengan Stok Menipis</p>
        <p class="text-2xl font-bold text-red-600">{{ $stokMenipis->count() }} Item</p>
        <a href="{{ route('barang.index') }}" class="text-sm text-blue-600 hover:underline mt-2 inline-block">Lihat Daftar Barang →</a>
    </div>
    <div class="bg-white p-5 rounded-lg shadow border-l-4 border-amber-500">
        <p class="text-sm text-slate-500">Penerimaan Menunggu Verifikasi Pemilik</p>
        <p class="text-2xl font-bold text-amber-600">{{ $penerimaanMenunggu }} Faktur</p>
        <a href="{{ route('penerimaan.create') }}" class="text-sm text-blue-600 hover:underline mt-2 inline-block">+ Catat Penerimaan Baru →</a>
    </div>
</div>
@endsection
