<?php

namespace App\Http\Controllers;

use App\Models\PaketPengadaan;
use App\Models\Pengajuan;
use Illuminate\Http\Request;

/** Realisasi Pengadaan (Staf PPK): rekap dan daftar transaksi yang berasal dari paket */
class RealisasiController extends Controller
{
    public function index(Request $request)
    {
        abort_unless($request->user()->peran === 'staf_ppk', 403, 'Hanya Staf PPK.');

        $transaksi = Pengajuan::with(['paket.roKro', 'jenis'])->whereNotNull('paket_id')->latest()->get();

        $proses = $transaksi->reject(fn ($p) => $p->sudahDibayar())->sum('nominal');
        $realisasi = $transaksi->filter(fn ($p) => $p->sudahDibayar())->sum('nominal');
        $totalPaket = PaketPengadaan::with('roKro')->get()->sum(fn ($p) => $p->totalPagu());

        return view('realisasi.index', compact('transaksi', 'proses', 'realisasi', 'totalPaket'));
    }
}
