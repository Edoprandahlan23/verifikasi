<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class PaketPengadaan extends Model
{
    use SoftDeletes;

    protected $table = 'paket_pengadaan';

    protected $guarded = [];

    protected $casts = [
        'pagu_paket' => 'decimal:2',
        'nilai_hps' => 'decimal:2',
        'nilai_kontrak' => 'decimal:2',
        'dikecualikan' => 'boolean',
    ];

    public function roKro(): BelongsTo
    {
        return $this->belongsTo(RoKro::class, 'ro_kro_id');
    }

    public function penyedia(): BelongsTo
    {
        return $this->belongsTo(Penyedia::class, 'penyedia_id');
    }

    public function pengajuan(): HasMany
    {
        return $this->hasMany(Pengajuan::class, 'paket_id');
    }

    public function detils(): BelongsToMany
    {
        return $this->belongsToMany(RoKroDetil::class, 'paket_ro_kro_detil', 'paket_id', 'ro_kro_detil_id')
            ->withPivot('pagu_alokasi')
            ->withTimestamps();
    }

    public function logs(): HasMany
    {
        return $this->hasMany(PaketPengadaanLog::class, 'paket_id')->orderByDesc('id');
    }

    public function nilaiRealisasi(): float
    {
        return (float) ($this->relationLoaded('pengajuan')
            ? $this->pengajuan->sum('nominal')
            : $this->pengajuan()->sum('nominal'));
    }

    /**
     * Total pagu paket: memakai pagu_paket khusus jika dialokasikan (multi-paket per akun),
     * atau mengikuti nominal terbaru Akun/MAK jika 1-to-1.
     */
    public function totalPagu(): float
    {
        if ($this->pagu_paket !== null && (float) $this->pagu_paket > 0) {
            return (float) $this->pagu_paket;
        }

        return (float) ($this->roKro->pagu ?? 0);
    }
}
