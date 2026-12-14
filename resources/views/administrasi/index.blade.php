@extends('layouts.app')

@section('title', 'Administrasi (Cetak BAST, BAHP, BAP)')

@section('content')
@php $rupiah = fn ($n) => 'Rp '.number_format((float) $n, 0, ',', '.'); @endphp
<div class="page-head">
    <div>
        <h2 class="h2">Administrasi — Cetak Dokumen</h2>
        <p class="muted">Alat bantu cetak BAHP, BAST, dan BAP / Kuitansi Pembayaran (.docx) secara independen dengan terbilang otomatis &amp; backdate.</p>
    </div>
</div>

<div class="card">
    <div class="table-wrap">
        <table class="tbl">
            <thead>
                <tr>
                    <th>Nomor</th>
                    <th>Nama Transaksi</th>
                    <th>Pelaksana</th>
                    <th class="r">Nominal</th>
                    <th>Cetak Dokumen (.docx)</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($transaksi as $p)
                    <tr>
                        <td class="nomor">{{ $p->nomor }}</td>
                        <td>{{ $p->uraian }}</td>
                        <td>{{ $p->pelaksana ?: 'TERLAMPIR' }}</td>
                        <td class="r">{{ $rupiah($p->nominal) }}</td>
                        <td>
                            <form method="POST" action="{{ route('administrasi.cetak', $p) }}" style="display:flex; gap:6px; flex-wrap:wrap; align-items:center;">
                                @csrf
                                <select class="in sm" name="jenis_dokumen" required style="width:auto;">
                                    <option value="BAHP">BAHP</option>
                                    <option value="BAST">BAST</option>
                                    <option value="BAP">BAP / Kuitansi</option>
                                </select>
                                <input class="in sm" type="date" name="tanggal" value="{{ date('Y-m-d') }}" required style="width:auto;" title="Tanggal Dokumen (mendukung backdate)">
                                <input class="in sm" type="text" name="nomor_sps" value="SPS-{{ $p->id }}/{{ date('Y') }}" required placeholder="Nomor SPS" style="width:140px;">
                                <button class="btn btn-navy btn-sm" type="submit">⬇ Cetak Word</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="empty">Belum ada transaksi realisasi.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
