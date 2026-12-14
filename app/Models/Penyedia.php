<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Penyedia extends Model
{
    protected $table = 'penyedia';

    protected $guarded = [];

    protected $casts = [
        'is_pkp' => 'boolean',
    ];

    public function paket(): HasMany
    {
        return $this->hasMany(PaketPengadaan::class, 'penyedia_id');
    }
}
