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
            <thead>
                <tr>
                    <th rowspan="2">Akun / MAK</th>
                    <th colspan="2" class="r">Semula</th>
                    <th colspan="2" class="r">Menjadi</th>
                    <th colspan="2" class="r">Selisih</th>
                </tr>
                <tr>
                    <th class="r">Jumlah</th>
                    <th class="r">Blokir</th>
                    <th class="r">Jumlah</th>
                    <th class="r">Blokir</th>
                    <th class="r">Jumlah</th>
                    <th class="r">Blokir</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($revisi->item as $i)
                    @php
                        $selisih = (float) $i->nominal_sesudah - (float) $i->nominal_sebelum;
                        $selisihBlokir = (float) ($i->blokir_sesudah ?? 0) - (float) ($i->blokir_sebelum ?? 0);
                    @endphp
                    <tr>
                        <td>
                            {{ $i->roKro->kodeLengkap() }} &middot; {{ $i->roKro->nama }}
                            @if ($i->detil)
                                <div class="muted" style="font-size:12px;">Detail: {{ $i->detil->uraian }}</div>
                            @endif
                            @if ($i->jenis_perubahan === 'hapus')
                                <span class="badge tolak" style="margin-left:4px;">Void</span>
                            @elseif ($i->jenis_perubahan === 'tambah')
                                <span class="badge selesai" style="margin-left:4px;">Baru</span>
                            @endif
                        </td>
                        <td class="r" style="font-variant-numeric:tabular-nums;">{{ $rupiah($i->nominal_sebelum) }}</td>
                        <td class="r" style="font-variant-numeric:tabular-nums;">{{ $rupiah($i->blokir_sebelum ?? 0) }}</td>
                        <td class="r" style="font-variant-numeric:tabular-nums;">{{ $rupiah($i->nominal_sesudah) }}</td>
                        <td class="r" style="font-variant-numeric:tabular-nums;">{{ $rupiah($i->blokir_sesudah ?? 0) }}</td>
                        <td class="r" style="color: {{ $selisih >= 0 ? 'var(--ok)' : 'var(--err)' }}; font-weight:700; font-variant-numeric:tabular-nums;">{{ $selisih >= 0 ? '+' : '-' }}{{ $rupiah(abs($selisih)) }}</td>
                        <td class="r" style="color: {{ $selisihBlokir >= 0 ? 'var(--ok)' : 'var(--err)' }}; font-weight:700; font-variant-numeric:tabular-nums;">{{ $selisihBlokir >= 0 ? '+' : '-' }}{{ $rupiah(abs($selisihBlokir)) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
