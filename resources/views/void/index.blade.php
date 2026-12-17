@extends('layouts.app')

@section('title', 'Validasi Void RKAKL')

@section('content')
@php $rupiah = fn ($n) => 'Rp '.number_format((float) $n, 0, ',', '.'); @endphp
<div class="page-head">
    <div>
        <h2 class="h2">Validasi Void Pos RKAKL</h2>
        <p class="muted">Setelah disetujui, pos anggaran tidak dapat dipakai untuk transaksi baru dan tidak tampil pada Pembayaran Bendahara.</p>
    </div>
</div>

<div class="card">
    <h3 class="card-title">Menunggu Validasi ({{ $menunggu->count() }})</h3>
    @forelse ($menunggu as $ro)
        <div style="border:1px solid var(--line);border-radius:14px;padding:16px;margin-bottom:14px">
            <span class="badge" style="margin-right:6px;">{{ $ro->levelLabel() }}</span>
            <b>{{ $ro->kodeLengkap() }} &middot; {{ $ro->nama }}</b> <span class="muted">({{ $rupiah($ro->paguEfektif()) }})</span>
            <p style="margin:8px 0">Alasan dihapus: “{{ $ro->alasan_void }}”</p>
            <form method="POST" action="{{ route('void.proses', $ro) }}">
                @csrf
                <div class="field">
                    <label class="lbl" for="alasan{{ $ro->id }}">Alasan (wajib bila menolak)</label>
                    <input class="in" id="alasan{{ $ro->id }}" name="alasan" maxlength="500">
                </div>
                <div class="decide" style="margin-top:0">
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
                        <td><span class="badge" style="margin-right:4px;">{{ $ro->levelLabel() }}</span> {{ $ro->kodeLengkap() }} &middot; {{ $ro->nama }}</td>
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
