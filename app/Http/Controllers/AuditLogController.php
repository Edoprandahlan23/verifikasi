<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;

/** Halaman Log Audit (read-only) khusus Admin untuk kepatuhan SPBE / BPK. */
class AuditLogController extends Controller
{
    public function index(Request $request)
    {
        abort_unless($request->user()->peran === 'admin', 403, 'Hanya Admin yang dapat mengakses log audit.');

        $query = AuditLog::with('user')->latest('created_at')->latest('id');

        if ($dari = $request->query('tanggal_dari')) {
            $query->whereDate('created_at', '>=', $dari);
        }
        if ($sampai = $request->query('tanggal_sampai')) {
            $query->whereDate('created_at', '<=', $sampai);
        }
        if ($userId = $request->query('user_id')) {
            $query->where('user_id', $userId);
        }
        if ($aksi = $request->query('aksi')) {
            $query->where('aksi', $aksi);
        }
        if ($cari = trim((string) $request->query('q', ''))) {
            $query->where(function ($w) use ($cari) {
                $w->where('aksi', 'like', "%{$cari}%")
                    ->orWhere('entitas', 'like', "%{$cari}%")
                    ->orWhere('ip_address', 'like', "%{$cari}%")
                    ->orWhere('payload_sebelum', 'like', "%{$cari}%")
                    ->orWhere('payload_sesudah', 'like', "%{$cari}%")
                    ->orWhereHas('user', function ($u) use ($cari) {
                        $u->where('name', 'like', "%{$cari}%")
                            ->orWhere('email', 'like', "%{$cari}%");
                    });
            });
        }

        $logs = $query->paginate(25)->withQueryString();
        $users = User::orderBy('name')->get(['id', 'name', 'peran']);
        $aksiList = AuditLog::query()->select('aksi')->distinct()->orderBy('aksi')->pluck('aksi');

        return view('audit.index', compact('logs', 'users', 'aksiList'));
    }
}
