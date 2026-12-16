@extends('layouts.app')

@section('content')
@php
    $peranUser = strtolower((string) (auth()->user()->peran ?? auth()->user()->role ?? ''));
    $isOwner = in_array($peranUser, ['pemilik', 'owner'], true);
@endphp

<div class="flex justify-between items-center mb-4">
    <h2 class="text-2xl font-bold">Daftar Barang & Monitoring Stok</h2>
    @if($isOwner)
        <a href="{{ route('barang.create') }}" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded font-medium">+ Tambah Barang</a>
    @endif
</div>

<div class="bg-white rounded-lg shadow overflow-x-auto">
    <table class="w-full text-sm text-left">
        <thead class="bg-slate-200">
            <tr>
                <th class="p-3">Kode</th>
                <th class="p-3">Nama Barang</th>
                <th class="p-3">Kategori</th>
                <th class="p-3 text-right">Harga Beli</th>
                <th class="p-3 text-right">Harga Jual</th>
                <th class="p-3 text-center">Stok / Min</th>
                <th class="p-3 text-center">Status</th>
                @if($isOwner)
                    <th class="p-3 text-center">Aksi</th>
                @endif
            </tr>
        </thead>
        <tbody>
            @foreach($barangs as $b)
                @php $menipis = $b->stok <= $b->stok_minimum; @endphp
                <tr class="border-b {{ $menipis && $b->aktif ? 'bg-red-50' : '' }} {{ !$b->aktif ? 'opacity-50 bg-slate-100' : '' }}">
                    <td class="p-3 font-mono">{{ $b->kode }}</td>
                    <td class="p-3 font-medium">
                        {{ $b->nama }}
                        @if($menipis && $b->aktif)
                            <span class="ml-2 bg-red-600 text-white text-xs px-2 py-0.5 rounded">Stok Menipis!</span>
                        @endif
                    </td>
                    <td class="p-3">{{ $b->kategori }} ({{ $b->satuan }})</td>
                    <td class="p-3 text-right">Rp {{ number_format($b->harga_beli, 0, ',', '.') }}</td>
                    <td class="p-3 text-right">Rp {{ number_format($b->harga_jual, 0, ',', '.') }}</td>
                    <td class="p-3 text-center font-bold {{ $menipis ? 'text-red-600' : '' }}">
                        {{ $b->stok }} / {{ $b->stok_minimum }}
                    </td>
                    <td class="p-3 text-center">
                        <span class="px-2 py-1 rounded text-xs {{ $b->aktif ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-300 text-slate-700' }}">
                            {{ $b->aktif ? 'Aktif' : 'Nonaktif' }}
                        </span>
                    </td>
                    @if($isOwner)
                        <td class="p-3 text-center space-x-2">
                            <a href="{{ route('barang.edit', $b->kode) }}" class="text-blue-600 hover:underline">Edit</a>
                            <form action="{{ route('barang.toggle', $b->kode) }}" method="POST" class="inline">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="text-amber-600 hover:underline">
                                    {{ $b->aktif ? 'Nonaktifkan' : 'Aktifkan' }}
                                </button>
                            </form>
                        </td>
                    @endif
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
@endsection