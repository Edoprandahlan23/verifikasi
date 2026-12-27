<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Penyedia extends Model
{
    use SoftDeletes;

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
