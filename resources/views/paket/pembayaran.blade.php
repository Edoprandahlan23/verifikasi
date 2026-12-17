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

<form class="card filters" method="GET" action="{{ route('pembayaran.index') }}" style="display:flex; gap:10px; align-items:center; flex-wrap:wrap;">
    <select class="in" name="jalur" style="max-width:240px;">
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
                            <div class="muted" style="font-size:.82rem;">{{ $p->roKro->nama }}</div>
                        </td>
                        <td>
                            <b>{{ $p->nama }}</b>
                            @if ($penyediaNama)
                                <div class="muted" style="font-size:.82rem;">
                                    Penyedia: {{ $penyediaNama }}@if ($p->penyedia?->is_pkp) <span class="badge" style="font-size:.7rem;">PKP</span>@endif
                                </div>
                            @endif
                        </td>
                        <td><span class="badge">{{ $p->jalur_pembayaran ?? 'LS' }}</span></td>
                        <td class="r">
                            {{ $rupiah($batas) }}
                            <div class="muted" style="font-size:.78rem;">{{ $adaKontrak ? 'Nilai Kontrak' : 'Pagu Paket' }}</div>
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
