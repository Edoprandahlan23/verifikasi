@extends('layouts.app')

@section('title', 'Pembayaran')

@section('content')
@php $rupiah = fn ($n) => 'Rp '.number_format((float) $n, 0, ',', '.'); @endphp
<div class="page-head">
    <div>
        <h2 class="h2">Pembayaran</h2>
        <p class="muted">Paket pengadaan yang dicatat Staf PPK: RO/KRO, nominal, dan nama paket. Realisasi dihitung setelah Bendahara meneruskan transaksi.</p>
    </div>
</div>

<div class="card" data-reveal>
    <div class="table-wrap">
        <table class="tbl">
            <thead><tr><th>RO/KRO</th><th>Jalur</th><th class="r">Nominal</th><th>Nama Paket Pengadaan</th><th class="r">Terealisasi</th><th class="r">Sisa</th></tr></thead>
            <tbody>
                @forelse ($items as $p)
                    @php $real = $realisasi[$p->id] ?? 0; @endphp
                    <tr>
                        <td>{{ $p->roKro->kode }} &middot; {{ $p->roKro->nama }}</td>
                        <td><span class="badge">{{ $p->jalur_pembayaran ?? 'LS' }}</span></td>
                        <td class="r">{{ $rupiah($p->totalPagu()) }}</td>
                        <td>{{ $p->nama }}</td>
                        <td class="r">{{ $rupiah($real) }}</td>
                        <td class="r">{{ $rupiah(max(0, $p->totalPagu() - $real)) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="empty">Belum ada paket pengadaan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
