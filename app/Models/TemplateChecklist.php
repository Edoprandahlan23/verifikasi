<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class TemplateChecklist extends Model
{
    use SoftDeletes;

    protected $table = 'template_checklist';

    public $timestamps = false;

    protected $guarded = [];

    protected $casts = [
        'wajib' => 'boolean',
        'dicek_bendahara' => 'boolean',
        'aktif' => 'boolean',
    ];

    public function jenis(): BelongsTo
    {
        return $this->belongsTo(JenisPertanggungjawaban::class, 'jenis_id');
    }

    public function dokumen(): BelongsTo
    {
        return $this->belongsTo(MasterDokumen::class, 'dokumen_id');
    }
}
