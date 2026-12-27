<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * Catatan jejak audit (immutable / append-only) untuk kepatuhan SPBE & BPK.
 */
class AuditLog extends Model
{
    public $timestamps = false;

    public const UPDATED_AT = null;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'payload_sebelum' => 'array',
            'payload_sesudah' => 'array',
            'created_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function () {
            throw new LogicException('Audit log bersifat immutable dan tidak dapat diubah.');
        });

        static::deleting(function () {
            throw new LogicException('Audit log bersifat immutable dan tidak dapat dihapus.');
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
