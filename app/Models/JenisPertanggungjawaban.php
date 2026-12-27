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
}
