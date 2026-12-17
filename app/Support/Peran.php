<?php

namespace App\Support;

/**
 * Urutan tahap dan label peran.
 * 1 staf_ppk -> 2 ppk -> 3 bendahara -> 4 ppspm -> selesai
 *
 * Dua lembar verifikasi, masing-masing berpasangan:
 *   set 'ppk'   : Staf PPK mengunggah bukti  -> PPK memberi centang/silang
 *   set 'ppspm' : Bendahara (BPP) mengunggah -> PPSPM memberi centang/silang
 */
class Peran
{
    public const URUTAN = [
        'staf_ppk'  => 1,
        'ppk'       => 2,
        'bendahara' => 3,
        'ppspm'     => 4,
    ];

    public const LABEL = [
        'staf_ppk'  => 'Staf PPK',
        'ppk'       => 'PPK',
        'bendahara' => 'Bendahara',
        'ppspm'     => 'PPSPM',
        'anggaran'  => 'Bagian Anggaran',
        'admin'     => 'Admin',
    ];

    /** Semua peran yang valid pada akun */
    public const SEMUA = ['anggaran', 'staf_ppk', 'ppk', 'bendahara', 'ppspm', 'admin'];

    public const TAHAP_AKHIR = 4;

    /** set checklist => [peran pengunggah bukti, peran penyetuju (centang/silang)] */
    public const PASANGAN = [
        'ppk'   => ['staf_ppk', 'ppk'],
        'ppspm' => ['bendahara', 'ppspm'],
    ];

    public const LABEL_SET = [
        'ppk'   => 'Lembar Verifikasi PPK',
        'ppspm' => 'Lembar Verifikasi PPSPM',
    ];

    /** Nomor tahap milik sebuah peran, atau null (misal admin) */
    public static function tahapDari(?string $peran): ?int
    {
        return self::URUTAN[$peran ?? ''] ?? null;
    }

    public static function peranDari(int $tahap): ?string
    {
        $p = array_search($tahap, self::URUTAN, true);

        return $p === false ? null : $p;
    }

    public static function label(?string $peran): string
    {
        return self::LABEL[$peran ?? ''] ?? (string) $peran;
    }

    public static function labelTahap(int $tahap): string
    {
        return self::label(self::peranDari($tahap));
    }

    /** Hanya Staf PPK dan Bendahara yang boleh mengunggah bukti dokumen */
    public static function bolehUnggah(?string $peran): bool
    {
        return in_array($peran, ['staf_ppk', 'bendahara'], true);
    }

    /** PPK dan PPSPM hanya memberi centang (diterima) atau silang (ditolak) */
    public static function penyetuju(?string $peran): bool
    {
        return in_array($peran, ['ppk', 'ppspm'], true);
    }

    /** Hanya Staf PPK dan Bendahara yang boleh mengelola jenis dan dokumen */
    public static function bolehKelolaMaster(?string $peran): bool
    {
        return in_array($peran, ['staf_ppk', 'bendahara'], true);
    }

    /** Set checklist yang dipegang sebuah peran ('ppk' atau 'ppspm'), atau null */
    public static function setDari(?string $peran): ?string
    {
        foreach (self::PASANGAN as $set => $pasangan) {
            if (in_array($peran, $pasangan, true)) {
                return $set;
            }
        }

        return null;
    }

    /** Bagian Anggaran berada di luar rantai verifikasi (tidak punya tahap) */
    public static function bolehLihatPengajuan(?string $peran): bool
    {
        return $peran !== 'anggaran';
    }

    /** Melihat struktur RKAKL: Bagian Anggaran (kelola), Staf PPK, PPK & PPSPM (referensi read-only) */
    public static function bolehLihatRkakl(?string $peran): bool
    {
        return in_array($peran, ['anggaran', 'staf_ppk', 'ppk', 'ppspm'], true);
    }

    /** Manajemen RKAKL (tambah/ubah/ajukan void): eksklusif Bagian Anggaran sesuai standar SAKTI */
    public static function bolehKelolaRkakl(?string $peran): bool
    {
        return $peran === 'anggaran';
    }

    /** Revisi Anggaran hanya oleh Bagian Anggaran */
    public static function bolehRevisiAnggaran(?string $peran): bool
    {
        return $peran === 'anggaran';
    }

    /** Validasi void RO/KRO hanya oleh PPK */
    public static function validatorVoid(?string $peran): bool
    {
        return $peran === 'ppk';
    }
}
