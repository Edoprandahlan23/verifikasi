@extends('layouts.app')

@section('title', 'Riwayat Penyelesaian')

@section('content')
<div class="page-head">
    <div>
        <h2 class="h2">Riwayat Perubahan Penyelesaian</h2>
        <p class="muted">{{ $pengajuan->nomor }} &middot; {{ $pengajuan->uraian }}</p>
    </div>
    <a class="btn btn-outline" href="{{ route('penyelesaian.index') }}">&larr; Kembali</a>
</div>

<div class="card" data-reveal>
    <div class="table-wrap">
        <table class="tbl">
            <thead>
                <tr>
                    <th>Waktu</th>
                    <th>Field</th>
                    <th>Nilai Lama</th>
                    <th>Nilai Baru</th>
                    <th>Diubah Oleh</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($logs as $log)
                    <tr>
                        <td class="cell-nowrap">{{ $log->diubah_pada->format('d/m/Y H:i') }}</td>
                        <td>{{ str_replace('_', ' ', $log->field) }}</td>
                        <td>{{ $log->nilai_lama ?? '-' }}</td>
                        <td>{{ $log->nilai_baru ?? '-' }}</td>
                        <td>{{ $log->pengubah?->name ?? '-' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="empty">Belum ada perubahan tercatat.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
