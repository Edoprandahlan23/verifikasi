<?php

namespace App\Services;

use App\Models\RevisiAnggaran;
use App\Models\RoKro;
use App\Models\User;
use App\Support\Peran;
use DomainException;
use Illuminate\Support\Facades\DB;

/**
 * Struktur anggaran (RO/KRO): tambah/ubah, revisi nominal dengan riwayat,
 * dan void yang harus divalidasi PPK.
 */
class KelolaAnggaran
{
    public function tambah(User $user, string $kode, string $nama, float $pagu): RoKro
    {
        $this->izinRkakl($user);

        $kode = trim($kode);
        if (RoKro::where('kode', $kode)->exists()) {
            throw new DomainException('Kode RO/KRO "'.$kode.'" sudah ada.');
        }

        return RoKro::create([
            'kode' => $kode,
            'nama' => trim($nama),
            'pagu' => max(0, $pagu),
            'status' => 'aktif',
            'dibuat_oleh' => $user->id,
        ]);
    }

    /** Ubah kode/nama. Nominal hanya berubah lewat Revisi Anggaran supaya riwayatnya tercatat. */
    public function ubah(User $user, RoKro $ro, string $kode, string $nama): RoKro
    {
        $this->izinRkakl($user);
        $this->harusAktif($ro);

        $kode = trim($kode);
        if (RoKro::where('kode', $kode)->where('id', '!=', $ro->id)->exists()) {
            throw new DomainException('Kode RO/KRO "'.$kode.'" sudah dipakai RO/KRO lain.');
        }

        $ro->update(['kode' => $kode, 'nama' => trim($nama)]);

        return $ro;
    }

    /**
     * Revisi anggaran: catat nomor revisi + tanggal pengesahan, lalu ubah nominal tiap RO/KRO terpilih.
     *
     * @param array<int, array{ro_kro_id:int, nominal_sesudah:float}> $item
     */
    public function revisi(User $user, int $nomor, string $tanggal, ?string $catatan, array $item): RevisiAnggaran
    {
        if (! Peran::bolehRevisiAnggaran($user->peran)) {
            throw new DomainException('Hanya Bagian Anggaran yang dapat mencatat revisi anggaran.');
        }

        return DB::transaction(function () use ($user, $nomor, $tanggal, $catatan, $item) {
            if (RevisiAnggaran::where('nomor_revisi', $nomor)->exists()) {
                throw new DomainException('Revisi ke-'.$nomor.' sudah tercatat.');
            }

            $ids = array_map(fn ($i) => (int) $i['ro_kro_id'], $item);
            if (count($ids) !== count(array_unique($ids))) {
                throw new DomainException('Satu RO/KRO hanya boleh muncul sekali dalam satu revisi.');
            }

            $ro = RoKro::whereIn('id', $ids)->lockForUpdate()->get()->keyBy('id');

            $perubahan = [];
            foreach ($item as $i) {
                $r = $ro->get((int) $i['ro_kro_id']);
                if (! $r) {
                    throw new DomainException('RO/KRO tidak ditemukan.');
                }
                if (! $r->aktif()) {
                    throw new DomainException('RO/KRO '.$r->kode.' berstatus void atau sedang diajukan void, tidak dapat direvisi.');
                }

                $sesudah = max(0, (float) $i['nominal_sesudah']);
                if (abs($sesudah - (float) $r->pagu) < 0.005) {
                    continue;   // tidak berubah
                }
                $perubahan[] = [$r, (float) $r->pagu, $sesudah];
            }

            if ($perubahan === []) {
                throw new DomainException('Tidak ada nominal yang berubah. Isi nominal sesudah yang berbeda dari nominal sebelum.');
            }

            $revisi = RevisiAnggaran::create([
                'nomor_revisi' => $nomor,
                'tanggal_pengesahan' => $tanggal,
                'catatan' => $catatan !== null && trim($catatan) !== '' ? trim($catatan) : null,
                'dibuat_oleh' => $user->id,
            ]);

            foreach ($perubahan as [$r, $sebelum, $sesudah]) {
                $revisi->item()->create([
                    'ro_kro_id' => $r->id,
                    'nominal_sebelum' => $sebelum,
                    'nominal_sesudah' => $sesudah,
                ]);
                $r->update(['pagu' => $sesudah]);
            }

            return $revisi;
        });
    }

    /** Ajukan void RO/KRO. Berlaku setelah PPK menyetujui. */
    public function ajukanVoid(User $user, RoKro $ro, string $alasan): RoKro
    {
        $this->izinRkakl($user);

        return DB::transaction(function () use ($user, $ro, $alasan) {
            $ro = RoKro::lockForUpdate()->findOrFail($ro->id);
            $this->harusAktif($ro);

            if (trim($alasan) === '') {
                throw new DomainException('Alasan void wajib diisi.');
            }

            $berjalan = $ro->paket
                ? $ro->paket->pengajuan()->where('status', '!=', 'selesai')->count()
                : 0;
            if ($berjalan > 0) {
                throw new DomainException('RO/KRO ini masih punya '.$berjalan.' transaksi yang belum selesai. Selesaikan atau batalkan dulu.');
            }

            $ro->update([
                'status' => 'void_diajukan',
                'alasan_void' => trim($alasan),
                'void_diajukan_oleh' => $user->id,
                'alasan_tolak_void' => null,
                'void_divalidasi_oleh' => null,
                'void_divalidasi_at' => null,
            ]);

            return $ro;
        });
    }

    /** Validasi PPK atas void: 'setuju' -> void, 'tolak' -> kembali aktif (alasan wajib) */
    public function validasiVoid(User $user, RoKro $ro, string $keputusan, ?string $alasan = null): RoKro
    {
        if (! Peran::validatorVoid($user->peran)) {
            throw new DomainException('Hanya PPK yang dapat memvalidasi void RO/KRO.');
        }
        if (! in_array($keputusan, ['setuju', 'tolak'], true)) {
            throw new DomainException('Keputusan tidak dikenal.');
        }

        return DB::transaction(function () use ($user, $ro, $keputusan, $alasan) {
            $ro = RoKro::lockForUpdate()->findOrFail($ro->id);

            if ($ro->status !== 'void_diajukan') {
                throw new DomainException('RO/KRO ini tidak sedang menunggu validasi void.');
            }
            if ($keputusan === 'tolak' && trim((string) $alasan) === '') {
                throw new DomainException('Alasan penolakan void wajib diisi.');
            }

            $ro->update([
                'status' => $keputusan === 'setuju' ? 'void' : 'aktif',
                'alasan_tolak_void' => $keputusan === 'tolak' ? trim((string) $alasan) : null,
                'void_divalidasi_oleh' => $user->id,
                'void_divalidasi_at' => now(),
            ]);

            return $ro;
        });
    }

    private function izinRkakl(User $user): void
    {
        if (! Peran::bolehKelolaRkakl($user->peran)) {
            throw new DomainException('Anda tidak memiliki akses ke Manajemen RKAKL.');
        }
    }

    private function harusAktif(RoKro $ro): void
    {
        if (! $ro->aktif()) {
            throw new DomainException('RO/KRO '.$ro->kode.' berstatus "'.$ro->statusLabel().'" sehingga tidak dapat diubah.');
        }
    }
}
