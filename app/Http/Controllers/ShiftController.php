<?php

namespace App\Http\Controllers;

use App\Models\Shift;

class ShiftController extends Controller
{
    public function index()
    {
        $shifts = Shift::with(['kasir', 'transaksis' => function ($q) {
            $q->where('status', 'lunas');
        }])->latest('waktu_buka')->get();

        // Hitung rincian metode pembayaran & uang seharusnya per shift
        foreach ($shifts as $shift) {
            $shift->tunai    = $shift->transaksis->where('metode_bayar', 'tunai')->sum('total');
            $shift->qris     = $shift->transaksis->where('metode_bayar', 'qris')->sum('total');
            $shift->transfer = $shift->transaksis->where('metode_bayar', 'transfer')->sum('total');
            $shift->uang_seharusnya = $shift->modal_awal + $shift->tunai;
        }

        return view('shift.index', compact('shifts'));
    }
}
