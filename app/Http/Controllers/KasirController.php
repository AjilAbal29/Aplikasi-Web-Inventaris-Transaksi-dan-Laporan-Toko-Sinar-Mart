<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\DetailTransaksi;
use App\Models\Shift;
use App\Models\Transaksi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class KasirController extends Controller
{
    public function bukaShift(Request $request)
    {
        $request->validate(['modal_awal' => 'required|numeric|min:0']);

        $cekShift = Shift::where('kasir_id', Auth::id())->whereNull('waktu_tutup')->exists();
        if ($cekShift) {
            return back()->withErrors(['msg' => 'Anda masih memiliki shift yang terbuka.']);
        }

        Shift::create([
            'kasir_id'   => Auth::id(),
            'waktu_buka' => now(),
            'modal_awal' => $request->modal_awal,
            'terkunci'   => 0,
        ]);

        return back()->with('success', 'Shift kasir berhasil dibuka!');
    }

    public function simpanTransaksi(Request $request)
    {
        $request->validate([
            'kode_barang'   => 'required|exists:barang,kode',
            'jumlah'        => 'required|integer|min:1',
            'metode_bayar'  => 'required|in:tunai,qris,transfer',
            'nominal_bayar' => 'required|numeric|min:0',
        ]);

        $shift = Shift::where('kasir_id', Auth::id())->whereNull('waktu_tutup')->first();
        if (!$shift) {
            return back()->withErrors(['msg' => 'Buka shift terlebih dahulu sebelum melakukan transaksi.']);
        }

        $barang = Barang::findOrFail($request->kode_barang);

        if ($barang->stok < $request->jumlah) {
            return back()->withErrors(['msg' => "Stok {$barang->nama} tidak mencukupi (Sisa: {$barang->stok})."]);
        }

        $subtotal = $barang->harga_jual * $request->jumlah;
        $diskon = $subtotal > 100000 ? ($subtotal * 0.05) : 0;
        $total = $subtotal - $diskon;

        if ($request->metode_bayar === 'tunai' && $request->nominal_bayar < $total) {
            return back()->withErrors(['msg' => 'Nominal bayar tunai kurang dari total belanja!']);
        }

        $nominalBayar = $request->metode_bayar === 'tunai' ? $request->nominal_bayar : $total;
        $kembalian = $nominalBayar - $total;

        DB::transaction(function () use ($shift, $barang, $request, $subtotal, $diskon, $total, $nominalBayar, $kembalian) {
            $urutan = Transaksi::count() + 1;
            $noTrx = 'TRX-' . date('Ymd') . '-' . str_pad($urutan, 4, '0', STR_PAD_LEFT);

            $trx = Transaksi::create([
                'no_transaksi'    => $noTrx,
                'kunci_idempoten' => (string) Str::uuid(),
                'shift_id'        => $shift->id,
                'waktu'           => now(),
                'subtotal'        => $subtotal,
                'diskon'          => $diskon,
                'total'           => $total,
                'metode_bayar'    => $request->metode_bayar,
                'nominal_bayar'   => $nominalBayar,
                'kembalian'       => $kembalian,
                'status'          => 'lunas',
            ]);

            DetailTransaksi::create([
                'transaksi_id' => $trx->id,
                'kode_barang'  => $barang->kode,
                'jumlah'       => $request->jumlah,
                'harga_satuan' => $barang->harga_jual,
                'harga_beli'   => $barang->harga_beli,
            ]);

            $barang->decrement('stok', $request->jumlah);
        });

        return back()->with('success', "Transaksi berhasil! Total: Rp " . number_format($total, 0, ',', '.') . " | Kembalian: Rp " . number_format($kembalian, 0, ',', '.'));
    }

    public function tutupShift(Request $request)
    {
        $request->validate([
            'uang_fisik'          => 'required|numeric|min:0',
            'catatan_klarifikasi' => 'nullable|string',
        ]);

        $shift = Shift::where('kasir_id', Auth::id())->whereNull('waktu_tutup')->firstOrFail();

        $penjualanTunai = Transaksi::where('shift_id', $shift->id)
            ->where('metode_bayar', 'tunai')
            ->where('status', 'lunas')
            ->sum('total');

        $uangSeharusnya = $shift->modal_awal + $penjualanTunai;
        $selisih = $request->uang_fisik - $uangSeharusnya;

        $shift->update([
            'waktu_tutup'         => now(),
            'uang_fisik'          => $request->uang_fisik,
            'selisih'             => $selisih,
            'terkunci'            => 1,
            'catatan_klarifikasi' => $request->catatan_klarifikasi,
        ]);

        return back()->with('success', 'Shift berhasil ditutup & dikunci!');
    }
}
