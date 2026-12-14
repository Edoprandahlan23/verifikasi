<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PengajuanChecklist extends Model
{
    protected $table = 'pengajuan_checklist';

    public $timestamps = false;

    protected $guarded = [];

    protected $casts = [
        'diperiksa_at' => 'datetime',
    ];

    public function pengajuan(): BelongsTo
    {
        return $this->belongsTo(Pengajuan::class, 'pengajuan_id');
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(TemplateChecklist::class, 'template_id');
    }

    public function pemeriksa(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diperiksa_oleh');
    }
}
