<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\Pemasok;
use App\Models\Penerimaan;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class PenerimaanController extends Controller
{
    public function index()
    {
        $penerimaans = Penerimaan::orderByDesc('id')->get();
        $penerimaan = $penerimaans;

        return view('penerimaan.index', compact('penerimaans', 'penerimaan'));
    }

    public function create()
    {
        $barangs = Barang::where('aktif', 1)->get();
        $barang = $barangs;

        if (class_exists(Pemasok::class)) {
            $pemasoks = Pemasok::all();
        } else {
            $pemasoks = User::where('peran', 'pemasok')->get();
        }

        return view('penerimaan.create', compact('barang', 'barangs', 'pemasoks'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'no_faktur' => ['required', 'string', 'max:100'],
            'pemasok_id' => ['nullable'],
            'pemasok' => ['nullable', 'string', 'max:150'],
            'tanggal' => ['required', 'date'],
            'barang_id' => ['nullable'],
            'jumlah_faktur' => ['nullable', 'integer', 'min:0'],
            'jumlah_baik' => ['nullable', 'integer', 'min:0'],
            'jumlah_rusak' => ['nullable', 'integer', 'min:0'],
            'status_pembayaran' => ['nullable', 'in:lunas,utang,tunai'],
            'tanggal_jatuh_tempo' => ['nullable', 'date', 'required_if:status_pembayaran,utang'],
            'catatan' => ['nullable', 'string'],
        ]);

        $statusBayar = $validated['status_pembayaran'] ?? 'utang';
        $jatuhTempo = $statusBayar === 'utang'
            ? ($validated['tanggal_jatuh_tempo'] ?? null)
            : null;

        Penerimaan::create([
            'no_faktur' => $validated['no_faktur'],
            'pemasok_id' => $validated['pemasok_id'] ?? null,
            'pemasok' => $validated['pemasok'] ?? 'PT Sumber Makmur',
            'tanggal' => $validated['tanggal'],
            'barang_id' => $validated['barang_id'] ?? null,
            'jumlah_faktur' => $validated['jumlah_faktur'] ?? 0,
            'jumlah_baik' => $validated['jumlah_baik'] ?? 0,
            'jumlah_rusak' => $validated['jumlah_rusak'] ?? 0,
            'status_pembayaran' => $statusBayar,
            'tanggal_jatuh_tempo' => $jatuhTempo,
            'status' => 'MENUNGGU',
            'dibuat_oleh' => Auth::id(),
            'catatan' => $validated['catatan'] ?? null,
        ]);

        return redirect()->route('penerimaan.index')
            ->with('success', 'Data penerimaan berhasil disimpan.');
    }

    public function verifikasi(Request $request, $id)
    {
        $validated = $request->validate([
            'status_pembayaran' => ['nullable', 'in:lunas,utang,tunai'],
            'tanggal_jatuh_tempo' => ['nullable', 'date', 'required_if:status_pembayaran,utang'],
            'catatan' => ['nullable', 'string'],
        ]);

        DB::transaction(function () use ($validated, $id) {
            $penerimaan = Penerimaan::findOrFail($id);

            $statusBayar = $validated['status_pembayaran']
                ?? ($penerimaan->status_pembayaran ?? 'lunas');

            $jatuhTempo = $statusBayar === 'utang'
                ? ($validated['tanggal_jatuh_tempo'] ?? $penerimaan->tanggal_jatuh_tempo)
                : null;

            $penerimaan->update([
                'status_pembayaran' => $statusBayar,
                'tanggal_jatuh_tempo' => $jatuhTempo,
                'status' => 'DISETUJUI',
                'catatan' => $validated['catatan'] ?? $penerimaan->catatan,
            ]);

            if (!empty($penerimaan->barang_id) && !empty($penerimaan->jumlah_baik)) {
                Barang::where('id', $penerimaan->barang_id)
                    ->increment('stok', $penerimaan->jumlah_baik);
            }
        });

        return redirect()->route('penerimaan.index')
            ->with('success', 'Penerimaan berhasil diverifikasi.');
    }
}
