<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RevisiAnggaran extends Model
{
    protected $table = 'revisi_anggaran';

    protected $guarded = [];

    protected $casts = ['tanggal_pengesahan' => 'date'];

    public function item(): HasMany
    {
        return $this->hasMany(RevisiAnggaranItem::class, 'revisi_id');
    }

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibuat_oleh');
    }
}
