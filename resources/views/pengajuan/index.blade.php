@extends('layouts.app')

@section('title', 'Semua Pengajuan')

@section('content')
@php
    $rupiah = fn ($n) => 'Rp '.number_format((float) $n, 0, ',', '.');
@endphp

<div class="page-head">
    <div>
        <h2 class="h2">Daftar Pengajuan</h2>
        <p class="muted">Seluruh pengajuan pertanggungjawaban beserta posisinya saat ini.</p>
    </div>
    @if (auth()->user()->peran === 'staf_ppk')
        <a class="btn btn-gold" href="{{ route('pengajuan.create') }}">+ Pengajuan Baru</a>
    @endif
</div>

<form class="card filters" method="GET" action="{{ route('pengajuan.index') }}">
    <input class="in" type="text" name="q" value="{{ request('q') }}" placeholder="Cari nomor / nama transaksi">

    <select class="in" name="jenis">
        <option value="">Semua jenis</option>
        @foreach ($jenisList as $j)
            <option value="{{ $j->id }}" @selected((string) request('jenis') === (string) $j->id)>{{ $j->nama }}</option>
        @endforeach
    </select>

    <select class="in" name="status">
        <option value="">Semua status</option>
        <option value="draft" @selected(request('status') === 'draft')>Draft</option>
        <option value="proses" @selected(request('status') === 'proses')>Dalam proses</option>
        <option value="dikembalikan" @selected(request('status') === 'dikembalikan')>Dikembalikan</option>
        <option value="selesai" @selected(request('status') === 'selesai')>Selesai</option>
    </select>

    <button class="btn btn-navy" type="submit">Terapkan</button>
</form>

<div class="card">
    <div class="table-wrap">
        <table class="tbl">
            <thead>
                <tr>
                    <th>Nomor</th>
                    <th>Jenis</th>
                    <th>Nama Transaksi</th>
                    <th class="r">Nominal</th>
                    <th>Posisi</th>
                    <th>Status</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($items as $p)
                    <tr>
                        <td class="nomor">{{ $p->nomor }}</td>
                        <td>{{ $p->jenis->nama ?? '-' }}</td>
                        <td>{{ \Illuminate\Support\Str::limit($p->uraian, 70) }}</td>
                        <td class="r">{{ $rupiah($p->nominal) }}</td>
                        <td>{{ $p->status === 'selesai' ? 'Selesai' : \App\Support\Peran::labelTahap((int) $p->tahap) }}</td>
                        <td>@include('pengajuan._status', ['s' => $p->status])</td>
                        <td class="r"><a class="btn btn-outline btn-sm" href="{{ route('pengajuan.show', $p) }}">Lihat</a></td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="empty">Belum ada pengajuan yang sesuai.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($items->hasPages())
        <div class="pager">
            @if ($items->previousPageUrl())
                <a href="{{ $items->previousPageUrl() }}">‹ Sebelumnya</a>
            @else
                <span class="off">‹ Sebelumnya</span>
            @endif

            <span>Halaman {{ $items->currentPage() }} dari {{ $items->lastPage() }} &middot; {{ $items->total() }} pengajuan</span>

            @if ($items->nextPageUrl())
                <a href="{{ $items->nextPageUrl() }}">Berikutnya ›</a>
            @else
                <span class="off">Berikutnya ›</span>
            @endif
        </div>
    @endif
</div>
@endsection
