<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class RoKro extends Model
{
    protected $table = 'ro_kro';

    protected $guarded = [];

    protected $casts = ['pagu' => 'decimal:2', 'void_divalidasi_at' => 'datetime'];

    public const STATUS_LABEL = [
        'aktif' => 'Aktif',
        'void_diajukan' => 'Void menunggu validasi PPK',
        'void' => 'Void',
    ];

    public function paket(): HasOne
    {
        return $this->hasOne(PaketPengadaan::class, 'ro_kro_id');
    }

    public function perubahan(): HasMany
    {
        return $this->hasMany(RevisiAnggaranItem::class, 'ro_kro_id')->orderByDesc('id');
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABEL[$this->status] ?? $this->status;
    }

    public function aktif(): bool
    {
        return $this->status === 'aktif';
    }

    /** Teks MAK untuk Lembar Verifikasi, mis. "521211 – Belanja Bahan" */
    public function teksMak(): string
    {
        return $this->kode.' – '.$this->nama;
    }
}
