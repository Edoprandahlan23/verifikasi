@extends('layouts.app')

@section('title', 'Paket Pengadaan')

@section('content')
@php $rupiah = fn ($n) => 'Rp '.number_format((float) $n, 0, ',', '.'); @endphp
<div class="page-head">
    <div>
        <h2 class="h2">Paket Pengadaan</h2>
        <p class="muted">Pencatatan RUP yang diumumkan di SPSE. Total pagu mengikuti nominal terbaru RO/KRO.</p>
    </div>
    <a class="btn btn-gold" href="{{ route('paket.create') }}">+ Tambah Paket</a>
</div>

<div class="stats" style="grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); margin-bottom:22px">
    <div class="stat">
        <small>Jumlah Paket Pengadaan</small>
        <div class="num">{{ $jumlah }}</div>
        <div class="cap">Paket tercatat</div>
    </div>
    <div class="stat gold">
        <small>Total Nilai Paket Pengadaan</small>
        <div class="num" style="font-size:30px">{{ $rupiah($total) }}</div>
        <div class="cap">Jumlah pagu seluruh paket</div>
    </div>
</div>

<div class="card">
    <div class="table-wrap">
        <table class="tbl">
            <thead><tr><th>Kode RUP</th><th>Nama Paket</th><th>RO/KRO</th><th class="r">Total Pagu</th><th>Metode</th><th>Jenis</th><th>Waktu</th><th></th></tr></thead>
            <tbody>
                @forelse ($items as $p)
                    <tr>
                        <td class="nomor">{{ $p->kode_rup }}</td>
                        <td>{{ $p->nama }}</td>
                        <td>
                            {{ $p->roKro->kode }} &middot; {{ $p->roKro->nama }}
                            @unless ($p->roKro->aktif())
                                <br><span class="badge {{ $p->roKro->status === 'void' ? 'tolak' : 'dikembalikan' }}">{{ $p->roKro->statusLabel() }}</span>
                            @endunless
                        </td>
                        <td class="r">{{ $rupiah($p->totalPagu()) }}</td>
                        <td>{{ $p->metode_pemilihan }}</td>
                        <td>{{ $p->jenis_pengadaan }}</td>
                        <td>{{ $p->waktu_pelaksanaan }}</td>
                        <td class="r">
                            <div class="row-actions">
                                <a class="btn btn-outline btn-sm" href="{{ route('paket.edit', $p) }}">Revisi</a>
                                <form method="POST" action="{{ route('paket.destroy', $p) }}" data-pesan="Hapus paket pengadaan ini?" onsubmit="return confirm(this.dataset.pesan);">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-danger btn-sm" type="submit">Hapus</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="empty">Belum ada paket. Klik “Tambah Paket”.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
