<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Collection;

class RoKro extends Model
{
    protected $table = 'ro_kro';

    protected $guarded = [];

    protected $casts = [
        'pagu' => 'decimal:2',
        'pagu_target' => 'decimal:2',
        'pagu_blokir' => 'decimal:2',
        'tahun_anggaran' => 'integer',
        'void_divalidasi_at' => 'datetime',
    ];

    public const STATUS_LABEL = [
        'aktif' => 'Aktif',
        'void_draft' => 'Menunggu Proses Void',
        'void_diajukan' => 'Void menunggu validasi PPK',
        'void' => 'Sukses Void',
    ];

    /** Hierarki standar RKAKL / DIPA (RSPP SAKTI Kementerian Keuangan) */
    public const LEVEL_LABEL = [
        'program' => 'Program',
        'kegiatan' => 'Kegiatan',
        'kro' => 'KRO',
        'ro' => 'RO',
        'komponen' => 'Komponen',
        'subkomponen' => 'Subkomponen',
        'akun' => 'Akun / MAK',
    ];

    public const LEVEL_URUTAN = [
        'program' => 1,
        'kegiatan' => 2,
        'kro' => 3,
        'ro' => 4,
        'komponen' => 5,
        'subkomponen' => 6,
        'akun' => 7,
    ];

    /** Deteksi otomatis level postur RKAKL dari pola kode standar SAKTI */
    public static function deteksiLevel(string $kode): string
    {
        $k = strtoupper(trim($kode));

        if (preg_match('/^\d{6}$/', $k)) {
            return 'akun';
        }
        if (preg_match('/^[A-Z]{1,2}$/', $k)) {
            return 'subkomponen';
        }
        if (preg_match('/^\d{3}$/', $k)) {
            return 'komponen';
        }
        if (preg_match('/^\d{4}\.[A-Z]{3}\.[A-Z0-9]{3}$/', $k)) {
            return 'ro';
        }
        if (preg_match('/^\d{4}\.[A-Z]{3}$/', $k)) {
            return 'kro';
        }
        if (preg_match('/^\d{4}$/', $k)) {
            return 'kegiatan';
        }
        if (preg_match('/^\d{3}(?:\.\d{2})?\.[A-Z0-9]{2}$/', $k)) {
            return 'program';
        }

        return 'akun';
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function ppk(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ppk_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('kode');
    }

    /** Hanya baris daun (tidak punya anak) agar pagu induk tidak terhitung ganda */
    public function scopeDaun($query)
    {
        return $query->whereDoesntHave('children');
    }

    /** Hanya Akun belanja pengadaan (52xxxx Belanja Barang & 53xxxx Belanja Modal) */
    public function scopeAkunPengadaan($query)
    {
        return $query->where('level', 'akun')
            ->where(fn ($q) => $q->where('kode', 'like', '52%')->orWhere('kode', 'like', '53%'));
    }

    public function pakets(): HasMany
    {
        return $this->hasMany(PaketPengadaan::class, 'ro_kro_id');
    }

    public function detils(): HasMany
    {
        return $this->hasMany(RoKroDetil::class, 'ro_kro_id')->orderBy('urutan');
    }

    /** Relasi kompatibilitas: paket pertama pada akun ini */
    public function paket(): HasOne
    {
        return $this->hasOne(PaketPengadaan::class, 'ro_kro_id');
    }

    public function perubahan(): HasMany
    {
        return $this->hasMany(RevisiAnggaranItem::class, 'ro_kro_id')->orderByDesc('id');
    }

    public function voidRevisi(): BelongsTo
    {
        return $this->belongsTo(RevisiAnggaran::class, 'void_revisi_id');
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABEL[$this->status] ?? $this->status;
    }

    public function levelLabel(): string
    {
        return self::LEVEL_LABEL[$this->level ?? 'akun'] ?? strtoupper((string) $this->level);
    }

    public function aktif(): bool
    {
        return $this->status === 'aktif';
    }

    public function adalahAkun(): bool
    {
        return ($this->level ?? 'akun') === 'akun';
    }

    public function adalahAkunPengadaan(): bool
    {
        return $this->adalahAkun()
            && (str_starts_with($this->kode, '52') || str_starts_with($this->kode, '53'));
    }

    /**
     * Susun kode hierarkis lengkap ala SAKTI/DIPA tanpa mengulang awalan yang sudah termuat.
     * Contoh: 7110.BAH.001.051.A.521211
     */
    public function kodeLengkap(): string
    {
        $rantai = [];
        $cur = $this;
        $guard = 0;

        while ($cur && $guard < 12) {
            array_unshift($rantai, $cur);
            $cur = $cur->parent;
            $guard++;
        }

        $segmen = [];
        foreach ($rantai as $node) {
            if ($node->level === 'program') {
                continue;
            }
            $k = $node->kode;
            $terakhir = end($segmen);
            if ($terakhir !== false && str_starts_with($k, $terakhir.'.')) {
                array_pop($segmen);
            }
            $segmen[] = $k;
        }

        return $segmen !== [] ? implode('.', $segmen) : $this->kode;
    }

    /** Teks MAK lengkap untuk Lembar Verifikasi, mis. "7110.BAH.001.051.A.521211 – Belanja Bahan" */
    public function teksMak(): string
    {
        return $this->kodeLengkap().' – '.$this->nama;
    }

    /**
     * Pagu efektif: untuk akun/daun memakai pagu sendiri;
     * untuk induk (Program/Kegiatan/KRO/RO/Komponen/Subkomponen) otomatis menjumlahkan anak aktif.
     */
    public function paguEfektif(): float
    {
        $anak = $this->relationLoaded('children')
            ? $this->children
            : $this->children()->get();

        if ($anak->isEmpty()) {
            return (float) $this->pagu;
        }

        return (float) $anak
            ->filter(fn (self $c) => $c->status !== 'void')
            ->sum(fn (self $c) => $c->paguEfektif());
    }

    /** Level turunan langsung di bawah pos ini */
    public function levelBerikutnya(): ?string
    {
        return match ($this->level ?? 'akun') {
            'program' => 'kegiatan',
            'kegiatan' => 'kro',
            'kro' => 'ro',
            'ro' => 'komponen',
            'komponen' => 'subkomponen',
            'subkomponen' => 'akun',
            default => null,
        };
    }

    /**
     * Rantai leluhur dari root hingga induk langsung (untuk breadcrumb & filter berjenjang).
     *
     * @return Collection<int, self>
     */
    public function rantaiInduk(bool $termasukDiri = false): Collection
    {
        $rantai = collect();
        $cur = $termasukDiri ? $this : $this->parent;
        $guard = 0;

        while ($cur && $guard < 12) {
            $rantai->prepend($cur);
            $cur = $cur->parent;
            $guard++;
        }

        return $rantai->values();
    }

    /** Total pagu anak aktif (memakai pagu_target jika diisi pada level non-akun, atau paguEfektif). */
    public function totalPaguAnakAktif(?int $kecualiId = null): float
    {
        $anak = $this->relationLoaded('children')
            ? $this->children
            : $this->children()->get();

        return (float) $anak
            ->filter(fn (self $c) => $c->status !== 'void' && ($kecualiId === null || $c->id !== $kecualiId))
            ->sum(function (self $c) {
                if (! $c->adalahAkun() && $c->pagu_target !== null && (float) $c->pagu_target > 0) {
                    return (float) $c->pagu_target;
                }

                return $c->paguEfektif();
            });
    }

    /** Nilai pagu acuan pos ini: pagu_target bila diisi, jika tidak paguEfektif. */
    public function paguAcuan(): float
    {
        if (! $this->adalahAkun() && $this->pagu_target !== null && (float) $this->pagu_target > 0) {
            return (float) $this->pagu_target;
        }

        return $this->paguEfektif();
    }

    /** Selisih balance = pagu_target - total anak aktif (null jika pagu_target belum diisi). */
    public function selisihBalance(?int $kecualiId = null): ?float
    {
        if ($this->pagu_target === null || (float) $this->pagu_target <= 0) {
            return null;
        }

        return (float) $this->pagu_target - $this->totalPaguAnakAktif($kecualiId);
    }

    /** Sisa pagu induk yang masih tersedia untuk input/edit anak (null jika tanpa batas target). */
    public function sisaPaguUntukAnak(?int $kecualiId = null): ?float
    {
        $selisih = $this->selisihBalance($kecualiId);

        return $selisih === null ? null : max(0.0, $selisih);
    }

    /** Total pagu yang sudah dialokasikan ke paket pengadaan di bawah akun ini */
    public function totalDialokasikanPaket(?int $kecualiPaketId = null): float
    {
        $pakets = $this->relationLoaded('pakets')
            ? $this->pakets
            : $this->pakets()->get();

        return (float) $pakets
            ->when($kecualiPaketId !== null, fn (Collection $c) => $c->where('id', '!=', $kecualiPaketId))
            ->sum(fn (PaketPengadaan $p) => $p->pagu_paket !== null ? (float) $p->pagu_paket : (float) $this->pagu);
    }

    /** Sisa pagu akun yang masih tersedia untuk paket pengadaan baru */
    public function sisaPaguPaket(?int $kecualiPaketId = null): float
    {
        return max(0.0, (float) $this->pagu - $this->totalDialokasikanPaket($kecualiPaketId));
    }

    /**
     * Susun daftar datar terurut secara pohon (DFS) dengan atribut sementara `kedalaman`.
     *
     * @param Collection<int, self> $semua
     * @return Collection<int, self>
     */
    public static function urutkanPohon(Collection $semua): Collection
    {
        $byId = $semua->keyBy('id');
        $byParent = $semua->groupBy(fn (self $r) => ($r->parent_id && $byId->has($r->parent_id)) ? $r->parent_id : 0);

        $hasil = collect();
        $visited = [];

        $walk = function (int $parentId, int $depth) use (&$walk, $byParent, &$hasil, &$visited): void {
            foreach ($byParent->get($parentId, collect())->sortBy('kode') as $node) {
                if (isset($visited[$node->id])) {
                    continue;
                }
                $visited[$node->id] = true;
                $node->setAttribute('kedalaman', $depth);
                $hasil->push($node);
                $walk($node->id, $depth + 1);
            }
        };

        $walk(0, 0);

        return $hasil;
    }
}
