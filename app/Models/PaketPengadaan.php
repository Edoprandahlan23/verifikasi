<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PaketPengadaan extends Model
{
    protected $table = 'paket_pengadaan';

    protected $guarded = [];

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

    /** Total pagu paket = nominal terbaru RO/KRO (ikut berubah otomatis saat ada revisi anggaran) */
    public function totalPagu(): float
    {
        return (float) ($this->roKro->pagu ?? 0);
    }
}
