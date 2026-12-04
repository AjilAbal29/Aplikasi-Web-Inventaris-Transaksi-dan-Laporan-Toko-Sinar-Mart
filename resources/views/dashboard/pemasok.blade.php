@extends('layouts.app')

@section('content')
<h2 class="text-2xl font-bold mb-2">Portal Pemasok: {{ auth()->user()->nama }}</h2>
<p class="text-sm text-slate-600 mb-4">Daftar pesanan restok, status penerimaan barang, dan status pembayaran dari Toko Sinar Mart.</p>

<div class="bg-white rounded-lg shadow overflow-x-auto">
    <table class="w-full text-sm text-left">
        <thead class="bg-slate-200">
            <tr>
                <th class="p-3">No. Faktur</th>
                <th class="p-3">Tanggal</th>
                <th class="p-3">Rincian Barang Restok</th>
                <th class="p-3 text-center">Status Penerimaan</th>
                <th class="p-3 text-center">Status Pembayaran</th>
                <th class="p-3 text-center">Jatuh Tempo</th>
            </tr>
        </thead>
        <tbody>
            @forelse($penerimaans as $p)
                <tr class="border-b">
                    <td class="p-3 font-mono font-bold">{{ $p->no_faktur }}</td>
                    <td class="p-3">{{ $p->tanggal }}</td>
                    <td class="p-3">
                        @foreach($p->details as $d)
                            <div>
                                <strong>{{ optional($d->barang)->nama }}</strong> —
                                Pesan/Faktur: {{ $d->jumlah_faktur }}
                                (Diterima Baik: {{ $d->jumlah_baik }}, Rusak: {{ $d->jumlah_rusak }})
                            </div>
                        @endforeach
                    </td>
                    <td class="p-3 text-center">
                        <span class="px-2 py-1 rounded text-xs font-bold {{ $p->status_verifikasi === 'disetujui' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                            {{ strtoupper($p->status_verifikasi) }}
                        </span>
                    </td>
                    <td class="p-3 text-center">
                        <span class="px-2 py-1 rounded text-xs font-bold {{ $p->status_bayar === 'tunai' ? 'bg-blue-100 text-blue-800' : 'bg-red-100 text-red-800' }}">
                            {{ $p->status_bayar === 'tunai' ? 'LUNAS (TUNAI)' : 'UTANG DAGANG' }}
                        </span>
                    </td>
                    <td class="p-3 text-center font-medium">
                        {{ $p->jatuh_tempo ?? '-' }}
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="p-4 text-center text-slate-500">Belum ada riwayat pesanan restok atau penerimaan untuk akun pemasok ini.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
