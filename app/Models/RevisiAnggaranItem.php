<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RevisiAnggaranItem extends Model
{
    protected $table = 'revisi_anggaran_item';

    public $timestamps = false;

    protected $guarded = [];

    protected $casts = [
        'nominal_sebelum' => 'decimal:2',
        'nominal_sesudah' => 'decimal:2',
        'blokir_sebelum' => 'decimal:2',
        'blokir_sesudah' => 'decimal:2',
    ];

    public function revisi(): BelongsTo
    {
        return $this->belongsTo(RevisiAnggaran::class, 'revisi_id');
    }

    public function roKro(): BelongsTo
    {
        return $this->belongsTo(RoKro::class, 'ro_kro_id');
    }

    public function detil(): BelongsTo
    {
        return $this->belongsTo(RoKroDetil::class, 'ro_kro_detil_id');
    }
}
