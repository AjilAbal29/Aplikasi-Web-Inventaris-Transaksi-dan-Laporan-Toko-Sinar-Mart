<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\DetailPenerimaan;
use App\Models\JejakPerubahan;
use App\Models\Pemasok;
use App\Models\Penerimaan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class PenerimaanController extends Controller
{
    public function index()
    {
        $penerimaans = Penerimaan::with(['pemasok', 'details.barang', 'pembuat'])->latest('id')->get();
        return view('penerimaan.index', compact('penerimaans'));
    }

    public function create()
    {
        $pemasoks = Pemasok::all();
        $barangs  = Barang::where('aktif', 1)->get();
        return view('penerimaan.create', compact('pemasoks', 'barangs'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'no_faktur'     => 'required|string|max:50|unique:penerimaan,no_faktur',
            'pemasok_id'    => 'required|exists:pemasok,id',
            'tanggal'       => 'required|date',
            'status_bayar'  => 'required|in:tunai,utang',
            'jatuh_tempo'   => 'nullable|date',
            'kode_barang'   => 'required|exists:barang,kode',
            'jumlah_faktur' => 'required|integer|min:1',
            'jumlah_baik'   => 'required|integer|min:0',
            'jumlah_rusak'  => 'required|integer|min:0',
            'catatan'       => 'nullable|string',
        ]);

        if (($request->jumlah_baik + $request->jumlah_rusak) != $request->jumlah_faktur) {
            return back()->withErrors(['jumlah_faktur' => 'Jumlah baik + jumlah rusak harus sama dengan jumlah faktur.'])->withInput();
        }

        DB::transaction(function () use ($request) {
            $penerimaan = Penerimaan::create([
                'no_faktur'         => $request->no_faktur,
                'pemasok_id'        => $request->pemasok_id,
                'tanggal'           => $request->tanggal,
                'status_verifikasi' => 'menunggu',
                'status_bayar'      => $request->status_bayar,
                'jatuh_tempo'       => $request->status_bayar === 'utang' ? $request->jatuh_tempo : null,
                'dibuat_oleh'       => Auth::id(),
            ]);

            DetailPenerimaan::create([
                'penerimaan_id' => $penerimaan->id,
                'kode_barang'   => $request->kode_barang,
                'jumlah_faktur' => $request->jumlah_faktur,
                'jumlah_baik'   => $request->jumlah_baik,
                'jumlah_rusak'  => $request->jumlah_rusak,
                'catatan'       => $request->catatan,
            ]);
        });

        return redirect()->route('penerimaan.index')->with('success', 'Penerimaan dicatat (Menunggu Verifikasi). Stok belum bertambah.');
    }

    // Tugas 4f: Verifikasi oleh Pemilik
    public function verifikasi($id)
    {
        $penerimaan = Penerimaan::with('details.barang')->findOrFail($id);

        if ($penerimaan->status_verifikasi !== 'menunggu') {
            return back()->withErrors(['msg' => 'Faktur ini sudah diverifikasi sebelumnya.']);
        }

        DB::transaction(function () use ($penerimaan) {
            $penerimaan->update([
                'status_verifikasi' => 'disetujui',
                'diverifikasi_oleh' => Auth::id(),
            ]);

            foreach ($penerimaan->details as $detail) {
                $barang = $detail->barang;
                $stokLama = $barang->stok;

                // Tambah stok sebesar jumlah_baik saja
                $barang->increment('stok', $detail->jumlah_baik);

                $nilaiKerugian = $detail->jumlah_rusak * $barang->harga_beli;

                JejakPerubahan::create([
                    'pengguna_id' => Auth::id(),
                    'tabel'       => 'penerimaan',
                    'aksi'        => 'VERIFIKASI',
                    'nilai_lama'  => "Faktur {$penerimaan->no_faktur}: menunggu (Stok {$barang->kode}: {$stokLama})",
                    'nilai_baru'  => "disetujui | Baik: +{$detail->jumlah_baik} (Stok baru: {$barang->stok}) | Rusak: {$detail->jumlah_rusak} (Kerugian: Rp " . number_format($nilaiKerugian, 0, ',', '.') . ")",
                    'alasan'      => 'Verifikasi penerimaan barang oleh Pemilik',
                ]);
            }
        });

        return back()->with('success', 'Penerimaan disetujui! Stok bertambah sesuai jumlah baik & kerugian rusak tercatat.');
    }
}
