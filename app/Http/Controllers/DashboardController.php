<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\DetailTransaksi;
use App\Models\Penerimaan;
use App\Models\Transaksi;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        $user = Auth::user();

        if ($user->peran === 'kasir') {
            $shiftAktif = \App\Models\Shift::where('kasir_id', $user->id)
                ->whereNull('waktu_tutup')
                ->latest('waktu_buka')
                ->first();

            $transaksis = \App\Models\Transaksi::with('details.barang')
                ->whereHas('shift', fn($q) => $q->where('kasir_id', $user->id))
                ->latest('waktu')
                ->limit(10)
                ->get();

            $barangs = Barang::where('aktif', 1)->where('stok', '>', 0)->get();

            return view('dashboard.kasir', compact('shiftAktif', 'transaksis', 'barangs'));
        }

        if ($user->peran === 'admin_gudang') {
            $stokMenipis = Barang::whereColumn('stok', '<=', 'stok_minimum')->where('aktif', 1)->get();
            $penerimaanMenunggu = Penerimaan::where('status_verifikasi', 'menunggu')->count();

            return view('dashboard.gudang', compact('stokMenipis', 'penerimaanMenunggu'));
        }

        if ($user->peran === 'pemasok') {
            $penerimaans = Penerimaan::with('details.barang')
                ->where(function ($query) use ($user) {
                    if (!empty($user->pemasok_id)) {
                        $query->where('pemasok_id', $user->pemasok_id);
                    } else {
                        $query->whereHas('pemasok', fn($q) => $q->where('nama', $user->nama));
                    }
                })
                ->orderByDesc('id')
                ->get();

            $menungguVerifikasi = $penerimaans->where('status_verifikasi', 'menunggu')->count();
            $terverifikasi = $penerimaans->where('status_verifikasi', 'terverifikasi')->count();

            $fakturLunas = $penerimaans->filter(
                fn($item) => strtolower((string) ($item->status_bayar ?? '')) === 'lunas'
            )->count();

            $fakturUtang = $penerimaans->filter(
                fn($item) => strtolower((string) ($item->status_bayar ?? '')) === 'utang'
            )->count();

            $fakturTunai = $penerimaans->filter(
                fn($item) => strtolower((string) ($item->status_bayar ?? '')) === 'tunai'
            )->count();

            return view('dashboard.pemasok', compact(
                'penerimaans',
                'menungguVerifikasi',
                'terverifikasi',
                'fakturLunas',
                'fakturUtang',
                'fakturTunai'
            ));
        }

        if ($user->peran !== 'pemilik') {
            abort(403);
        }

        $hariIni = now()->toDateString();

        $penjualanHariIni = Transaksi::whereDate('waktu', $hariIni)
            ->where('status', 'lunas')
            ->sum('total');

        $jumlahTransaksi = Transaksi::whereDate('waktu', $hariIni)
            ->where('status', 'lunas')
            ->count();

        $labaKotor = DetailTransaksi::join('transaksi', 'detail_transaksi.transaksi_id', '=', 'transaksi.id')
            ->whereDate('transaksi.waktu', $hariIni)
            ->where('transaksi.status', 'lunas')
            ->sum(DB::raw('(detail_transaksi.harga_satuan - detail_transaksi.harga_beli) * detail_transaksi.jumlah'));

        $barangTerlaris = DetailTransaksi::join('barang', 'detail_transaksi.kode_barang', '=', 'barang.kode')
            ->join('transaksi', 'detail_transaksi.transaksi_id', '=', 'transaksi.id')
            ->where('transaksi.status', 'lunas')
            ->select('barang.nama', 'barang.kode', DB::raw('SUM(detail_transaksi.jumlah) as total_terjual'))
            ->groupBy('barang.kode', 'barang.nama')
            ->orderByDesc('total_terjual')
            ->limit(5)
            ->get();

        $stokMenipis = Barang::whereColumn('stok', '<=', 'stok_minimum')->where('aktif', 1)->get();
        $penerimaanMenunggu = Penerimaan::with('pemasok')->where('status_verifikasi', 'menunggu')->get();

        return view('dashboard.pemilik', compact(
            'penjualanHariIni',
            'jumlahTransaksi',
            'labaKotor',
            'barangTerlaris',
            'stokMenipis',
            'penerimaanMenunggu'
        ));
    }
}