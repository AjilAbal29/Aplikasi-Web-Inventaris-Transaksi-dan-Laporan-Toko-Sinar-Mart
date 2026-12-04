<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use Illuminate\Http\Request;

class BarangController extends Controller
{
    public function index()
    {
        // Urutkan barang dengan stok menipis (aturan 8) di paling atas
        $barangs = Barang::orderByRaw('stok <= stok_minimum DESC')
                         ->orderBy('nama')
                         ->get();
        return view('barang.index', compact('barangs'));
    }

    public function create()
    {
        return view('barang.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'kode'         => 'required|string|max:20|unique:barang,kode',
            'nama'         => 'required|string|max:100',
            'kategori'     => 'required|string|max:50',
            'satuan'       => 'required|string|max:30',
            'harga_beli'   => 'required|numeric|min:0',
            'harga_jual'   => 'required|numeric|gte:harga_beli',
            'stok'         => 'required|integer|min:0',
            'stok_minimum' => 'required|integer|min:0',
        ], [
            'kode.unique'    => 'Kode barang sudah terdaftar.',
            'harga_jual.gte' => 'Harga jual tidak boleh lebih kecil dari harga beli.',
        ]);

        $validated['aktif'] = 1;
        Barang::create($validated);

        return redirect()->route('barang.index')->with('success', 'Barang berhasil ditambahkan.');
    }

    public function edit($kode)
    {
        $barang = Barang::findOrFail($kode);
        return view('barang.edit', compact('barang'));
    }

    public function update(Request $request, $kode)
    {
        $barang = Barang::findOrFail($kode);

        $validated = $request->validate([
            'nama'         => 'required|string|max:100',
            'kategori'     => 'required|string|max:50',
            'satuan'       => 'required|string|max:30',
            'harga_beli'   => 'required|numeric|min:0',
            'harga_jual'   => 'required|numeric|gte:harga_beli',
            'stok'         => 'required|integer|min:0',
            'stok_minimum' => 'required|integer|min:0',
        ]);

        // Trigger trg_t4_log_harga_barang otomatis mencatat jika harga berubah
        $barang->update($validated);

        return redirect()->route('barang.index')->with('success', 'Data barang berhasil diperbarui.');
    }

    public function toggleAktif($kode)
    {
        $barang = Barang::findOrFail($kode);
        $barang->update(['aktif' => $barang->aktif ? 0 : 1]);
        $status = $barang->aktif ? 'diaktifkan' : 'dinonaktifkan';

        return back()->with('success', "Barang {$barang->nama} berhasil {$status}.");
    }
}
