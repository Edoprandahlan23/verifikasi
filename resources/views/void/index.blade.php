@extends('layouts.app')

@section('title', 'Validasi Void RKAKL')

@section('content')
@php $rupiah = fn ($n) => 'Rp '.number_format((float) $n, 0, ',', '.'); @endphp
<div class="page-head">
    <div>
        <h2 class="h2">Validasi Void Pos RKAKL</h2>
        <p class="muted">Setelah disetujui, pos anggaran berstatus <b>Sukses Void</b> dan menjadi arsip tetap.</p>
    </div>
</div>

<div class="kpi-grid" style="margin-bottom:14px;">
    <div class="kpi-card" data-reveal>
        <div class="kpi-top"><span class="kpi-label">Jumlah Void Proses</span></div>
        <div class="kpi-val">{{ $jumlahVoidProses ?? $menunggu->count() }}</div>
        <div class="kpi-foot"><span>Menunggu validasi PPK</span></div>
    </div>
    <div class="kpi-card" data-reveal>
        <div class="kpi-top"><span class="kpi-label">Nilai Void Proses</span></div>
        <div class="kpi-val" style="font-size:22px;font-variant-numeric:tabular-nums;">{{ $rupiah($nilaiVoidProses ?? 0) }}</div>
        <div class="kpi-foot"><span>Total pagu yang diajukan void</span></div>
    </div>
    <div class="kpi-card" data-reveal>
        <div class="kpi-top"><span class="kpi-label">Selesai</span></div>
        <div class="kpi-val">{{ $jumlahSelesai ?? 0 }}</div>
        <div class="kpi-foot"><span>Berstatus Sukses Void</span></div>
    </div>
</div>

<div class="card">
    <h3 class="card-title">Menunggu Validasi ({{ $menunggu->count() }})</h3>
    @forelse ($menunggu as $ro)
        <div class="void-item">
            <div class="void-item-head">
                <span class="badge">{{ $ro->levelLabel() }}</span>
                <b>{{ $ro->kodeLengkap() }} &middot; {{ $ro->nama }}</b>
                <span class="muted">({{ $rupiah($ro->paguEfektif()) }})</span>
            </div>
            <p class="void-item-reason">Alasan dihapus: “{{ $ro->alasan_void }}”</p>
            <form method="POST" action="{{ route('void.proses', $ro) }}">
                @csrf
                <div class="field">
                    <label class="lbl" for="alasan{{ $ro->id }}">Alasan (wajib bila menolak)</label>
                    <input class="in @error('alasan') is-invalid @enderror" id="alasan{{ $ro->id }}" name="alasan" maxlength="500">
                </div>
                <div class="decide decide-tight">
                    <button class="btn btn-navy" type="submit" name="keputusan" value="setuju">✓ Setujui Void</button>
                    <button class="btn btn-danger" type="submit" name="keputusan" value="tolak">✗ Tolak</button>
                </div>
            </form>
        </div>
    @empty
        <div class="empty">Tidak ada permintaan void yang menunggu.</div>
    @endforelse
</div>

<div class="card">
    <h3 class="card-title">Keputusan Terakhir</h3>
    <div class="table-wrap">
        <table class="tbl">
            <thead><tr><th>Pos RKAKL / MAK</th><th>Hasil</th><th>Tanggal</th><th>Keterangan</th></tr></thead>
            <tbody>
                @forelse ($riwayat as $ro)
                    <tr>
                        <td><span class="badge mr-4">{{ $ro->levelLabel() }}</span> {{ $ro->kodeLengkap() }} &middot; {{ $ro->nama }}</td>
                        <td><span class="badge {{ $ro->status === 'void' ? 'tolak' : 'selesai' }}">{{ $ro->status === 'void' ? 'Void disetujui' : 'Void ditolak' }}</span></td>
                        <td>{{ $ro->void_divalidasi_at?->format('d/m/Y H:i') }}</td>
                        <td>{{ $ro->alasan_tolak_void ?: $ro->alasan_void }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="empty">Belum ada keputusan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
