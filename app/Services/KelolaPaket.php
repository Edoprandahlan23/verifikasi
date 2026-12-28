<?php

namespace App\Services;

use App\Models\PaketPengadaan;
use App\Models\PaketPengadaanLog;
use App\Models\Penyedia;
use App\Models\RoKro;
use App\Models\RoKroDetil;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;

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

        $detilIds = array_values(array_unique(array_filter(array_map('intval', $d['detil_ids'] ?? []))));
        $detilList = $detilIds !== []
            ? RoKroDetil::with('roKro')->whereIn('id', $detilIds)->where('tipe', 'item')->get()
            : collect();

        $roIdInput = ! empty($d['ro_kro_id']) ? (int) $d['ro_kro_id'] : (int) ($detilList->first()?->ro_kro_id ?? 0);
        if ($roIdInput <= 0) {
            throw new DomainException('Pilih minimal satu komponen Anggaran (Detail Akun Belanja) atau Akun / MAK.');
        }

        $ro = RoKro::with('pakets')->findOrFail($roIdInput);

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
        $totalDetilDipilih = (float) $detilList->sum('jumlah');
        $paguPaketInput = isset($d['pagu_paket']) && $d['pagu_paket'] !== '' && $d['pagu_paket'] !== null
            ? (float) $d['pagu_paket']
            : null;

        $paguPaket = $detilList->isNotEmpty()
            ? $totalDetilDipilih
            : ($paguPaketInput !== null ? $paguPaketInput : $sisaAkun);

        if ($paguPaket <= 0) {
            throw new DomainException('Pagu paket harus lebih besar dari Rp 0.');
        }

        if ($detilList->isEmpty() && $paguPaket > $sisaAkun + 0.005) {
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

        $dikecualikan = (bool) ($d['dikecualikan'] ?? false);
        $metode = $dikecualikan
            ? 'Dikecualikan'
            : (trim((string) ($d['metode_pemilihan'] ?? '')) ?: 'Pengadaan Langsung');

        $isi = [
            'ro_kro_id' => $ro->id,
            'pagu_paket' => $paguPaket,
            'kode_rup' => trim($d['kode_rup']),
            'nama' => trim($d['nama']),
            'metode_pemilihan' => $metode,
            'jenis_pengadaan' => trim($d['jenis_pengadaan']),
            'dikecualikan' => $dikecualikan,
            'jenis_kontrak' => isset($d['jenis_kontrak']) ? trim($d['jenis_kontrak']) ?: null : null,
            'nilai_hps' => $nilaiHps,
            'nilai_kontrak' => $nilaiKontrak,
            'waktu_pelaksanaan' => trim($d['waktu_pelaksanaan']),
            'bulan_mulai' => isset($d['bulan_mulai']) ? trim((string) $d['bulan_mulai']) ?: null : null,
            'bulan_selesai' => isset($d['bulan_selesai']) ? trim((string) $d['bulan_selesai']) ?: null : null,
            'jalur_pembayaran' => $d['jalur_pembayaran'] ?? 'LS',
            'penyedia_id' => $penyedia?->id,
            'nama_penyedia' => $namaPenyedia,
        ];

        return DB::transaction(function () use ($paket, $isi, $detilList, $user) {
            if ($paket) {
                $sebelum = $paket->only(['kode_rup', 'nama', 'pagu_paket', 'jenis_pengadaan', 'metode_pemilihan', 'waktu_pelaksanaan', 'dikecualikan']);
                $paket->update($isi);
                $paket->detils()->sync(
                    $detilList->mapWithKeys(fn (RoKroDetil $dt) => [$dt->id => ['pagu_alokasi' => (float) $dt->jumlah]])->all()
                );
                PaketPengadaanLog::create([
                    'paket_id' => $paket->id,
                    'user_id' => $user->id,
                    'aksi' => 'ubah',
                    'ringkasan' => 'Perubahan paket: '.$paket->nama.' (Rp '.number_format((float) $paket->pagu_paket, 0, ',', '.').')',
                    'payload_sebelum' => $sebelum,
                    'payload_sesudah' => $paket->only(['kode_rup', 'nama', 'pagu_paket', 'jenis_pengadaan', 'metode_pemilihan', 'waktu_pelaksanaan', 'dikecualikan']),
                ]);

                return $paket;
            }

            $baru = PaketPengadaan::create($isi + ['dibuat_oleh' => $user->id]);
            if ($detilList->isNotEmpty()) {
                $baru->detils()->sync(
                    $detilList->mapWithKeys(fn (RoKroDetil $dt) => [$dt->id => ['pagu_alokasi' => (float) $dt->jumlah]])->all()
                );
            }
            PaketPengadaanLog::create([
                'paket_id' => $baru->id,
                'user_id' => $user->id,
                'aksi' => 'buat',
                'ringkasan' => 'Penyusunan awal paket: '.$baru->nama.' (Rp '.number_format((float) $baru->pagu_paket, 0, ',', '.').')',
                'payload_sesudah' => $baru->only(['kode_rup', 'nama', 'pagu_paket', 'jenis_pengadaan', 'metode_pemilihan', 'waktu_pelaksanaan', 'dikecualikan']),
            ]);

            return $baru;
        });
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
