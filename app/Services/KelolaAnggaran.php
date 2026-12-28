<?php

namespace App\Services;

use App\Models\RevisiAnggaran;
use App\Models\RoKro;
use App\Models\RoKroDetil;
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
        ?float $paguTarget = null,
        ?int $tahunAnggaran = null,
        ?int $ppkId = null,
        ?string $sumberDana = null,
    ): RoKro {
        $this->izinRkakl($user);

        $kode = trim($kode);
        $level = $level && isset(RoKro::LEVEL_LABEL[$level]) ? $level : RoKro::deteksiLevel($kode);

        $this->validasiInduk($parentId, $level);
        $this->pastikanKodeUnikDiInduk($kode, $parentId);

        $nilaiAkun = $level === 'akun' ? max(0, $pagu) : 0;
        $nilaiTarget = ($level !== 'akun' && $paguTarget !== null && $paguTarget > 0) ? $paguTarget : null;
        $nilaiCek = $level === 'akun' ? $nilaiAkun : (float) ($nilaiTarget ?? 0);
        if ($nilaiCek > 0) {
            $this->validasiBatasPaguInduk($parentId, $nilaiCek, $level);
        }

        return RoKro::create([
            'parent_id' => $parentId,
            'level' => $level,
            'kode' => $kode,
            'nama' => trim($nama),
            'tahun_anggaran' => $tahunAnggaran,
            'pagu' => $nilaiAkun,
            'pagu_target' => $nilaiTarget,
            'sumber_dana' => $sumberDana !== null && trim($sumberDana) !== '' ? strtoupper(trim($sumberDana)) : null,
            'status' => 'aktif',
            'dibuat_oleh' => $user->id,
            'ppk_id' => $ppkId,
        ]);
    }

    /** Ubah kode/nama/induk/level/target pagu. Nominal akun hanya berubah lewat Revisi Anggaran atau Detail Akun Belanja. */
    public function ubah(
        User $user,
        RoKro $ro,
        string $kode,
        string $nama,
        ?int $parentId = null,
        ?string $level = null,
        ?float $paguTarget = null,
        ?int $tahunAnggaran = null,
        ?int $ppkId = null,
        ?string $sumberDana = null,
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

        $dataUpdate = [
            'parent_id' => $parentId,
            'level' => $level,
            'kode' => $kode,
            'nama' => trim($nama),
        ];

        if (func_num_args() >= 7 && $level !== 'akun') {
            $nilaiTarget = ($paguTarget !== null && $paguTarget > 0) ? $paguTarget : null;
            if ($nilaiTarget !== null) {
                $this->validasiBatasPaguInduk($parentId, $nilaiTarget, $level, $ro->id);
            }
            $dataUpdate['pagu_target'] = $nilaiTarget;
        }
        if (func_num_args() >= 8) {
            $dataUpdate['tahun_anggaran'] = $tahunAnggaran;
        }
        if (func_num_args() >= 9) {
            $dataUpdate['ppk_id'] = $ppkId;
        }
        if (func_num_args() >= 10) {
            $dataUpdate['sumber_dana'] = $sumberDana !== null && trim($sumberDana) !== '' ? strtoupper(trim($sumberDana)) : null;
        }

        $ro->update($dataUpdate);

        return $ro;
    }

    /** Hapus pos anggaran jika tidak punya anak aktif dan tidak terikat paket pengadaan. */
    public function hapusPos(User $user, RoKro $ro): void
    {
        $this->izinRkakl($user);
        $this->harusAktif($ro);

        if ($ro->children()->where('status', '!=', 'void')->exists()) {
            throw new DomainException('Pos ini masih memiliki sub-pos di bawahnya. Hapus sub-pos terlebih dahulu.');
        }
        if ($ro->pakets()->exists()) {
            throw new DomainException('Pos ini sudah digunakan pada paket pengadaan dan tidak dapat dihapus.');
        }

        $ro->delete();
    }

    /**
     * Tambah atau perbarui baris rincian Akun Belanja (grup/subgrup/item),
     * lalu rollup otomatis ke pagu Akun / MAK induknya.
     *
     * @param array<string, mixed> $data
     */
    public function simpanDetil(User $user, RoKro $akun, array $data, ?RoKroDetil $detil = null): RoKroDetil
    {
        $this->izinRkakl($user);
        $this->harusAktif($akun);

        if (! $akun->adalahAkun()) {
            throw new DomainException('Detail rincian hanya dapat ditambahkan pada level Akun / MAK.');
        }

        return DB::transaction(function () use ($akun, $data, $detil) {
            $tipe = in_array($data['tipe'] ?? 'item', ['grup', 'subgrup', 'item'], true)
                ? (string) $data['tipe']
                : 'item';
            $uraian = trim((string) ($data['uraian'] ?? ''));
            if ($uraian === '') {
                throw new DomainException('Uraian detail akun belanja wajib diisi.');
            }

            $volume = $tipe === 'item' ? max(0, (float) ($data['volume'] ?? 0)) : null;
            $hargaSatuan = $tipe === 'item' ? max(0, (float) ($data['harga_satuan'] ?? 0)) : null;
            $satuan = $tipe === 'item' ? (trim((string) ($data['satuan'] ?? '')) ?: null) : null;
            $jumlah = $tipe === 'item'
                ? round((float) $volume * (float) $hargaSatuan, 2)
                : 0.0;
            $keterangan = trim((string) ($data['keterangan'] ?? '')) ?: null;

            $urutan = isset($data['urutan']) && is_numeric($data['urutan'])
                ? (int) $data['urutan']
                : ($detil ? (int) $detil->urutan : ((int) $akun->detils()->max('urutan') + 1));

            $payload = [
                'ro_kro_id' => $akun->id,
                'urutan' => $urutan,
                'tipe' => $tipe,
                'uraian' => $uraian,
                'volume' => $volume,
                'satuan' => $satuan,
                'harga_satuan' => $hargaSatuan,
                'jumlah' => $jumlah,
                'keterangan' => $keterangan,
            ];

            if ($detil) {
                $detil->update($payload);
                $hasil = $detil;
            } else {
                $hasil = RoKroDetil::create($payload);
            }

            $this->hitungRollupKeAtas($akun);

            return $hasil;
        });
    }

    /** Hapus baris rincian Akun Belanja dan hitung ulang pagu Akun. */
    public function hapusDetil(User $user, RoKroDetil $detil): void
    {
        $this->izinRkakl($user);
        $akun = $detil->roKro;
        if (! $akun) {
            $detil->delete();

            return;
        }
        $this->harusAktif($akun);

        DB::transaction(function () use ($akun, $detil) {
            $detil->delete();
            $this->hitungRollupKeAtas($akun);
        });
    }

    /**
     * Hitung ulang pagu Akun / MAK dari total baris detail (bila ada item),
     * sehingga seluruh hierarki induk yang memakai paguEfektif() ikut berubah otomatis.
     */
    public function hitungRollupKeAtas(RoKro $akun): void
    {
        if (! $akun->adalahAkun()) {
            return;
        }

        $totalDetil = (float) $akun->detils()->where('tipe', 'item')->sum('jumlah');
        $adaItem = $akun->detils()->where('tipe', 'item')->exists();

        if ($adaItem) {
            $akun->update(['pagu' => $totalDetil]);
        }
    }

    /**
     * Validasi agar total pagu anak aktif tidak melebihi pagu_target induk (bila diisi).
     */
    public function validasiBatasPaguInduk(?int $parentId, float $nilaiAnak, string $levelAnak, ?int $kecualiId = null): void
    {
        if ($parentId === null || $nilaiAnak <= 0) {
            return;
        }

        $induk = RoKro::with('children')->find($parentId);
        if (! $induk || $induk->pagu_target === null || (float) $induk->pagu_target <= 0) {
            return;
        }

        $sisa = $induk->sisaPaguUntukAnak($kecualiId);
        if ($sisa !== null && $nilaiAnak > $sisa + 0.005) {
            $labelAnak = RoKro::LEVEL_LABEL[$levelAnak] ?? $levelAnak;
            $labelInduk = $induk->levelLabel();
            throw new DomainException(
                'Nilai pagu '.$labelAnak.' tidak boleh melebihi pagu '.$labelInduk
                .'. Pagu '.$labelInduk.' tersedia: Rp'.number_format($sisa, 0, ',', '.')
            );
        }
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

                $jenisPerubahan = in_array($i['jenis_perubahan'] ?? 'ubah', ['ubah', 'tambah', 'hapus'], true)
                    ? (string) ($i['jenis_perubahan'] ?? 'ubah')
                    : 'ubah';
                $detilId = ! empty($i['ro_kro_detil_id']) ? (int) $i['ro_kro_detil_id'] : null;
                $detil = $detilId ? RoKroDetil::where('ro_kro_id', $r->id)->find($detilId) : null;

                $sebelum = $detil ? (float) $detil->jumlah : (float) $r->pagu;
                $sesudah = $jenisPerubahan === 'hapus' ? 0.0 : max(0, (float) $i['nominal_sesudah']);
                $blokirSebelum = $detil ? (float) $detil->pagu_blokir : (float) $r->pagu_blokir;
                $blokirSesudah = array_key_exists('blokir_sesudah', $i) && $i['blokir_sesudah'] !== null && $i['blokir_sesudah'] !== ''
                    ? max(0, (float) $i['blokir_sesudah'])
                    : $blokirSebelum;

                if ($jenisPerubahan === 'ubah'
                    && abs($sesudah - $sebelum) < 0.005
                    && abs($blokirSesudah - $blokirSebelum) < 0.005) {
                    continue;   // tidak berubah
                }

                if ($jenisPerubahan === 'ubah' && ! $detil) {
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
                }

                $perubahan[] = [$r, $detil, $jenisPerubahan, $sebelum, $sesudah, $blokirSebelum, $blokirSesudah];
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

            foreach ($perubahan as [$r, $detil, $jenisPerubahan, $sebelum, $sesudah, $blokirSebelum, $blokirSesudah]) {
                $revisi->item()->create([
                    'ro_kro_id' => $r->id,
                    'ro_kro_detil_id' => $detil?->id,
                    'jenis_perubahan' => $jenisPerubahan,
                    'nominal_sebelum' => $sebelum,
                    'nominal_sesudah' => $sesudah,
                    'blokir_sebelum' => $blokirSebelum,
                    'blokir_sesudah' => $blokirSesudah,
                ]);

                if ($jenisPerubahan === 'hapus') {
                    $r->update([
                        'status' => 'void_draft',
                        'void_revisi_id' => $revisi->id,
                        'void_nominal' => $sebelum,
                        'void_diajukan_oleh' => $user->id,
                    ]);
                } elseif ($detil) {
                    $detil->update([
                        'jumlah' => $sesudah,
                        'pagu_blokir' => $blokirSesudah,
                    ]);
                    $this->hitungRollupKeAtas($r);
                } else {
                    $r->update([
                        'pagu' => $sesudah,
                        'pagu_blokir' => $blokirSesudah,
                    ]);
                }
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
            if (! in_array($ro->status, ['aktif', 'void_draft'], true)) {
                throw new DomainException('Pos '.$ro->kodeLengkap().' berstatus "'.$ro->statusLabel().'" sehingga tidak dapat diajukan void.');
            }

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
