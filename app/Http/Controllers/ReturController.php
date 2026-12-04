<?php

namespace App\Http\Controllers;

use App\Models\JejakPerubahan;
use App\Models\Retur;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class ReturController extends Controller
{
    public function index()
    {
        $returs = Retur::with(['transaksi', 'barang'])->latest('id')->get();
        return view('retur.index', compact('returs'));
    }

    public function setujui($id)
    {
        $retur = Retur::with('barang')->findOrFail($id);

        if ($retur->status !== 'menunggu') {
            return back()->withErrors(['msg' => 'Retur sudah diproses.']);
        }

        DB::transaction(function () use ($retur) {
            $retur->update([
                'status'         => 'disetujui',
                'disetujui_oleh' => Auth::id(),
            ]);

            $barang = $retur->barang;

            if ($retur->layak_jual == 1) {
                $barang->increment('stok', $retur->jumlah);
                $ket = "Layak jual: Stok {$barang->kode} bertambah +{$retur->jumlah}";
            } else {
                $kerugian = $retur->jumlah * $barang->harga_beli;
                $ket = "Barang rusak: Stok tidak bertambah, dicatat sebagai kerugian Rp " . number_format($kerugian, 0, ',', '.');
            }

            JejakPerubahan::create([
                'pengguna_id' => Auth::id(),
                'tabel'       => 'retur',
                'aksi'        => 'SETUJUI_RETUR',
                'nilai_lama'  => "Retur {$retur->no_retur}: menunggu",
                'nilai_baru'  => "disetujui | {$ket}",
                'alasan'      => $retur->alasan,
            ]);
        });

        return back()->with('success', 'Nota retur disetujui dan stok/kerugian telah diperbarui.');
    }
}
