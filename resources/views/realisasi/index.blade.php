@extends('layouts.app')

@section('title', 'Realisasi Pengadaan')

@section('content')
@php $rupiah = fn ($n) => 'Rp '.number_format((float) $n, 0, ',', '.'); @endphp
<div class="page-head">
    <div>
        <h2 class="h2">Realisasi Pengadaan</h2>
        <p class="muted">Setiap realisasi otomatis menjadi pengajuan pada Lembar Verifikasi dan mengikuti tahapannya.</p>
    </div>
    <a class="btn btn-gold" href="{{ route('pengajuan.create') }}">+ Input Realisasi</a>
</div>

<div class="stats" style="grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); margin-bottom:22px">
    <div class="stat">
        <small>Total Nilai Paket Pengadaan</small>
        <div class="num" style="font-size:30px">{{ $rupiah($totalPaket) }}</div>
        <div class="cap">Pagu seluruh paket</div>
    </div>
    <div class="stat gold">
        <small>Proses Realisasi</small>
        <div class="num" style="font-size:30px">{{ $rupiah($proses) }}</div>
        <div class="cap">Belum dibayar Bendahara</div>
    </div>
    <div class="stat green">
        <small>Total Realisasi Pengadaan</small>
        <div class="num" style="font-size:30px">{{ $rupiah($realisasi) }}</div>
        <div class="cap">Sudah diproses pembayaran Bendahara</div>
    </div>
</div>

<div class="card">
    <div class="table-wrap">
        <table class="tbl">
            <thead><tr><th>Nomor</th><th>Paket / RO-KRO</th><th class="r">Nominal</th><th>Informasi Proses</th><th></th></tr></thead>
            <tbody>
                @forelse ($transaksi as $p)
                    <tr>
                        <td class="nomor">{{ $p->nomor }}</td>
                        <td>{{ $p->paket->nama ?? '-' }}<br><span class="muted">{{ $p->paket->roKro->kode ?? '' }}</span></td>
                        <td class="r">{{ $rupiah($p->nominal) }}</td>
                        <td>{{ $p->posisiTeks() }}</td>
                        <td class="r"><a class="btn btn-navy btn-sm" href="{{ route('pengajuan.show', $p) }}">Detail</a></td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="empty">Belum ada realisasi. Klik “Input Realisasi”.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
