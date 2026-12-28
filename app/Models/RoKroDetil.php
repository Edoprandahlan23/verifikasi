<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RoKroDetil extends Model
{
    protected $table = 'ro_kro_detil';

    protected $guarded = [];

    protected $casts = [
        'volume' => 'decimal:2',
        'harga_satuan' => 'decimal:2',
        'jumlah' => 'decimal:2',
        'pagu_blokir' => 'decimal:2',
    ];

    public function roKro(): BelongsTo
    {
        return $this->belongsTo(RoKro::class, 'ro_kro_id');
    }
}
