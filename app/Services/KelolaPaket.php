<?php

namespace App\Services;

use App\Models\PaketPengadaan;
use App\Models\Penyedia;
use App\Models\RoKro;
use App\Models\User;
use DomainException;

/**
 * Pencatatan paket pengadaan (RUP SPSE) oleh Staf PPK.
 * Satu RO/KRO dipakai paling banyak oleh satu paket.
 */
class KelolaPaket
{
    /** @param array{ro_kro_id:int, kode_rup:string, nama:string, metode_pemilihan:string, jenis_pengadaan:string, waktu_pelaksanaan:string} $d */
    public function simpan(User $user, array $d, ?PaketPengadaan $paket = null): PaketPengadaan
    {
        if ($user->peran !== 'staf_ppk') {
            throw new DomainException('Hanya Staf PPK yang dapat mencatat paket pengadaan.');
        }

        $ro = RoKro::findOrFail((int) $d['ro_kro_id']);

        // RO/KRO baru harus aktif. Paket lama boleh tetap di RO/KRO yang sudah void (untuk pembaruan).
        $pindah = ! $paket || (int) $paket->ro_kro_id !== (int) $ro->id;
        if ($pindah && ! $ro->aktif()) {
            throw new DomainException('RO/KRO '.$ro->kode.' berstatus "'.$ro->statusLabel().'" dan tidak dapat dipilih.');
        }

        $dipakai = PaketPengadaan::where('ro_kro_id', $ro->id)
            ->when($paket, fn ($q) => $q->where('id', '!=', $paket->id))
            ->exists();
        if ($dipakai) {
            throw new DomainException('RO/KRO '.$ro->kode.' sudah memiliki paket pengadaan.');
        }

        $nilaiHps = isset($d['nilai_hps']) && $d['nilai_hps'] !== '' ? (float) $d['nilai_hps'] : null;
        $nilaiKontrak = isset($d['nilai_kontrak']) && $d['nilai_kontrak'] !== '' ? (float) $d['nilai_kontrak'] : null;

        if ($nilaiHps !== null && $nilaiHps > (float) $ro->pagu) {
            throw new DomainException('Nilai HPS tidak boleh melebihi Pagu RO/KRO (Rp '.number_format((float) $ro->pagu, 0, ',', '.').').');
        }
        if ($nilaiKontrak !== null && $nilaiHps !== null && $nilaiKontrak > $nilaiHps) {
            throw new DomainException('Nilai Kontrak tidak boleh melebihi Nilai HPS (Rp '.number_format($nilaiHps, 0, ',', '.').').');
        }

        $penyedia = ! empty($d['penyedia_id']) ? Penyedia::find((int) $d['penyedia_id']) : null;
        $namaPenyedia = $penyedia ? $penyedia->nama : (isset($d['nama_penyedia']) ? trim($d['nama_penyedia']) ?: null : null);

        $isi = [
            'ro_kro_id' => $ro->id,
            'kode_rup' => trim($d['kode_rup']),
            'nama' => trim($d['nama']),
            'metode_pemilihan' => trim($d['metode_pemilihan']),
            'jenis_pengadaan' => trim($d['jenis_pengadaan']),
            'jenis_kontrak' => isset($d['jenis_kontrak']) ? trim($d['jenis_kontrak']) ?: null : null,
            'nilai_hps' => $nilaiHps,
            'nilai_kontrak' => $nilaiKontrak,
            'waktu_pelaksanaan' => trim($d['waktu_pelaksanaan']),
            'jalur_pembayaran' => $d['jalur_pembayaran'] ?? 'LS',
            'penyedia_id' => $penyedia?->id,
            'nama_penyedia' => $namaPenyedia,
            'nomor_kontrak' => isset($d['nomor_kontrak']) ? trim($d['nomor_kontrak']) ?: null : null,
            'tanggal_kontrak' => $d['tanggal_kontrak'] ?? null,
            'nomor_bast' => isset($d['nomor_bast']) ? trim($d['nomor_bast']) ?: null : null,
            'tanggal_bast' => $d['tanggal_bast'] ?? null,
            'nomor_spp' => isset($d['nomor_spp']) ? trim($d['nomor_spp']) ?: null : null,
            'tanggal_spp' => $d['tanggal_spp'] ?? null,
            'nomor_spm' => isset($d['nomor_spm']) ? trim($d['nomor_spm']) ?: null : null,
            'tanggal_spm' => $d['tanggal_spm'] ?? null,
            'nomor_sp2d' => isset($d['nomor_sp2d']) ? trim($d['nomor_sp2d']) ?: null : null,
            'tanggal_sp2d' => $d['tanggal_sp2d'] ?? null,
        ];

        if ($paket) {
            $paket->update($isi);

            return $paket;
        }

        return PaketPengadaan::create($isi + ['dibuat_oleh' => $user->id]);
    }

    public function hapus(User $user, PaketPengadaan $paket): void
    {
        if ($user->peran !== 'staf_ppk') {
            throw new DomainException('Hanya Staf PPK yang dapat menghapus paket pengadaan.');
        }

        $n = $paket->pengajuan()->count();
        if ($n > 0) {
            throw new DomainException('Paket ini sudah dipakai '.$n.' transaksi realisasi sehingga tidak dapat dihapus.');
        }

        $paket->delete();
    }
}
