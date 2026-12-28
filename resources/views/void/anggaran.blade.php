@extends('layouts.app')

@section('title', 'Void Akun/MAK')

@section('content')
@php $rupiah = fn ($n) => 'Rp '.number_format((float) $n, 0, ',', '.'); @endphp

<div class="page-head">
    <div>
        <h2 class="h2">Void Akun / MAK</h2>
        <p class="muted">Daftar Akun/MAK yang akan dihapus dari Revisi Anggaran berjalan. Klik <b>Proses</b> untuk mengisi alasan dan meneruskan ke validasi PPK.</p>
    </div>
</div>

<div class="kpi-grid" style="margin-bottom:14px;">
    <div class="kpi-card" data-reveal>
        <div class="kpi-top"><span class="kpi-label">Jumlah Void Proses</span></div>
        <div class="kpi-val">{{ $jumlahVoidProses ?? 0 }}</div>
        <div class="kpi-foot"><span>Akun/MAK sedang diproses void</span></div>
    </div>
    <div class="kpi-card" data-reveal>
        <div class="kpi-top"><span class="kpi-label">Nilai Void Proses</span></div>
        <div class="kpi-val" style="font-size:22px;font-variant-numeric:tabular-nums;">{{ $rupiah($nilaiVoidProses ?? 0) }}</div>
        <div class="kpi-foot"><span>Total pagu yang diproses void</span></div>
    </div>
    <div class="kpi-card" data-reveal>
        <div class="kpi-top"><span class="kpi-label">Selesai</span></div>
        <div class="kpi-val">{{ $jumlahSelesai ?? 0 }}</div>
        <div class="kpi-foot"><span>Telah divalidasi PPK (Sukses Void)</span></div>
    </div>
</div>

<div class="card" data-reveal style="margin-bottom:14px;">
    <h3 class="card-title">Antrean Void dari Revisi ({{ $draft->count() }})</h3>
    <div class="table-wrap">
        <table class="tbl">
            <thead>
                <tr>
                    <th>Revisi</th>
                    <th>Akun / MAK</th>
                    <th class="r">Nominal</th>
                    <th>Tanggal</th>
                    <th class="r">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($draft as $ro)
                    <tr>
                        <td class="nomor">{{ $ro->voidRevisi ? 'Revisi ke-'.$ro->voidRevisi->nomor_revisi : '-' }}</td>
                        <td><b>{{ $ro->kodeLengkap() }}</b> &middot; {{ $ro->nama }}</td>
                        <td class="r" style="font-variant-numeric:tabular-nums;">{{ $rupiah($ro->void_nominal ?? $ro->paguEfektif()) }}</td>
                        <td>{{ $ro->updated_at?->format('d/m/Y') }}</td>
                        <td class="r">
                            <button type="button" class="btn btn-navy btn-sm"
                                onclick="bukaModalProsesVoid({{ $ro->id }}, '{{ e($ro->kodeLengkap()) }}', '{{ e($ro->nama) }}', '{{ $rupiah($ro->void_nominal ?? $ro->paguEfektif()) }}')">
                                Proses
                            </button>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="empty">Tidak ada Akun/MAK menunggu proses void.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@if ($menungguPpk->isNotEmpty())
<div class="card" data-reveal style="margin-bottom:14px;">
    <h3 class="card-title">Menunggu Validasi PPK ({{ $menungguPpk->count() }})</h3>
    <div class="table-wrap">
        <table class="tbl">
            <thead><tr><th>Revisi</th><th>Akun / MAK</th><th class="r">Nominal</th><th>Alasan</th><th>Status</th></tr></thead>
            <tbody>
                @foreach ($menungguPpk as $ro)
                    <tr>
                        <td class="nomor">{{ $ro->voidRevisi ? 'Revisi ke-'.$ro->voidRevisi->nomor_revisi : '-' }}</td>
                        <td><b>{{ $ro->kodeLengkap() }}</b> &middot; {{ $ro->nama }}</td>
                        <td class="r" style="font-variant-numeric:tabular-nums;">{{ $rupiah($ro->void_nominal ?? $ro->paguEfektif()) }}</td>
                        <td>{{ $ro->alasan_void ?: '-' }}</td>
                        <td><span class="badge dikembalikan">Menunggu PPK</span></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endif

<div class="card" data-reveal>
    <h3 class="card-title">Arsip Sukses Void</h3>
    <div class="table-wrap">
        <table class="tbl">
            <thead><tr><th>Revisi</th><th>Akun / MAK</th><th class="r">Nominal</th><th>Tanggal Validasi</th><th>Status</th></tr></thead>
            <tbody>
                @forelse ($selesai as $ro)
                    <tr>
                        <td class="nomor">{{ $ro->voidRevisi ? 'Revisi ke-'.$ro->voidRevisi->nomor_revisi : '-' }}</td>
                        <td><b>{{ $ro->kodeLengkap() }}</b> &middot; {{ $ro->nama }}</td>
                        <td class="r" style="font-variant-numeric:tabular-nums;">{{ $rupiah($ro->void_nominal ?? $ro->paguEfektif()) }}</td>
                        <td>{{ $ro->void_divalidasi_at?->format('d/m/Y H:i') }}</td>
                        <td><span class="badge tolak">Sukses Void</span></td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="empty">Belum ada arsip void.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div id="modalProsesVoid" class="modal-backdrop rkakl-modal" role="dialog" aria-modal="true" style="display:none;">
    <div class="modal-dialog card" style="max-width:480px;width:100%;margin:0;">
        <div class="modal-head" style="padding:0 0 10px;display:flex;justify-content:space-between;align-items:center;">
            <h3 class="card-title" style="margin:0;">Proses Void Akun / MAK</h3>
            <button type="button" class="btn btn-outline btn-sm" onclick="document.getElementById('modalProsesVoid').style.display='none';">&times;</button>
        </div>
        <form method="POST" id="formProsesVoid" action="">
            @csrf
            <div class="modal-body" style="padding:0 0 14px;">
                <p id="pv-info" style="font-size:13.5px;margin:0 0 12px;"></p>
                <div class="field">
                    <label class="lbl" for="pv-alasan">Alasan dilakukan Void</label>
                    <textarea class="in" id="pv-alasan" name="alasan" rows="3" maxlength="500" placeholder="Jelaskan alasan penghapusan Akun/MAK..." required></textarea>
                </div>
            </div>
            <div class="modal-foot" style="display:flex;gap:8px;justify-content:flex-end;padding:0;">
                <button type="button" class="btn btn-outline" onclick="document.getElementById('modalProsesVoid').style.display='none';">Batal</button>
                <button type="submit" class="btn btn-danger">Void</button>
            </div>
        </form>
    </div>
</div>

<script>
function bukaModalProsesVoid(id, kode, nama, nominal) {
    document.getElementById('formProsesVoid').action = '{{ url("/void-akun") }}/' + id + '/proses';
    document.getElementById('pv-info').innerHTML = '<b>' + kode + '</b> &middot; ' + nama + '<br><span class="muted">Nominal: ' + nominal + '</span>';
    document.getElementById('pv-alasan').value = '';
    document.getElementById('modalProsesVoid').style.display = 'flex';
}
</script>
@endsection
