<?php

namespace App\Services\Export;

use App\Models\Pengajuan;
use App\Models\User;
use App\Support\Peran;
use Illuminate\Support\Facades\Storage;

/**
 * Mengubah satu Pengajuan menjadi array biasa untuk LembarXlsx dan LembarDocx.
 * (Pemisahan ini membuat kedua penulis berkas tidak bergantung pada Eloquent.)
 */
final class LembarData
{
    private const TANDA_SETUJU = '√';
    private const TANDA_TOLAK = 'X';

    public static function dari(Pengajuan $p): array
    {
        $p->loadMissing(['jenis', 'pembuat', 'riwayat.pelaku', 'checklist.template.dokumen']);

        $nominal = (float) $p->nominal;

        $data = [
            'nomor' => $p->nomor,
            'jenis' => $p->jenis->nama ?? '',
            'divisi' => (string) config('verifikasi.divisi', ''),
            'bidang' => (string) config('verifikasi.bidang', ''),
            'kegiatan' => (string) $p->uraian,
            'mak' => (string) ($p->mak ?? ''),
            'nominal' => $nominal,
            'nominal_teks' => 'Rp'.number_format($nominal, 0, ',', '.').',-',
            'terbilang' => Terbilang::rupiah($nominal),
            'pelaksana' => (string) ($p->pelaksana ?? ''),
            'nama_bpp' => self::nama($p, 'bendahara'),
            'lembar' => [],
        ];

        $perSet = $p->checklist->groupBy(fn ($b) => $b->template->set_checklist);

        foreach (Peran::PASANGAN as $set => [$pengunggah, $penyetuju]) {
            $rows = $perSet->get($set);
            if (! $rows || $rows->isEmpty()) {
                continue;
            }

            $baris = [];
            $no = 0;
            $dokumen = $rows->groupBy('template_id')
                ->sortBy(fn ($g) => $g->first()->template->urutan)
                ->values();

            foreach ($dokumen as $grup) {
                $oleh = $grup->keyBy('peran');
                $no++;

                $tanda = [];
                foreach ([$pengunggah, $penyetuju] as $peran) {
                    $tanda[$peran] = self::tanda($oleh->get($peran)?->hasil);
                }

                $baris[] = [
                    'no' => $no,
                    'dokumen' => (string) ($grup->first()->template->dokumen->nama ?? ''),
                    'tanda' => $tanda,
                    'ket' => self::keterangan($oleh->get($pengunggah)?->catatan, $oleh->get($penyetuju)?->catatan, $pengunggah, $penyetuju),
                ];
            }

            $data['lembar'][$set] = [
                'judul' => strtoupper(Peran::LABEL_SET[$set]),
                'grup' => $set === 'ppk' ? 'Cek List' : null,
                'kolom' => $set === 'ppk'
                    ? [
                        ['key' => 'staf_ppk', 'label' => 'Staff PPK'],
                        ['key' => 'ppk', 'label' => 'PPK'],
                    ]
                    : [
                        ['key' => 'bendahara', 'label' => 'BPP'],
                        ['key' => null, 'label' => 'Verifikator'],   // bukan peran di aplikasi: dibiarkan kosong
                        ['key' => null, 'label' => 'BPG'],           // idem
                        ['key' => 'ppspm', 'label' => 'PPSPM'],
                    ],
                'baris' => $baris,
                'catatan' => self::catatan($p, [$pengunggah, $penyetuju]),
                'ttd' => $set === 'ppk'
                    ? [
                        ['jabatan' => 'Staff Pendukung PPK,', 'peran' => 'staf_ppk'] + self::penanda($p, 'staf_ppk'),
                        ['jabatan' => 'Pejabat Pembuat Komitmen,', 'peran' => 'ppk'] + self::penanda($p, 'ppk'),
                    ]
                    : [
                        ['jabatan' => 'Bendahara Pengeluaran Pembantu,', 'peran' => 'bendahara'] + self::penanda($p, 'bendahara'),
                        ['jabatan' => 'Pejabat Penandatangan SPM,', 'peran' => 'ppspm'] + self::penanda($p, 'ppspm'),
                    ],
            ];
        }

        return $data;
    }

    /** ada = √ (diterima), tidak_ada = X (ditolak), na = -, belum = kosong */
    private static function tanda(?string $hasil): string
    {
        return match ($hasil) {
            'ada' => self::TANDA_SETUJU,
            'tidak_ada' => self::TANDA_TOLAK,
            'na' => '-',
            default => '',
        };
    }

    private static function keterangan(?string $unggah, ?string $setuju, string $peranU, string $peranS): string
    {
        $unggah = trim((string) $unggah);
        $setuju = trim((string) $setuju);

        if ($unggah !== '' && $setuju !== '') {
            return Peran::label($peranU).': '.$unggah.'; '.Peran::label($peranS).': '.$setuju;
        }

        return $unggah !== '' ? $unggah : $setuju;
    }

    /** Alasan pada riwayat keputusan kedua peran dalam lembar ini */
    private static function catatan(Pengajuan $p, array $peranLembar): string
    {
        $baris = [];
        foreach ($p->riwayat as $r) {
            if (! in_array($r->peran, $peranLembar, true) || trim((string) $r->alasan) === '') {
                continue;
            }

            $kata = $r->keputusan === 'tolak' ? 'mengembalikan' : 'menyetujui';
            $baris[] = '- '.$r->created_at?->format('d/m/Y').' '.Peran::label($r->peran).' '.$kata.': '.trim($r->alasan);
        }

        return implode("\n", $baris);
    }

    /**
     * Nama dan specimen tanda tangan satu peran.
     * Gambar hanya dicetak kalau peran itu sudah menyetujui (ada riwayat 'setuju') dan akunnya punya specimen.
     * @return array{nama:string, gambar:?string, lebar:int, tinggi:int}
     */
    private static function penanda(Pengajuan $p, string $peran): array
    {
        $r = $p->riwayat->where('peran', $peran)->where('keputusan', 'setuju')->last();
        $gambar = null;
        $lebar = $tinggi = 0;

        if ($r && $r->pelaku && $r->pelaku->ttd_path) {
            $path = Storage::disk('local')->path($r->pelaku->ttd_path);
            if (is_file($path) && ($info = @getimagesize($path)) !== false && $info[0] > 0 && $info[1] > 0) {
                $gambar = $path;
                // muat dalam kotak 180 x 70 piksel, tanpa memperbesar gambar kecil berlebihan
                $skala = min(180 / $info[0], 70 / $info[1]);
                $lebar = max(1, (int) round($info[0] * $skala));
                $tinggi = max(1, (int) round($info[1] * $skala));
            }
        }

        return ['nama' => self::nama($p, $peran), 'gambar' => $gambar, 'lebar' => $lebar, 'tinggi' => $tinggi];
    }

    /** Nama pejabat: yang terakhir menyetujui pada pengajuan ini, kalau belum ada ambil akun aktif pertama */
    private static function nama(Pengajuan $p, string $peran): string
    {
        $r = $p->riwayat->where('peran', $peran)->where('keputusan', 'setuju')->last();
        if ($r && $r->pelaku) {
            return (string) $r->pelaku->name;
        }

        if ($peran === 'staf_ppk' && $p->pembuat) {
            return (string) $p->pembuat->name;
        }

        return (string) User::where('peran', $peran)->where('aktif', true)->orderBy('id')->value('name');
    }
}
