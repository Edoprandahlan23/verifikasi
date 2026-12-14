@extends('layouts.app')

@section('title', 'Manajemen RKAKL')

@section('content')
@php $rupiah = fn ($n) => 'Rp '.number_format((float) $n, 0, ',', '.'); @endphp

<div class="page-head">
    <div>
        <h2 class="h2">Manajemen RKAKL</h2>
        <p class="muted">Struktur anggaran (RO/KRO) tahun berjalan. Perubahan nominal dicatat lewat Revisi Anggaran.</p>
    </div>
</div>

<div class="card">
    <h3 class="card-title">Tambah RO/KRO</h3>
    <form method="POST" action="{{ route('rkakl.store') }}" class="filters" style="grid-template-columns: 1fr 2fr 1fr auto; padding:0">
        @csrf
        <input class="in" name="kode" value="{{ old('kode') }}" placeholder="Kode RO/KRO" maxlength="60" required>
        <input class="in" name="nama" value="{{ old('nama') }}" placeholder="Nama (mis. Perlengkapan Komputer)" maxlength="255" required>
        <input class="in rupiah-input" type="text" inputmode="numeric" name="pagu" value="{{ old('pagu') ? number_format((float) old('pagu'), 0, ',', '.') : '' }}" placeholder="Nominal (Rp)" required>
        <button class="btn btn-navy" type="submit">Tambah</button>
    </form>
</div>

<form class="card filters" method="GET" action="{{ route('rkakl.index') }}" style="grid-template-columns: 3fr 1.5fr auto">
    <input class="in" name="q" value="{{ request('q') }}" placeholder="Cari kode / nama RO/KRO">
    <select class="in" name="status">
        <option value="">Semua status</option>
        @foreach (\App\Models\RoKro::STATUS_LABEL as $k => $v)
            <option value="{{ $k }}" @selected(request('status') === $k)>{{ $v }}</option>
        @endforeach
    </select>
    <button class="btn btn-navy" type="submit">Terapkan</button>
</form>

<div class="card">
    <div class="table-wrap">
        <table class="tbl">
            <thead><tr><th>Kode</th><th>Nama RO/KRO</th><th class="r">Nominal Terbaru</th><th>Paket</th><th>Status</th><th></th></tr></thead>
            <tbody>
                @forelse ($items as $ro)
                    <tr>
                        <td class="nomor">{{ $ro->kode }}</td>
                        <td>{{ $ro->nama }}</td>
                        <td class="r">{{ $rupiah($ro->pagu) }}</td>
                        <td>{{ $ro->paket->nama ?? '-' }}</td>
                        <td>
                            <span class="badge {{ $ro->status === 'aktif' ? 'selesai' : ($ro->status === 'void' ? 'tolak' : 'dikembalikan') }}">{{ $ro->statusLabel() }}</span>
                        </td>
                        <td class="r"><a class="btn btn-outline btn-sm" href="{{ route('rkakl.show', $ro) }}">Detail</a></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="empty">Belum ada RO/KRO.</td></tr>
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
