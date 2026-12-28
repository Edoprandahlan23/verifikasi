<?php

namespace App\Http\Controllers;

use App\Models\PaketPengadaan;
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
            $totalPaket = (float) PaketPengadaan::with('roKro')
                ->whereHas('roKro', fn ($q) => $q->where('status', 'aktif'))
                ->get()
                ->sum(fn (PaketPengadaan $p) => $p->totalPagu());
            $prosesRealisasi = (float) Pengajuan::whereNotNull('paket_id')
                ->where('status', '!=', 'selesai')
                ->sum('nominal');
            $totalRealisasi = (float) Pengajuan::whereNotNull('paket_id')
                ->where('status', 'selesai')
                ->sum('nominal');

            $serapanAkun = RoKro::with(['parent.parent.parent.parent.parent.parent', 'pakets.pengajuan'])
                ->where('status', 'aktif')
                ->where('level', 'akun')
                ->orderBy('kode')
                ->get()
                ->map(function (RoKro $akun) {
                    $pagu = (float) $akun->pagu;
                    $komitmen = (float) $akun->pakets->sum(fn (PaketPengadaan $p) => $p->totalPagu());
                    $semuaPengajuan = $akun->pakets->flatMap->pengajuan;
                    $realisasi = (float) $semuaPengajuan->where('status', 'selesai')->sum('nominal');
                    $proses = (float) $semuaPengajuan->where('status', '!=', 'selesai')->sum('nominal');
                    $sisa = max(0.0, $pagu - $realisasi - $proses);
                    $persen = $pagu > 0 ? min(100, round(($realisasi / $pagu) * 100, 1)) : 0;

                    return [
                        'id' => $akun->id,
                        'kode' => $akun->kodeLengkap(),
                        'nama' => $akun->nama,
                        'pagu' => $pagu,
                        'komitmen' => $komitmen,
                        'proses' => $proses,
                        'realisasi' => $realisasi,
                        'sisa' => $sisa,
                        'persen' => $persen,
                    ];
                });

            return view('dashboard_anggaran', [
                'roAktif' => (clone $roAktifQuery)->where('level', 'akun')->count(),
                'revisi' => RevisiAnggaran::count(),
                'voidMenunggu' => RoKro::where('status', 'void_diajukan')->count(),
                'totalPagu' => $totalPagu,
                'totalPaket' => $totalPaket,
                'prosesRealisasi' => $prosesRealisasi,
                'totalRealisasi' => $totalRealisasi,
                'serapanAkun' => $serapanAkun,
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

        $strukturAnggaran = null;
        if ($user->peran === 'staf_ppk') {
            $akunAktif = RoKro::where('status', 'aktif')->where('level', 'akun')->daun()->get(['kode', 'pagu']);
            $mak52 = (float) $akunAktif->filter(fn ($r) => str_starts_with($r->kode, '52'))->sum('pagu');
            $mak53 = (float) $akunAktif->filter(fn ($r) => str_starts_with($r->kode, '53'))->sum('pagu');
            $mak56 = (float) $akunAktif->filter(fn ($r) => str_starts_with($r->kode, '56'))->sum('pagu');
            $mak57 = (float) $akunAktif->filter(fn ($r) => str_starts_with($r->kode, '57'))->sum('pagu');
            $makLain = (float) $akunAktif->filter(fn ($r) => str_starts_with($r->kode, '54') || str_starts_with($r->kode, '55') || str_starts_with($r->kode, '58'))->sum('pagu');
            $strukturAnggaran = [
                'total' => $mak52 + $mak53 + $mak56 + $mak57 + $makLain,
                'mak52' => $mak52,
                'mak53' => $mak53,
                'mak57' => $mak57,
                'mak56' => $mak56,
                'lainnya' => $makLain,
            ];
        }

        return view('dashboard', compact(
            'antrean',
            'proses',
            'nilaiAktif',
            'selesai',
            'nilaiSelesai',
            'totalPaguDipa',
            'tahapSaya',
            'voidMenunggu',
            'strukturAnggaran'
        ));
    }
}
