<?php

namespace App\Http\Controllers;

use App\Models\JenisPertanggungjawaban;
use App\Models\PaketPengadaan;
use App\Models\Pengajuan;
use App\Models\Penyedia;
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

        $paketList = PaketPengadaan::with('roKro')
            ->whereHas('roKro', fn ($q) => $q->where('status', '!=', 'void'))
            ->orderBy('nama')
            ->get()
            ->map(function (PaketPengadaan $paket) {
                $terpakai = (float) Pengajuan::where('paket_id', $paket->id)->sum('nominal');
                $pagu = $paket->totalPagu();
                $batas = $paket->nilai_kontrak !== null && (float) $paket->nilai_kontrak > 0
                    ? min($pagu, (float) $paket->nilai_kontrak)
                    : $pagu;

                return [
                    'id' => $paket->id,
                    'nama' => $paket->nama,
                    'kode_rup' => $paket->kode_rup,
                    'mak' => $paket->roKro ? $paket->roKro->kodeLengkap() : '-',
                    'pagu' => $batas,
                    'terpakai' => $terpakai,
                    'sisa' => max(0, $batas - $terpakai),
                ];
            });

        $jenisList = JenisPertanggungjawaban::has('templates')->orderBy('nama')->get();
        $penyediaList = Penyedia::orderBy('nama')->get();

        return view('realisasi.index', compact(
            'transaksi',
            'proses',
            'realisasi',
            'totalPaket',
            'paketList',
            'jenisList',
            'penyediaList'
        ));
    }
}
