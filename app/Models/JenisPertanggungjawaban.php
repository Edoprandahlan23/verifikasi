<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class JenisPertanggungjawaban extends Model
{
    use SoftDeletes;

    protected $table = 'jenis_pertanggungjawaban';

    public $timestamps = false;

    protected $guarded = [];

    protected $casts = [
        'aktif' => 'boolean',
    ];

    public function templates(): HasMany
    {
        return $this->hasMany(TemplateChecklist::class, 'jenis_id');
    }

    public function pengajuan(): HasMany
    {
        return $this->hasMany(Pengajuan::class, 'jenis_id');
    }

    /** Prefix penomoran otomatis sesuai tabel revisi mentor (hal. 7). */
    public function prefixOtomatis(): string
    {
        if (! empty($this->prefix_kode)) {
            return strtoupper(trim((string) $this->prefix_kode));
        }

        $nama = mb_strtolower($this->nama);

        return match (true) {
            str_contains($nama, 'honor narasumber') => 'HN',
            str_contains($nama, 'ls bendahara') => 'LSB',
            str_contains($nama, 'ls non kontraktual') => 'LSNK',
            str_contains($nama, 'ls kontraktual') => 'LSK',
            str_contains($nama, 'perjalanan dinas riil') => 'PD/R',
            str_contains($nama, 'perjalanan dinas uang muka') => 'PD/UM',
            str_contains($nama, 'ptup') => 'PTUP',
            str_contains($nama, 'transport lokal') || str_contains($nama, 'trasport lokal') => 'TL',
            str_contains($nama, 'tup') => 'TUP',
            str_contains($nama, 'gup') => 'GUP',
            preg_match('/\bup\b/', $nama) === 1 => 'UP',
            default => strtoupper(trim((string) ($this->kode ?: 'TRX'))),
        };
    }

    /** Aturan filter paket RUP berdasarkan jenis pertanggungjawaban (hal. 7). */
    public function aturanFilter(): string
    {
        if (! empty($this->aturan_filter_paket) && $this->aturan_filter_paket !== 'semua') {
            return $this->aturan_filter_paket;
        }

        return match ($this->prefixOtomatis()) {
            'HN' => 'dikecualikan',
            'PD/R', 'PD/UM' => 'perjadin',
            'TL' => 'transport_lokal',
            default => 'semua',
        };
    }
}
