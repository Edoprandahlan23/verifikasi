@extends('layouts.app')

@section('title', 'Pembayaran')

@section('content')
@php $rupiah = fn ($n) => 'Rp '.number_format((float) $n, 0, ',', '.'); @endphp
<div class="page-head">
    <div>
        <h2 class="h2">Pembayaran</h2>
        <p class="muted">Daftar paket pengadaan untuk kontrol pencairan LS maupun UP/GU. Realisasi dihitung setelah Bendahara meneruskan transaksi ke PPSPM.</p>
    </div>
</div>

<form class="card filters-inline" method="GET" action="{{ route('pembayaran.index') }}">
    <select class="in filters-select" name="jalur">
        <option value="">Semua Jalur Pembayaran</option>
        <option value="LS" @selected(request('jalur') === 'LS')>LS (Langsung)</option>
        <option value="UP/GU" @selected(request('jalur') === 'UP/GU')>UP/GU (Uang Persediaan)</option>
    </select>
    <button class="btn btn-navy" type="submit">Terapkan</button>
    @if (request('jalur'))
        <a class="btn btn-outline" href="{{ route('pembayaran.index') }}">Reset</a>
    @endif
</form>

<div class="card" data-reveal>
    <div class="table-wrap">
        <table class="tbl">
            <thead>
                <tr>
                    <th>MAK / Akun</th>
                    <th>Nama Paket &amp; Penyedia</th>
                    <th>Jalur</th>
                    <th class="r">Batas Bayar</th>
                    <th class="r">Terealisasi</th>
                    <th class="r">Sisa</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($items as $p)
                    @php
                        $real = $realisasi[$p->id] ?? 0;
                        $pagu = $p->totalPagu();
                        $adaKontrak = $p->nilai_kontrak !== null && (float) $p->nilai_kontrak > 0;
                        $batas = $adaKontrak ? min($pagu, (float) $p->nilai_kontrak) : $pagu;
                        $penyediaNama = $p->penyedia->nama ?? $p->nama_penyedia;
                    @endphp
                    <tr>
                        <td>
                            <span class="nomor">{{ $p->roKro->kodeLengkap() }}</span>
                            <span class="table-sub">{{ $p->roKro->nama }}</span>
                        </td>
                        <td>
                            <b>{{ $p->nama }}</b>
                            @if ($penyediaNama)
                                <span class="table-sub">
                                    Penyedia: {{ $penyediaNama }}@if ($p->penyedia?->is_pkp) <span class="badge tag-ok badge-sm">PKP</span>@endif
                                </span>
                            @endif
                        </td>
                        <td><span class="badge">{{ $p->jalur_pembayaran ?? 'LS' }}</span></td>
                        <td class="r">
                            {{ $rupiah($batas) }}
                            <span class="table-sub">{{ $adaKontrak ? 'Nilai Kontrak' : 'Pagu Paket' }}</span>
                        </td>
                        <td class="r">{{ $rupiah($real) }}</td>
                        <td class="r"><b>{{ $rupiah(max(0, $batas - $real)) }}</b></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="empty">Belum ada paket pengadaan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
