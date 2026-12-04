@extends('layouts.app')

@section('content')
<h2 class="text-2xl font-bold mb-4">Daftar & Persetujuan Nota Retur</h2>

<div class="bg-white rounded-lg shadow overflow-x-auto">
    <table class="w-full text-sm text-left">
        <thead class="bg-slate-200">
            <tr>
                <th class="p-3">No. Retur</th>
                <th class="p-3">No. Transaksi</th>
                <th class="p-3">Barang</th>
                <th class="p-3 text-center">Jumlah</th>
                <th class="p-3">Alasan & Tindakan</th>
                <th class="p-3 text-center">Kondisi</th>
                <th class="p-3 text-center">Status</th>
                <th class="p-3 text-center">Aksi</th>
            </tr>
        </thead>
        <tbody>
            @foreach($returs as $r)
                <tr class="border-b">
                    <td class="p-3 font-mono font-bold">{{ $r->no_retur }}</td>
                    <td class="p-3 font-mono">{{ optional($r->transaksi)->no_transaksi }}</td>
                    <td class="p-3">{{ optional($r->barang)->nama }}</td>
                    <td class="p-3 text-center font-bold">{{ $r->jumlah }}</td>
                    <td class="p-3">{{ $r->alasan }} ({{ str_replace('_', ' ', $r->tindakan) }})</td>
                    <td class="p-3 text-center">
                        <span class="px-2 py-1 rounded text-xs font-semibold {{ $r->layak_jual ? 'bg-blue-100 text-blue-800' : 'bg-red-100 text-red-800' }}">
                            {{ $r->layak_jual ? 'Layak Jual (+Stok)' : 'Rusak (Kerugian)' }}
                        </span>
                    </td>
                    <td class="p-3 text-center uppercase text-xs font-bold">{{ $r->status }}</td>
                    <td class="p-3 text-center">
                        @if($r->status === 'menunggu')
                            <form action="{{ route('retur.setujui', $r->id) }}" method="POST">
                                @csrf
                                <button type="submit" class="bg-emerald-600 hover:bg-emerald-700 text-white px-3 py-1 rounded text-xs">
                                    Setujui Retur
                                </button>
                            </form>
                        @else
                            <span class="text-xs text-slate-400">Selesai</span>
                        @endif
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
@endsection
