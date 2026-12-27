<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/** Helper terpusat untuk mencatat aktivitas pengguna ke tabel audit_logs. */
class AuditLogger
{
    private const KUNCI_SENSITIF = [
        'password',
        'password_confirmation',
        'current_password',
        'remember_token',
        '_token',
    ];

    public static function catat(
        string $aksi,
        ?string $entitas = null,
        int|string|null $entitasId = null,
        ?array $sebelum = null,
        ?array $sesudah = null,
        ?User $user = null,
        ?Request $request = null,
    ): AuditLog {
        $req = $request ?? (app()->bound('request') ? request() : null);
        $pelaku = $user ?? $req?->user();

        return AuditLog::create([
            'user_id' => $pelaku?->id,
            'peran' => $pelaku?->peran,
            'aksi' => $aksi,
            'entitas' => $entitas,
            'entitas_id' => is_numeric($entitasId) ? (int) $entitasId : null,
            'ip_address' => $req?->ip(),
            'user_agent' => $req?->userAgent() ? Str::limit((string) $req->userAgent(), 500, '') : null,
            'payload_sebelum' => self::bersihkan($sebelum),
            'payload_sesudah' => self::bersihkan($sesudah),
            'created_at' => now(),
        ]);
    }

    private static function bersihkan(?array $payload): ?array
    {
        if ($payload === null) {
            return null;
        }

        $hasil = [];
        foreach ($payload as $k => $v) {
            if (in_array(strtolower((string) $k), self::KUNCI_SENSITIF, true)) {
                $hasil[$k] = '[REDACTED]';
            } elseif (is_array($v)) {
                $hasil[$k] = self::bersihkan($v);
            } else {
                $hasil[$k] = $v;
            }
        }

        return $hasil;
    }
}
