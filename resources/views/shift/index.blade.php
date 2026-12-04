@extends('layouts.app')

@section('content')
<h2 class="text-2xl font-bold mb-4">Ringkasan Tutup Shift Kasir</h2>

<div class="bg-white rounded-lg shadow overflow-x-auto">
    <table class="w-full text-sm text-left">
        <thead class="bg-slate-200">
            <tr>
                <th class="p-3">Kasir & Waktu</th>
                <th class="p-3 text-right">Modal Awal</th>
                <th class="p-3 text-right">Penjualan per Metode</th>
                <th class="p-3 text-right">Uang Seharusnya</th>
                <th class="p-3 text-right">Uang Fisik</th>
                <th class="p-3 text-right">Selisih</th>
                <th class="p-3 text-center">Status Kunci</th>
                <th class="p-3">Catatan Klarifikasi</th>
            </tr>
        </thead>
        <tbody>
            @foreach($shifts as $s)
                <tr class="border-b {{ $s->selisih != 0 || $s->catatan_klarifikasi ? 'bg-amber-50' : '' }}">
                    <td class="p-3">
                        <strong>{{ optional($s->kasir)->nama }}</strong>
                        <div class="text-xs text-slate-500">Buka: {{ $s->waktu_buka }}</div>
                        <div class="text-xs text-slate-500">Tutup: {{ $s->waktu_tutup ?? 'Masih Buka' }}</div>
                    </td>
                    <td class="p-3 text-right">Rp {{ number_format($s->modal_awal, 0, ',', '.') }}</td>
                    <td class="p-3 text-right text-xs">
                        <div>Tunai: Rp {{ number_format($s->tunai, 0, ',', '.') }}</div>
                        <div>QRIS: Rp {{ number_format($s->qris, 0, ',', '.') }}</div>
                        <div>Transfer: Rp {{ number_format($s->transfer, 0, ',', '.') }}</div>
                    </td>
                    <td class="p-3 text-right font-semibold">Rp {{ number_format($s->uang_seharusnya, 0, ',', '.') }}</td>
                    <td class="p-3 text-right">Rp {{ number_format($s->uang_fisik ?? 0, 0, ',', '.') }}</td>
                    <td class="p-3 text-right font-bold {{ ($s->selisih ?? 0) < 0 ? 'text-red-600' : 'text-emerald-600' }}">
                        Rp {{ number_format($s->selisih ?? 0, 0, ',', '.') }}
                    </td>
                    <td class="p-3 text-center">
                        <span class="px-2 py-1 rounded text-xs {{ $s->terkunci ? 'bg-slate-700 text-white' : 'bg-amber-200 text-amber-900' }}">
                            {{ $s->terkunci ? 'Terkunci' : 'Terbuka' }}
                        </span>
                    </td>
                    <td class="p-3">
                        @if($s->catatan_klarifikasi)
                            <span class="bg-red-100 text-red-800 px-2 py-1 rounded text-xs font-medium">
                                ⚠️ {{ $s->catatan_klarifikasi }}
                            </span>
                        @else
                            <span class="text-slate-400">-</span>
                        @endif
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
@endsection
