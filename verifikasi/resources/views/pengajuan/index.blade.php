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

@php
    $activeStatus = (string) request('status', '');
    $tabList = [
        ['', 'Semua', $statusCounts['semua'] ?? 0, ''],
        ['proses', 'Dalam Proses', $statusCounts['proses'] ?? 0, 'info'],
        ['dikembalikan', 'Dikembalikan', $statusCounts['dikembalikan'] ?? 0, 'warn'],
        ['selesai', 'Selesai', $statusCounts['selesai'] ?? 0, 'ok'],
    ];
@endphp
<div class="filter-tabs" role="tablist" aria-label="Filter cepat status pengajuan">
    @foreach ($tabList as [$val, $label, $cnt, $tone])
        @php
            $params = array_filter([
                'q' => request('q'),
                'jenis' => request('jenis'),
                'status' => $val !== '' ? $val : null,
            ], fn ($v) => $v !== null && $v !== '');
            $isActive = $activeStatus === $val;
        @endphp
        <a href="{{ route('pengajuan.index', $params) }}"
           class="filter-tab{{ $isActive ? ' active' : '' }}{{ $tone ? ' tone-'.$tone : '' }}"
           role="tab"
           aria-selected="{{ $isActive ? 'true' : 'false' }}">
            <span>{{ $label }}</span>
            <span class="filter-tab-count">{{ $cnt }}</span>
        </a>
    @endforeach
</div>

@php
    $activeFilterCount = (request('jenis') ? 1 : 0) + (request('status') ? 1 : 0);
@endphp
<form class="card filters filters-collapsible{{ $activeFilterCount > 0 ? ' is-expanded' : '' }}" method="GET" action="{{ route('pengajuan.index') }}" id="pengajuanFilters">
    <input class="in filter-search" type="search" enterkeyhint="search" name="q" value="{{ request('q') }}" placeholder="Cari nomor / nama transaksi">

    <button type="button" class="mobile-filter-toggle" aria-expanded="{{ $activeFilterCount > 0 ? 'true' : 'false' }}" aria-controls="pengajuanFilterExtras" onclick="var f=this.closest('.filters-collapsible');var open=f.classList.toggle('is-expanded');this.setAttribute('aria-expanded',open?'true':'false');">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/></svg>
        <span>Filter</span>
        @if ($activeFilterCount > 0)
            <span class="mobile-filter-badge">{{ $activeFilterCount }}</span>
        @endif
    </button>

    <div class="filter-extras" id="pengajuanFilterExtras">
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
    </div>

    <button class="btn btn-navy filter-submit" type="submit">Terapkan</button>
</form>

<div class="card" data-reveal>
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
