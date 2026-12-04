<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\DetailTransaksi;
use App\Models\Penerimaan;
use App\Models\Transaksi;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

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

        // Jika Admin Gudang, arahkan ke dashboard ringkas gudang
        if ($user->peran === 'admin_gudang') {
            $stokMenipis = Barang::whereColumn('stok', '<=', 'stok_minimum')->where('aktif', 1)->get();
            $penerimaanMenunggu = Penerimaan::where('status_verifikasi', 'menunggu')->count();
            return view('dashboard.gudang', compact('stokMenipis', 'penerimaanMenunggu'));
        }

        // Tugas 4g: Dashboard Pemilik
        $hariIni = now()->toDateString();

        $penjualanHariIni = Transaksi::whereDate('waktu', $hariIni)
            ->where('status', 'lunas')
            ->sum('total');

        $jumlahTransaksi = Transaksi::whereDate('waktu', $hariIni)
            ->where('status', 'lunas')
            ->count();

        // Laba kotor = (harga_satuan - harga_beli) * jumlah dari transaksi lunas hari ini
        $labaKotor = DetailTransaksi::join('transaksi', 'detail_transaksi.transaksi_id', '=', 'transaksi.id')
            ->whereDate('transaksi.waktu', $hariIni)
            ->where('transaksi.status', 'lunas')
            ->sum(DB::raw('(detail_transaksi.harga_satuan - detail_transaksi.harga_beli) * detail_transaksi.jumlah'));

        // Barang terlaris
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
            'penjualanHariIni', 'jumlahTransaksi', 'labaKotor',
            'barangTerlaris', 'stokMenipis', 'penerimaanMenunggu'
        ));
    }
}
