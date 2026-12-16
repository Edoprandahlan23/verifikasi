<?php

namespace App\Http\Controllers;

use App\Models\Pengajuan;
use App\Models\RevisiAnggaran;
use App\Models\RoKro;
use App\Support\Peran;

class DashboardController extends Controller
{
    /**
     * Dashboard hanya memuat dua kotak: Proses dan Selesai.
     * Angkanya khusus untuk peran yang sedang login (tahap pihak lain tidak ditampilkan).
     *
     *  Proses  = pengajuan yang sekarang ada di tangan peran ini (antrean).
     *  Selesai = pengajuan yang bagian peran ini sudah dirampungkan (sudah disetujui dan diteruskan).
     *            Untuk PPSPM berarti pengajuan yang tuntas seluruhnya.
     *  Admin   = tidak punya tahap, jadi melihat total seluruh pengajuan.
     */
    public function index()
    {
        $user = auth()->user();

        if ($user->peran === 'anggaran') {
            $roAktifQuery = RoKro::where('status', 'aktif');
            $totalPagu = (float) (clone $roAktifQuery)->daun()->sum('pagu');
            $totalPaket = (float) (clone $roAktifQuery)->whereHas('paket')->sum('pagu');
            $prosesRealisasi = (float) Pengajuan::whereNotNull('paket_id')
                ->where('status', '!=', 'selesai')
                ->sum('nominal');
            $totalRealisasi = (float) Pengajuan::whereNotNull('paket_id')
                ->where('status', 'selesai')
                ->sum('nominal');

            return view('dashboard_anggaran', [
                'roAktif' => (clone $roAktifQuery)->count(),
                'revisi' => RevisiAnggaran::count(),
                'voidMenunggu' => RoKro::where('status', 'void_diajukan')->count(),
                'totalPagu' => $totalPagu,
                'totalPaket' => $totalPaket,
                'prosesRealisasi' => $prosesRealisasi,
                'totalRealisasi' => $totalRealisasi,
            ]);
        }

        $voidMenunggu = $user->peran === 'ppk' ? RoKro::where('status', 'void_diajukan')->count() : 0;
        $tahapSaya = Peran::tahapDari($user->peran);
        $totalPaguDipa = (float) RoKro::where('status', 'aktif')->daun()->sum('pagu');

        if ($tahapSaya === null) {
            $antrean = collect();
            $aktifQuery = Pengajuan::where('status', '!=', 'selesai');
            $proses = (clone $aktifQuery)->count();
            $nilaiAktif = (float) (clone $aktifQuery)->sum('nominal');
            $selesaiQuery = Pengajuan::where('status', 'selesai');
            $selesai = (clone $selesaiQuery)->count();
            $nilaiSelesai = (float) (clone $selesaiQuery)->sum('nominal');
        } else {
            $antrean = Pengajuan::with('jenis')
                ->where('tahap', $tahapSaya)
                ->where('status', '!=', 'selesai')
                ->latest()
                ->get();

            $proses = $antrean->count();
            $nilaiAktif = (float) $antrean->sum('nominal');

            $selesaiQuery = Pengajuan::whereHas('riwayat', fn ($q) => $q
                    ->where('peran', $user->peran)
                    ->where('keputusan', 'setuju'))
                ->where(fn ($q) => $q
                    ->where('tahap', '!=', $tahapSaya)
                    ->orWhere('status', 'selesai'));
            $selesai = (clone $selesaiQuery)->count();
            $nilaiSelesai = (float) (clone $selesaiQuery)->sum('nominal');
        }

        return view('dashboard', compact(
            'antrean',
            'proses',
            'nilaiAktif',
            'selesai',
            'nilaiSelesai',
            'totalPaguDipa',
            'tahapSaya',
            'voidMenunggu'
        ));
    }
}
