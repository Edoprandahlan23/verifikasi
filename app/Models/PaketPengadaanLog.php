<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaketPengadaanLog extends Model
{
    protected $table = 'paket_pengadaan_logs';

    public $timestamps = false;

    protected $guarded = [];

    protected $casts = [
        'payload_sebelum' => 'array',
        'payload_sesudah' => 'array',
        'created_at' => 'datetime',
    ];

    public function paket(): BelongsTo
    {
        return $this->belongsTo(PaketPengadaan::class, 'paket_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
