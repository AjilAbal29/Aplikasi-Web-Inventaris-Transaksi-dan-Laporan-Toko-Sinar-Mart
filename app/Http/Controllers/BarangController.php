<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class BarangController extends Controller
{
    public function index()
    {
        $barangs = Barang::orderBy('kode')->get();

        return view('barang.index', compact('barangs'));
    }

    public function create()
    {
        return view('barang.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'kode' => ['required', 'string', 'max:50', 'unique:barang,kode'],
            'nama' => ['required', 'string', 'max:150'],
            'kategori' => ['nullable', 'string', 'max:100'],
            'satuan' => ['nullable', 'string', 'max:50'],
            'harga_beli' => ['required', 'numeric', 'min:0'],
            'harga_jual' => ['required', 'numeric', 'min:0'],
            'stok' => ['required', 'integer', 'min:0'],
            'stok_minimum' => ['required', 'integer', 'min:0'],
            'aktif' => ['nullable'],
        ]);

        Barang::create([
            'kode' => $validated['kode'],
            'nama' => $validated['nama'],
            'kategori' => $validated['kategori'] ?? 'Umum',
            'satuan' => $validated['satuan'] ?? 'pcs',
            'harga_beli' => $validated['harga_beli'],
            'harga_jual' => $validated['harga_jual'],
            'stok' => $validated['stok'],
            'stok_minimum' => $validated['stok_minimum'],
            'aktif' => $request->has('aktif') ? (bool) $request->input('aktif') : true,
        ]);

        return redirect()->route('barang.index')
            ->with('success', 'Data barang berhasil ditambahkan.');
    }

    public function edit(string|int $kode)
    {
        $barang = Barang::where('kode', $kode)->firstOrFail();

        return view('barang.edit', compact('barang'));
    }

    public function update(Request $request, string|int $kode)
    {
        $barang = Barang::where('kode', $kode)->firstOrFail();

        $validated = $request->validate([
            'kode' => [
                'required',
                'string',
                'max:50',
                Rule::unique('barang', 'kode')->ignore($barang->kode, 'kode'),
            ],
            'nama' => ['required', 'string', 'max:150'],
            'kategori' => ['nullable', 'string', 'max:100'],
            'satuan' => ['nullable', 'string', 'max:50'],
            'harga_beli' => ['required', 'numeric', 'min:0'],
            'harga_jual' => ['required', 'numeric', 'min:0'],
            'stok' => ['required', 'integer', 'min:0'],
            'stok_minimum' => ['required', 'integer', 'min:0'],
            'aktif' => ['nullable'],
        ]);

        $barang->update([
            'kode' => $validated['kode'],
            'nama' => $validated['nama'],
            'kategori' => $validated['kategori'] ?? $barang->kategori,
            'satuan' => $validated['satuan'] ?? $barang->satuan,
            'harga_beli' => $validated['harga_beli'],
            'harga_jual' => $validated['harga_jual'],
            'stok' => $validated['stok'],
            'stok_minimum' => $validated['stok_minimum'],
            'aktif' => $request->has('aktif') ? (bool) $request->input('aktif') : $barang->aktif,
        ]);

        return redirect()->route('barang.index')
            ->with('success', 'Data barang berhasil diperbarui.');
    }

    public function toggle(string|int $kode)
    {
        $barang = Barang::where('kode', $kode)->firstOrFail();
        $barang->update([
            'aktif' => !$barang->aktif,
        ]);

        return redirect()->route('barang.index')
            ->with('success', 'Status aktif barang berhasil diubah.');
    }

    public function destroy(string|int $kode)
    {
        $barang = Barang::where('kode', $kode)->firstOrFail();
        $barang->delete();

        return redirect()->route('barang.index')
            ->with('success', 'Data barang berhasil dihapus.');
    }
}
