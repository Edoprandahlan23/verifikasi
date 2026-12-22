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
                        <td class="cell-stack">
                            <form method="POST" action="{{ route('administrasi.cetak', $p) }}" class="admin-print-form">
                                @csrf
                                <div>
                                    <label class="lbl-sm mob-only-lbl">Jenis Dokumen</label>
                                    <select class="in sm @error('jenis_dokumen') is-invalid @enderror" name="jenis_dokumen" required>
                                        <option value="BAHP">BAHP</option>
                                        <option value="BAST">BAST</option>
                                        <option value="BAP">BAP / Kuitansi</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="lbl-sm mob-only-lbl">Tanggal Dokumen</label>
                                    <input class="in sm @error('tanggal') is-invalid @enderror" type="date" name="tanggal" value="{{ date('Y-m-d') }}" required title="Tanggal Dokumen (mendukung backdate)">
                                </div>
                                <div class="admin-sps">
                                    <label class="lbl-sm mob-only-lbl">Nomor SPS</label>
                                    <input class="in sm @error('nomor_sps') is-invalid @enderror" type="text" name="nomor_sps" value="SPS-{{ $p->id }}/{{ date('Y') }}" maxlength="100" required placeholder="Nomor SPS">
                                </div>
                                <button class="btn btn-navy btn-sm admin-submit" type="submit">⬇ Cetak Word</button>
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
