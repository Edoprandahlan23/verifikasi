<?php

namespace App\Services;

use App\Models\PaketPengadaan;
use App\Models\Penyedia;
use App\Models\RoKro;
use App\Models\User;
use DomainException;

/**
 * Pencatatan paket pengadaan (RUP SiRUP / SPSE) oleh Staf PPK.
 * Standar kementerian: satu Akun/MAK belanja pengadaan (52xxxx/53xxxx) dapat dipecah
 * menjadi satu atau beberapa paket pengadaan selama total pagu_paket <= pagu Akun.
 */
class KelolaPaket
{
    /** @param array<string, mixed> $d */
    public function simpan(User $user, array $d, ?PaketPengadaan $paket = null): PaketPengadaan
    {
        if ($user->peran !== 'staf_ppk') {
            throw new DomainException('Hanya Staf PPK yang dapat mencatat paket pengadaan.');
        }

        $ro = RoKro::with('pakets')->findOrFail((int) $d['ro_kro_id']);

        // Akun baru harus aktif. Paket lama boleh tetap di Akun yang sudah void (untuk pembaruan).
        $pindah = ! $paket || (int) $paket->ro_kro_id !== (int) $ro->id;
        if ($pindah && ! $ro->aktif()) {
            throw new DomainException('Akun '.$ro->kodeLengkap().' berstatus "'.$ro->statusLabel().'" dan tidak dapat dipilih.');
        }

        if ($pindah && ! $ro->adalahAkunPengadaan()) {
            throw new DomainException(
                'Paket pengadaan hanya dapat dikaitkan ke level Akun / MAK Belanja Barang (52xxxx) atau Belanja Modal (53xxxx), bukan level '.$ro->levelLabel().' ('.$ro->kode.').'
            );
        }

        if ($pindah && $ro->children()->exists()) {
            throw new DomainException('Pos '.$ro->kodeLengkap().' adalah pos induk, pilih level Akun / MAK di bawahnya.');
        }

        $sisaAkun = $ro->sisaPaguPaket($paket?->id);
        $paguPaketInput = isset($d['pagu_paket']) && $d['pagu_paket'] !== '' && $d['pagu_paket'] !== null
            ? (float) $d['pagu_paket']
            : null;

        $paguPaket = $paguPaketInput !== null ? $paguPaketInput : $sisaAkun;

        if ($paguPaket <= 0) {
            throw new DomainException('Sisa pagu Akun '.$ro->kodeLengkap().' sudah habis dialokasikan ke paket lain (Rp 0).');
        }

        if ($paguPaket > $sisaAkun + 0.005) {
            throw new DomainException(
                'Pagu paket (Rp '.number_format($paguPaket, 0, ',', '.').') melebihi sisa pagu Akun '.$ro->kodeLengkap()
                .' yang tersedia (Rp '.number_format($sisaAkun, 0, ',', '.').' dari total pagu Rp '.number_format((float) $ro->pagu, 0, ',', '.').').'
            );
        }

        if ($paket) {
            $terpakaiRealisasi = (float) $paket->pengajuan()->sum('nominal');
            if ($paguPaket < $terpakaiRealisasi - 0.005) {
                throw new DomainException(
                    'Pagu paket tidak boleh lebih kecil dari realisasi yang sudah tercatat (Rp '.number_format($terpakaiRealisasi, 0, ',', '.').').'
                );
            }
        }

        $nilaiHps = isset($d['nilai_hps']) && $d['nilai_hps'] !== '' ? (float) $d['nilai_hps'] : null;
        $nilaiKontrak = isset($d['nilai_kontrak']) && $d['nilai_kontrak'] !== '' ? (float) $d['nilai_kontrak'] : null;

        if ($nilaiHps !== null && $nilaiHps > $paguPaket + 0.005) {
            throw new DomainException('Nilai HPS tidak boleh melebihi Pagu Paket (Rp '.number_format($paguPaket, 0, ',', '.').').');
        }
        if ($nilaiKontrak !== null && $nilaiHps !== null && $nilaiKontrak > $nilaiHps + 0.005) {
            throw new DomainException('Nilai Kontrak tidak boleh melebihi Nilai HPS (Rp '.number_format($nilaiHps, 0, ',', '.').').');
        }
        if ($nilaiKontrak !== null && $nilaiKontrak > $paguPaket + 0.005) {
            throw new DomainException('Nilai Kontrak tidak boleh melebihi Pagu Paket (Rp '.number_format($paguPaket, 0, ',', '.').').');
        }

        $penyedia = ! empty($d['penyedia_id']) ? Penyedia::find((int) $d['penyedia_id']) : null;
        $namaPenyedia = $penyedia ? $penyedia->nama : (isset($d['nama_penyedia']) ? trim($d['nama_penyedia']) ?: null : null);

        $isi = [
            'ro_kro_id' => $ro->id,
            'pagu_paket' => $paguPaket,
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
