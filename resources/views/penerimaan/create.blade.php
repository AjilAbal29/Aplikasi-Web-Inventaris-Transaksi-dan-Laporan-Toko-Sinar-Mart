@extends('layouts.app')

@section('content')
<h2 class="text-2xl font-bold mb-4">Catat Penerimaan Barang (Admin Gudang)</h2>
<form action="{{ route('penerimaan.store') }}" method="POST" class="bg-white p-6 rounded-lg shadow max-w-xl space-y-4">
    @csrf
    <div class="grid grid-cols-2 gap-4">
        <div>
            <label class="block text-sm font-medium mb-1">Nomor Faktur</label>
            <input type="text" name="no_faktur" value="{{ old('no_faktur') }}" required class="w-full border rounded px-3 py-2">
        </div>
        <div>
            <label class="block text-sm font-medium mb-1">Tanggal</label>
            <input type="date" name="tanggal" value="{{ old('tanggal', date('Y-m-d')) }}" required class="w-full border rounded px-3 py-2">
        </div>
        <div>
            <label class="block text-sm font-medium mb-1">Pemasok</label>
            <select name="pemasok_id" required class="w-full border rounded px-3 py-2">
                @foreach($pemasoks as $pm)
                    <option value="{{ $pm->id }}">{{ $pm->nama }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-sm font-medium mb-1">Status Bayar</label>
            <select name="status_bayar" required class="w-full border rounded px-3 py-2">
                <option value="tunai">Tunai</option>
                <option value="utang">Utang</option>
            </select>
        </div>
    </div>

    <div>
        <label class="block text-sm font-medium mb-1">Pilih Barang</label>
        <select name="kode_barang" required class="w-full border rounded px-3 py-2">
            @foreach($barangs as $b)
                <option value="{{ $b->kode }}">{{ $b->kode }} - {{ $b->nama }} (Stok saat ini: {{ $b->stok }})</option>
            @endforeach
        </select>
    </div>

    <div class="grid grid-cols-3 gap-4">
        <div>
            <label class="block text-sm font-medium mb-1">Jumlah Faktur</label>
            <input type="number" name="jumlah_faktur" value="{{ old('jumlah_faktur') }}" required min="1" class="w-full border rounded px-3 py-2">
        </div>
        <div>
            <label class="block text-sm font-medium mb-1">Jumlah Baik</label>
            <input type="number" name="jumlah_baik" value="{{ old('jumlah_baik') }}" required min="0" class="w-full border rounded px-3 py-2">
        </div>
        <div>
            <label class="block text-sm font-medium mb-1">Jumlah Rusak</label>
            <input type="number" name="jumlah_rusak" value="{{ old('jumlah_rusak', 0) }}" required min="0" class="w-full border rounded px-3 py-2">
        </div>
    </div>

    <div>
        <label class="block text-sm font-medium mb-1">Catatan Kondisi Barang</label>
        <textarea name="catatan" rows="2" class="w-full border rounded px-3 py-2">{{ old('catatan') }}</textarea>
    </div>

    <div class="flex gap-3">
        <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded font-medium">Simpan (Menunggu Verifikasi)</button>
        <a href="{{ route('penerimaan.index') }}" class="bg-slate-300 px-4 py-2 rounded">Batal</a>
    </div>
</form>
@endsection
