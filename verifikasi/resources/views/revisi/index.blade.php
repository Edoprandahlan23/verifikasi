@extends('layouts.app')

@section('title', 'Revisi Anggaran')

@section('content')
<div class="page-head">
    <div>
        <h2 class="h2">Revisi Anggaran</h2>
        <p class="muted">Riwayat revisi anggaran beserta tanggal pengesahannya.</p>
    </div>
    <a class="btn btn-gold" href="{{ route('revisi.create') }}">+ Revisi Baru</a>
</div>

<div class="card" data-reveal>
    <div class="table-wrap">
        <table class="tbl">
            <thead><tr><th>Revisi</th><th>Tanggal Pengesahan</th><th>Jumlah Akun / MAK Berubah</th><th>Catatan</th><th></th></tr></thead>
            <tbody>
                @forelse ($items as $r)
                    <tr>
                        <td class="nomor">Revisi ke-{{ $r->nomor_revisi }}</td>
                        <td>{{ $r->tanggal_pengesahan->locale('id')->translatedFormat('d F Y') }}</td>
                        <td>{{ $r->item_count }}</td>
                        <td>{{ \Illuminate\Support\Str::limit($r->catatan, 60) ?: '-' }}</td>
                        <td class="r"><a class="btn btn-outline btn-sm" href="{{ route('revisi.show', $r) }}">Detail</a></td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="empty">Belum ada revisi tercatat.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($items->hasPages())
        <div class="pager">
            @if ($items->previousPageUrl()) <a href="{{ $items->previousPageUrl() }}">‹ Sebelumnya</a> @else <span class="off">‹ Sebelumnya</span> @endif
            <span>Halaman {{ $items->currentPage() }} dari {{ $items->lastPage() }}</span>
            @if ($items->nextPageUrl()) <a href="{{ $items->nextPageUrl() }}">Berikutnya ›</a> @else <span class="off">Berikutnya ›</span> @endif
        </div>
    @endif
</div>
@endsection
