@extends('layouts.app')

@section('title', 'Log Audit')

@section('content')
<div class="page-head">
    <div>
        <h2 class="h2">Log Audit Aktivitas</h2>
        <p class="muted">Catatan aktivitas sistem yang bersifat <em>immutable</em> (hanya-baca) untuk akuntabilitas SPBE dan pemeriksaan.</p>
    </div>
</div>

<div class="card" style="margin-bottom: 16px;" data-reveal>
    <form method="GET" action="{{ route('audit.index') }}" class="filter-row" style="display:flex; flex-wrap:wrap; gap:10px; align-items:flex-end;">
        <div style="min-width:140px;">
            <label class="form-label" for="tanggal_dari">Dari Tanggal</label>
            <input class="form-control" type="date" id="tanggal_dari" name="tanggal_dari" value="{{ request('tanggal_dari') }}">
        </div>
        <div style="min-width:140px;">
            <label class="form-label" for="tanggal_sampai">Sampai Tanggal</label>
            <input class="form-control" type="date" id="tanggal_sampai" name="tanggal_sampai" value="{{ request('tanggal_sampai') }}">
        </div>
        <div style="min-width:180px;">
            <label class="form-label" for="user_id">Pengguna</label>
            <select class="form-control" id="user_id" name="user_id">
                <option value="">Semua Pengguna</option>
                @foreach ($users as $u)
                    <option value="{{ $u->id }}" @selected((string) request('user_id') === (string) $u->id)>{{ $u->name }}</option>
                @endforeach
            </select>
        </div>
        <div style="min-width:180px;">
            <label class="form-label" for="aksi">Aksi</label>
            <select class="form-control" id="aksi" name="aksi">
                <option value="">Semua Aksi</option>
                @foreach ($aksiList as $a)
                    <option value="{{ $a }}" @selected(request('aksi') === $a)>{{ $a }}</option>
                @endforeach
            </select>
        </div>
        <div style="flex:1; min-width:200px;">
            <label class="form-label" for="q">Pencarian</label>
            <input class="form-control" type="text" id="q" name="q" value="{{ request('q') }}" placeholder="Cari aksi, entitas, IP, atau payload...">
        </div>
        <div style="display:flex; gap:8px;">
            <button class="btn btn-navy" type="submit">Filter</button>
            <a class="btn btn-ghost" href="{{ route('audit.index') }}">Reset</a>
        </div>
    </form>
</div>

<div class="card" data-reveal>
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>Waktu</th>
                    <th>Pengguna</th>
                    <th>Peran</th>
                    <th>Aksi</th>
                    <th>Entitas</th>
                    <th>IP Address</th>
                    <th>Detail Perubahan</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($logs as $log)
                    <tr>
                        <td style="white-space:nowrap;">{{ $log->created_at?->format('d/m/Y H:i:s') }}</td>
                        <td>{{ $log->user?->name ?? 'Tamu / Sistem' }}</td>
                        <td><span class="badge">{{ $log->peran ? \App\Support\Peran::label($log->peran) : '-' }}</span></td>
                        <td><code>{{ $log->aksi }}</code></td>
                        <td>
                            @if ($log->entitas)
                                {{ $log->entitas }}@if($log->entitas_id) #{{ $log->entitas_id }}@endif
                            @else
                                -
                            @endif
                        </td>
                        <td><code>{{ $log->ip_address ?? '-' }}</code></td>
                        <td style="max-width:340px; font-size:12px;">
                            @if ($log->payload_sebelum)
                                <div><strong>Sebelum:</strong> <code>{{ json_encode($log->payload_sebelum, JSON_UNESCAPED_UNICODE) }}</code></div>
                            @endif
                            @if ($log->payload_sesudah)
                                <div><strong>Sesudah:</strong> <code>{{ json_encode($log->payload_sesudah, JSON_UNESCAPED_UNICODE) }}</code></div>
                            @endif
                            @if (! $log->payload_sebelum && ! $log->payload_sesudah)
                                <span class="muted">-</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="muted" style="text-align:center; padding:24px;">Belum ada catatan log audit yang cocok.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($logs->hasPages())
        <div style="margin-top: 16px;">
            {{ $logs->links() }}
        </div>
    @endif
</div>
@endsection
