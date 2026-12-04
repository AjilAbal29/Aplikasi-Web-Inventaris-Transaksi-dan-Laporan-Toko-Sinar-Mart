@extends('layouts.app')

@section('content')
<h2 class="text-2xl font-bold mb-4">Status Transaksi Penjualan (Audit Duplikat)</h2>

<div class="bg-white rounded-lg shadow overflow-x-auto">
    <table class="w-full text-sm text-left">
        <thead class="bg-slate-200">
            <tr>
                <th class="p-3">No. Transaksi</th>
                <th class="p-3">Waktu</th>
                <th class="p-3">Kasir</th>
                <th class="p-3 text-right">Total</th>
                <th class="p-3 text-center">Metode</th>
                <th class="p-3 text-center">Status</th>
                <th class="p-3">Tandai Diduga Duplikat</th>
            </tr>
        </thead>
        <tbody>
            @foreach($transaksis as $t)
                @php $potensi = in_array($t->id, $potensiDuplikatIds); @endphp
                <tr class="border-b {{ $t->status === 'diduga_duplikat' ? 'bg-red-100' : ($potensi ? 'bg-amber-50' : '') }}">
                    <td class="p-3 font-mono font-bold">
                        {{ $t->no_transaksi }}
                        @if($potensi && $t->status === 'lunas')
                            <span class="block text-xs text-amber-700 font-sans">⚠️ Kemiripan waktu & nominal</span>
                        @endif
                    </td>
                    <td class="p-3">{{ $t->waktu }}</td>
                    <td class="p-3">{{ optional(optional($t->shift)->kasir)->nama ?? '-' }}</td>
                    <td class="p-3 text-right font-bold">Rp {{ number_format($t->total, 0, ',', '.') }}</td>
                    <td class="p-3 text-center uppercase">{{ $t->metode_bayar }}</td>
                    <td class="p-3 text-center">
                        <span class="px-2 py-1 rounded text-xs font-bold {{ $t->status === 'lunas' ? 'bg-emerald-100 text-emerald-800' : 'bg-red-600 text-white' }}">
                            {{ strtoupper(str_replace('_', ' ', $t->status)) }}
                        </span>
                    </td>
                    <td class="p-3">
                        @if($t->status === 'lunas')
                            <form action="{{ route('transaksi.duplikat', $t->id) }}" method="POST" class="flex gap-2">
                                @csrf
                                <input type="text" name="alasan" placeholder="Alasan penandaan..." required
                                       class="border rounded px-2 py-1 text-xs w-48">
                                <button type="submit" class="bg-red-600 hover:bg-red-700 text-white px-2 py-1 rounded text-xs">
                                    Tandai Duplikat
                                </button>
                            </form>
                        @else
                            <span class="text-xs text-red-700 font-medium">Terkunci (Diduga Duplikat)</span>
                        @endif
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
@endsection
