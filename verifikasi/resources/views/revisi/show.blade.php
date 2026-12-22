@extends('layouts.app')

@section('title', 'Detail Revisi')

@section('content')
@php $rupiah = fn ($n) => 'Rp '.number_format((float) $n, 0, ',', '.'); @endphp
<div class="page-head">
    <div>
        <h2 class="h2">Revisi ke-{{ $revisi->nomor_revisi }}</h2>
        <p class="muted">Disahkan {{ $revisi->tanggal_pengesahan->locale('id')->translatedFormat('d F Y') }} &middot; dicatat oleh {{ $revisi->pembuat->name ?? '-' }}</p>
    </div>
    <a class="btn btn-outline" href="{{ route('revisi.index') }}">← Kembali</a>
</div>

@if ($revisi->catatan)
    <div class="note-box">{{ $revisi->catatan }}</div>
@endif

<div class="card" data-reveal>
    <div class="table-wrap">
        <table class="tbl">
            <thead><tr><th>RO/KRO</th><th class="r">Sebelum</th><th class="r">Sesudah</th><th class="r">Selisih</th></tr></thead>
            <tbody>
                @foreach ($revisi->item as $i)
                    @php $selisih = (float) $i->nominal_sesudah - (float) $i->nominal_sebelum; @endphp
                    <tr>
                        <td>{{ $i->roKro->kodeLengkap() }} &middot; {{ $i->roKro->nama }}</td>
                        <td class="r">{{ $rupiah($i->nominal_sebelum) }}</td>
                        <td class="r">{{ $rupiah($i->nominal_sesudah) }}</td>
                        <td class="r" style="color: {{ $selisih >= 0 ? 'var(--ok)' : 'var(--err)' }}; font-weight:700">{{ $selisih >= 0 ? '+' : '-' }}{{ $rupiah(abs($selisih)) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
