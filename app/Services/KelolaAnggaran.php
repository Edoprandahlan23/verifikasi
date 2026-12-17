<?php

namespace App\Services;

use App\Models\RevisiAnggaran;
use App\Models\RoKro;
use App\Models\User;
use App\Support\Peran;
use DomainException;
use Illuminate\Support\Facades\DB;

/**
 * Struktur anggaran RKAKL (Program -> Kegiatan -> KRO -> RO -> Komponen -> Subkomponen -> Akun/MAK):
 * tambah/ubah hierarki, revisi nominal akun dengan riwayat, dan void yang harus divalidasi PPK.
 */
class KelolaAnggaran
{
    public function tambah(
        User $user,
        string $kode,
        string $nama,
        float $pagu = 0,
        ?int $parentId = null,
        ?string $level = null,
    ): RoKro {
        $this->izinRkakl($user);

        $kode = trim($kode);
        $level = $level && isset(RoKro::LEVEL_LABEL[$level]) ? $level : RoKro::deteksiLevel($kode);

        $this->validasiInduk($parentId, $level);
        $this->pastikanKodeUnikDiInduk($kode, $parentId);

        return RoKro::create([
            'parent_id' => $parentId,
            'level' => $level,
            'kode' => $kode,
            'nama' => trim($nama),
            'pagu' => $level === 'akun' ? max(0, $pagu) : max(0, $pagu),
            'status' => 'aktif',
            'dibuat_oleh' => $user->id,
        ]);
    }

    /** Ubah kode/nama/induk/level. Nominal hanya berubah lewat Revisi Anggaran supaya riwayatnya tercatat. */
    public function ubah(
        User $user,
        RoKro $ro,
        string $kode,
        string $nama,
        ?int $parentId = null,
        ?string $level = null,
    ): RoKro {
        $this->izinRkakl($user);
        $this->harusAktif($ro);

        $kode = trim($kode);
        $level = $level && isset(RoKro::LEVEL_LABEL[$level]) ? $level : ($ro->level ?? RoKro::deteksiLevel($kode));

        if ($level === 'akun' && $ro->children()->exists()) {
            throw new DomainException('Pos ini masih memiliki sub-pos di bawahnya sehingga tidak bisa diubah menjadi level Akun / MAK.');
        }

        $this->validasiInduk($parentId, $level, $ro);
        $this->pastikanKodeUnikDiInduk($kode, $parentId, $ro->id);

        $ro->update([
            'parent_id' => $parentId,
            'level' => $level,
            'kode' => $kode,
            'nama' => trim($nama),
        ]);

        return $ro;
    }

    /**
     * Revisi anggaran: catat nomor revisi + tanggal pengesahan, lalu ubah nominal tiap Akun/daun terpilih.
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
                throw new DomainException('Satu pos anggaran hanya boleh muncul sekali dalam satu revisi.');
            }

            $ro = RoKro::with(['pakets.pengajuan'])->whereIn('id', $ids)->lockForUpdate()->get()->keyBy('id');

            $perubahan = [];
            foreach ($item as $i) {
                $r = $ro->get((int) $i['ro_kro_id']);
                if (! $r) {
                    throw new DomainException('Pos anggaran tidak ditemukan.');
                }
                if (! $r->aktif()) {
                    throw new DomainException('Pos '.$r->kodeLengkap().' berstatus void atau sedang diajukan void, tidak dapat direvisi.');
                }
                if (! $r->adalahAkun() || $r->children()->exists()) {
                    throw new DomainException('Revisi anggaran hanya dapat dilakukan pada level Akun / MAK, bukan level '.$r->levelLabel().' ('.$r->kodeLengkap().').');
                }

                $sesudah = max(0, (float) $i['nominal_sesudah']);
                if (abs($sesudah - (float) $r->pagu) < 0.005) {
                    continue;   // tidak berubah
                }

                $totalRealisasi = (float) $r->pakets->sum(fn ($p) => (float) $p->pengajuan->sum('nominal'));
                if ($sesudah < $totalRealisasi - 0.005) {
                    throw new DomainException(
                        'Nominal revisi Akun '.$r->kodeLengkap().' (Rp '.number_format($sesudah, 0, ',', '.')
                        .') tidak boleh lebih kecil dari total realisasi yang sudah tercatat (Rp '.number_format($totalRealisasi, 0, ',', '.').').'
                    );
                }

                $totalPaket = $r->totalDialokasikanPaket();
                if ($totalPaket > 0 && $sesudah < $totalPaket - 0.005) {
                    throw new DomainException(
                        'Nominal revisi Akun '.$r->kodeLengkap().' (Rp '.number_format($sesudah, 0, ',', '.')
                        .') lebih kecil dari total pagu paket pengadaan yang sudah dialokasikan (Rp '.number_format($totalPaket, 0, ',', '.')
                        .'). Sesuaikan pagu paket terlebih dahulu.'
                    );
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

    /** Ajukan void pos anggaran. Berlaku setelah PPK menyetujui. */
    public function ajukanVoid(User $user, RoKro $ro, string $alasan): RoKro
    {
        $this->izinRkakl($user);

        return DB::transaction(function () use ($user, $ro, $alasan) {
            $ro = RoKro::with('pakets')->lockForUpdate()->findOrFail($ro->id);
            $this->harusAktif($ro);

            if (trim($alasan) === '') {
                throw new DomainException('Alasan void wajib diisi.');
            }

            if ($ro->children()->where('status', '!=', 'void')->exists()) {
                throw new DomainException('Pos induk ini masih memiliki sub-pos aktif di bawahnya. Ajukan void sub-pos terlebih dahulu.');
            }

            $berjalan = 0;
            foreach ($ro->pakets as $paket) {
                $berjalan += $paket->pengajuan()->where('status', '!=', 'selesai')->count();
            }
            if ($berjalan > 0) {
                throw new DomainException('Pos anggaran ini masih punya '.$berjalan.' transaksi yang belum selesai. Selesaikan atau batalkan dulu.');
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
            throw new DomainException('Hanya PPK yang dapat memvalidasi void.');
        }
        if (! in_array($keputusan, ['setuju', 'tolak'], true)) {
            throw new DomainException('Keputusan tidak dikenal.');
        }

        return DB::transaction(function () use ($user, $ro, $keputusan, $alasan) {
            $ro = RoKro::lockForUpdate()->findOrFail($ro->id);

            if ($ro->status !== 'void_diajukan') {
                throw new DomainException('Pos anggaran ini tidak sedang menunggu validasi void.');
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

    private function validasiInduk(?int $parentId, string $level, ?RoKro $self = null): void
    {
        if ($parentId === null) {
            return;
        }

        if ($self && $parentId === $self->id) {
            throw new DomainException('Pos anggaran tidak dapat menjadi induk bagi dirinya sendiri.');
        }

        $induk = RoKro::find($parentId);
        if (! $induk) {
            throw new DomainException('Induk pos anggaran tidak ditemukan.');
        }
        if (! $induk->aktif()) {
            throw new DomainException('Induk '.$induk->kodeLengkap().' tidak aktif.');
        }
        if ($induk->adalahAkun()) {
            throw new DomainException('Akun / MAK ('.$induk->kode.') adalah level terbawah dan tidak dapat memiliki sub-pos.');
        }

        $urutanInduk = RoKro::LEVEL_URUTAN[$induk->level ?? 'program'] ?? 1;
        $urutanAnak = RoKro::LEVEL_URUTAN[$level] ?? 7;
        if ($urutanAnak <= $urutanInduk) {
            throw new DomainException(
                'Level '.(RoKro::LEVEL_LABEL[$level] ?? $level).' harus berada di bawah level induknya ('.$induk->levelLabel().').'
            );
        }

        // Cegah siklus hierarki saat update
        if ($self) {
            $cur = $induk;
            $guard = 0;
            while ($cur && $guard < 12) {
                if ($cur->id === $self->id) {
                    throw new DomainException('Induk tidak boleh berasal dari sub-pos milik sendiri.');
                }
                $cur = $cur->parent;
                $guard++;
            }
        }
    }

    private function pastikanKodeUnikDiInduk(string $kode, ?int $parentId, ?int $kecualiId = null): void
    {
        $ada = RoKro::where('kode', $kode)
            ->when($parentId === null, fn ($q) => $q->whereNull('parent_id'), fn ($q) => $q->where('parent_id', $parentId))
            ->when($kecualiId !== null, fn ($q) => $q->where('id', '!=', $kecualiId))
            ->exists();

        if ($ada) {
            throw new DomainException('Kode "'.$kode.'" sudah ada di bawah induk yang sama.');
        }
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
            throw new DomainException('Pos '.$ro->kodeLengkap().' berstatus "'.$ro->statusLabel().'" sehingga tidak dapat diubah.');
        }
    }
}
