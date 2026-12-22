<?php

namespace App\Services\Export;

use App\Models\Pengajuan;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Storage;

/**
 * Menyusun data satu dokumen administrasi (BAHP / BAST / BAP) dari Pengajuan
 * beserta data paket, penyedia, dan penanda tangan, sebelum ditulis ke Word.
 */
final class DokumenAdministrasiData
{
    public const JUDUL = [
        'BAHP' => 'BERITA ACARA HASIL PEKERJAAN (BAHP)',
        'BAST' => 'BERITA ACARA SERAH TERIMA (BAST)',
        'BAP' => 'BERITA ACARA PEMBAYARAN / KUITANSI PEMBAYARAN (BAP)',
    ];

    public static function dari(Pengajuan $p, array $input): array
    {
        $p->loadMissing(['jenis', 'pembuat', 'riwayat.pelaku', 'paket.penyedia', 'paket.roKro']);

        $jenis = (string) $input['jenis_dokumen'];
        $tanggal = Carbon::parse($input['tanggal'])->locale('id');
        $nominal = (float) $p->nominal;
        $paket = $p->paket;
        $penyedia = $paket?->penyedia;

        $namaPenyedia = trim((string) ($penyedia?->nama ?: ($paket?->nama_penyedia ?: ($p->pelaksana ?: ''))));
        $tanggalKontrakMentah = $p->tanggal_kontrak ?: $paket?->tanggal_kontrak;
        $tanggalKontrak = $tanggalKontrakMentah
            ? Carbon::parse($tanggalKontrakMentah)->locale('id')->translatedFormat('d F Y')
            : '';
        $nomorKontrak = trim((string) ($p->nomor_kontrak ?: ($paket?->nomor_kontrak ?? '')));
        $nomorSpp = trim((string) ($p->nomor_spp ?: ($paket?->nomor_spp ?? '')));
        $nomorSpm = trim((string) ($p->nomor_spm ?: ($paket?->nomor_spm ?? '')));
        $nomorSp2d = trim((string) ($p->nomor_sp2d ?: ($paket?->nomor_sp2d ?? '')));

        $pihakPertama = $jenis === 'BAP'
            ? self::penandatangan($p, 'bendahara')
            : self::penandatangan($p, 'ppk');
        $pihakPertama['jabatan'] = $jenis === 'BAP'
            ? 'Bendahara Pengeluaran Pembantu'
            : 'Pejabat Pembuat Komitmen';

        $pihakKedua = [
            'nama' => $namaPenyedia,
            'jabatan' => 'Penyedia / Rekanan',
            'gambar' => null,
            'lebar' => 0,
            'tinggi' => 0,
        ];

        return [
            'jenis' => $jenis,
            'draft' => (bool) ($input['draft'] ?? false),
            'judul' => self::JUDUL[$jenis] ?? $jenis,
            'nomor_dokumen' => trim((string) $input['nomor_dokumen']),
            'nomor_sps' => trim((string) $input['nomor_sps']),
            'tanggal' => $tanggal,
            'hari' => $tanggal->translatedFormat('l'),
            'tanggal_teks' => $tanggal->translatedFormat('d F Y'),
            'divisi' => (string) config('verifikasi.divisi', ''),
            'bidang' => (string) config('verifikasi.bidang', ''),
            'nomor' => (string) $p->nomor,
            'uraian' => (string) $p->uraian,
            'mak' => (string) ($p->mak ?? ''),
            'nominal' => $nominal,
            'nominal_teks' => 'Rp '.number_format($nominal, 0, ',', '.'),
            'terbilang' => Terbilang::rupiah($nominal),
            'paket_nama' => (string) ($paket?->nama ?: '-'),
            'paket_kode' => (string) ($paket?->kode_rup ?? ''),
            'penyedia_nama' => $namaPenyedia ?: '-',
            'penyedia_alamat' => trim((string) ($penyedia?->alamat ?? '')),
            'penyedia_npwp' => trim((string) ($penyedia?->npwp ?? '')),
            'penyedia_bank' => trim((string) ($penyedia?->nama_bank ?? '')),
            'penyedia_rekening' => trim((string) ($penyedia?->nomor_rekening ?? '')),
            'penyedia_atas_nama' => trim((string) ($penyedia?->atas_nama_rekening ?? '')),
            'nomor_kontrak' => $nomorKontrak,
            'tanggal_kontrak_teks' => $tanggalKontrak,
            'nomor_spp' => $nomorSpp,
            'nomor_spm' => $nomorSpm,
            'nomor_sp2d' => $nomorSp2d,
            'pihak_pertama' => $pihakPertama,
            'pihak_kedua' => $pihakKedua,
        ];
    }

    /**
     * Nama, jabatan, dan specimen tanda tangan satu peran.
     * Gambar hanya dipakai bila peran itu sudah menyetujui dan akunnya punya specimen.
     */
    private static function penandatangan(Pengajuan $p, string $peran): array
    {
        $riwayat = $p->riwayat->where('peran', $peran)->where('keputusan', 'setuju')->last();
        $nama = $riwayat?->pelaku?->name
            ?: (string) User::where('peran', $peran)->where('aktif', true)->orderBy('id')->value('name');

        $gambar = null;
        $lebar = $tinggi = 0;

        $ttdPath = $riwayat?->pelaku?->ttd_path;
        if ($ttdPath) {
            $path = Storage::disk('local')->path($ttdPath);
            if (is_file($path) && ($info = @getimagesize($path)) !== false && $info[0] > 0 && $info[1] > 0) {
                $gambar = $path;
                $skala = min(180 / $info[0], 70 / $info[1]);
                $lebar = max(1, (int) round($info[0] * $skala));
                $tinggi = max(1, (int) round($info[1] * $skala));
            }
        }

        return [
            'nama' => (string) $nama,
            'gambar' => $gambar,
            'lebar' => $lebar,
            'tinggi' => $tinggi,
        ];
    }
}
