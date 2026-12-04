<?php

namespace App\Http\Controllers;

use App\Models\JejakPerubahan;
use App\Models\Transaksi;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class TransaksiController extends Controller
{
    public function index()
    {
        $transaksis = Transaksi::with(['shift.kasir', 'details.barang'])->latest('waktu')->get();

        // Deteksi otomatis potensi duplikat (total sama, kasir sama, waktu berdekatan <= 5 menit)
        $potensiDuplikatIds = [];
        for ($i = 0; $i < count($transaksis); $i++) {
            for ($j = $i + 1; $j < count($transaksis); $j++) {
                $t1 = $transaksis[$i];
                $t2 = $transaksis[$j];
                $selisihMenit = abs(Carbon::parse($t1->waktu)->diffInMinutes(Carbon::parse($t2->waktu)));

                if ($t1->total == $t2->total &&
                    optional($t1->shift)->kasir_id == optional($t2->shift)->kasir_id &&
                    $selisihMenit <= 5) {
                    $potensiDuplikatIds[] = $t1->id;
                    $potensiDuplikatIds[] = $t2->id;
                }
            }
        }

        return view('transaksi.index', compact('transaksis', 'potensiDuplikatIds'));
    }

    public function tandaiDuplikat(Request $request, $id)
    {
        $request->validate(['alasan' => 'required|string|min:5']);
        $transaksi = Transaksi::findOrFail($id);

        if ($transaksi->status === 'diduga_duplikat') {
            return back()->withErrors(['msg' => 'Transaksi ini sudah ditandai diduga duplikat.']);
        }

        $statusLama = $transaksi->status;
        $transaksi->update(['status' => 'diduga_duplikat']);

        JejakPerubahan::create([
            'pengguna_id' => Auth::id(),
            'tabel'       => 'transaksi',
            'aksi'        => 'TANDAI_DUPLIKAT',
            'nilai_lama'  => "{$transaksi->no_transaksi}: {$statusLama}",
            'nilai_baru'  => "{$transaksi->no_transaksi}: diduga_duplikat",
            'alasan'      => $request->alasan,
        ]);

        return back()->with('success', 'Transaksi berhasil ditandai sebagai diduga duplikat dan dicatat di jejak perubahan.');
    }
}
