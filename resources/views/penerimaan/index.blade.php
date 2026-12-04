@extends('layouts.app')

@section('content')
<div class="flex justify-between items-center mb-4">
    <h2 class="text-2xl font-bold">Daftar Penerimaan Barang</h2>
    @if(auth()->user()->peran === 'admin_gudang')
        <a href="{{ route('penerimaan.create') }}" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded font-medium">+ Catat Penerimaan</a>
    @endif
</div>

<div class="bg-white rounded-lg shadow overflow-x-auto">
    <table class="w-full text-sm text-left">
        <thead class="bg-slate-200">
            <tr>
                <th class="p-3">No. Faktur</th>
                <th class="p-3">Pemasok</th>
                <th class="p-3">Tanggal</th>
                <th class="p-3">Rincian Barang (Faktur / Baik / Rusak)</th>
                <th class="p-3">Catatan</th>
                <th class="p-3 text-center">Status</th>
                @if(auth()->user()->peran === 'pemilik')
                    <th class="p-3 text-center">Aksi Verifikasi</th>
                @endif
            </tr>
        </thead>
        <tbody>
            @foreach($penerimaans as $p)
                <tr class="border-b">
                    <td class="p-3 font-mono font-bold">{{ $p->no_faktur }}</td>
                    <td class="p-3">{{ optional($p->pemasok)->nama }}</td>
                    <td class="p-3">{{ $p->tanggal }}</td>
                    <td class="p-3">
                        @foreach($p->details as $d)
                            <div>
                                <strong>{{ optional($d->barang)->nama }}</strong>:
                                Faktur {{ $d->jumlah_faktur }} |
                                <span class="text-emerald-600 font-bold">Baik: {{ $d->jumlah_baik }}</span> |
                                <span class="text-red-600 font-bold">Rusak: {{ $d->jumlah_rusak }}</span>
                            </div>
                        @endforeach
                    </td>
                    <td class="p-3 text-slate-600">{{ $p->details->first()->catatan ?? '-' }}</td>
                    <td class="p-3 text-center">
                        <span class="px-2 py-1 rounded text-xs font-semibold {{ $p->status_verifikasi === 'disetujui' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                            {{ strtoupper($p->status_verifikasi) }}
                        </span>
                    </td>
                    @if(auth()->user()->peran === 'pemilik')
                        <td class="p-3 text-center">
                            @if($p->status_verifikasi === 'menunggu')
                                <form action="{{ route('penerimaan.verifikasi', $p->id) }}" method="POST">
                                    @csrf
                                    <button type="submit" onclick="return confirm('Setujui penerimaan ini? Stok akan bertambah sesuai jumlah baik.')"
                                            class="bg-emerald-600 hover:bg-emerald-700 text-white px-3 py-1 rounded text-xs font-medium">
                                        Verifikasi & Setujui
                                    </button>
                                </form>
                            @else
                                <span class="text-xs text-slate-400">Terverifikasi</span>
                            @endif
                        </td>
                    @endif
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
@endsection
