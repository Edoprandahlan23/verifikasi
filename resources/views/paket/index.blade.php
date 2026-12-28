@extends('layouts.app')

@section('title', 'Paket Pengadaan (RUP)')

@section('content')
@php
    $rupiah = fn ($n) => 'Rp '.number_format((float) $n, 0, ',', '.');
    $bolehUbah = auth()->user()->peran === 'staf_ppk';
    $detailMap = [];
    foreach ($items as $p) {
        $detailMap[$p->id] = [
            'id' => $p->id,
            'kode_rup' => $p->kode_rup,
            'nama' => $p->nama,
            'akun' => ($p->roKro?->kode ?? '').' · '.($p->roKro?->nama ?? ''),
            'pagu' => $rupiah($p->totalPagu()),
            'jenis' => $p->jenis_pengadaan,
            'metode' => $p->dikecualikan ? 'Dikecualikan' : $p->metode_pemilihan,
            'waktu' => $p->waktu_pelaksanaan,
            'tgl_susun' => $p->created_at?->locale('id')->translatedFormat('d F Y H:i') ?? '-',
            'realisasi' => $rupiah($p->nilaiRealisasi()),
            'pdf_url' => route('paket.pdf', $p),
            'detils' => $p->detils->map(fn ($d) => [
                'kode' => $d->roKro?->kode ?? '',
                'uraian' => $d->uraian,
                'pagu' => $rupiah($d->pivot->pagu_alokasi ?? $d->jumlah),
            ])->values()->all(),
            'logs' => $p->logs->map(fn ($l) => [
                'waktu' => $l->created_at?->format('d/m/Y H:i') ?? '-',
                'ringkasan' => $l->ringkasan,
                'oleh' => $l->user?->name ?? 'Sistem',
            ])->values()->all(),
        ];
    }
@endphp
<div class="page-head">
    <div>
        <h2 class="h2">Paket Pengadaan (RUP)</h2>
        <p class="muted">Daftar paket pengadaan yang telah diumumkan. Klik <b>Nama Paket</b> untuk melihat detail RUP, histori, realisasi, dan cetak PDF.</p>
    </div>
    @if ($bolehUbah)
        <a class="btn btn-gold" href="{{ route('paket.create') }}">+ Tambah Paket</a>
    @endif
</div>

<div class="stats">
    <div class="stat">
        <small>Jumlah Paket Pengadaan</small>
        <div class="num">{{ $jumlah }}</div>
        <div class="cap">Paket tercatat</div>
    </div>
    <div class="stat">
        <small>Total Nilai Paket Pengadaan</small>
        <div class="num">{{ $rupiah($total) }}</div>
        <div class="cap">Jumlah pagu seluruh paket</div>
    </div>
</div>

<div class="card" data-reveal>
    <div class="table-wrap">
        <table class="tbl">
            <thead>
                <tr>
                    <th>Kode RUP</th>
                    <th>Nama Paket</th>
                    <th>Akun/MAK</th>
                    <th class="r">Pagu</th>
                    <th>Jenis Pengadaan</th>
                    <th>Metode Pengadaan</th>
                    <th class="c">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($items as $p)
                    <tr>
                        <td class="nomor">{{ $p->kode_rup }}</td>
                        <td>
                            <span style="font-weight:600;color:var(--text-primary);">{{ $p->nama }}</span>
                        </td>
                        <td>
                            <span title="{{ $p->roKro?->kodeLengkap() }}">{{ $p->roKro?->kode ?? '-' }}</span>
                            @if ($p->roKro && ! $p->roKro->aktif())
                                <br><span class="badge {{ $p->roKro->status === 'void' ? 'tolak' : 'dikembalikan' }}">{{ $p->roKro->statusLabel() }}</span>
                            @endif
                        </td>
                        <td class="r" style="font-variant-numeric:tabular-nums;font-weight:600;">{{ $rupiah($p->totalPagu()) }}</td>
                        <td>{{ $p->jenis_pengadaan }}</td>
                        <td>{{ $p->dikecualikan ? 'Dikecualikan' : $p->metode_pemilihan }}</td>
                        <td class="c">
                            <div class="row-actions">
                                <button type="button" class="btn btn-navy btn-sm" onclick="bukaDetailRup({{ $p->id }})">Detail</button>
                                @if ($bolehUbah)
                                    <a class="btn btn-outline btn-sm" href="{{ route('paket.edit', $p) }}">Edit</a>
                                    <form method="POST" action="{{ route('paket.destroy', $p) }}" data-confirm="Hapus paket pengadaan ini?">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-danger btn-sm" type="submit">Hapus</button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="empty">Belum ada paket. Klik “Tambah Paket”.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div id="modalDetailRup" class="modal-backdrop rkakl-modal" role="dialog" aria-modal="true" style="display:none;">
    <div class="modal-dialog card" style="max-width:640px;width:100%;margin:0;max-height:88vh;overflow-y:auto;">
        <div class="modal-head" style="padding:0 0 10px;display:flex;justify-content:space-between;align-items:center;">
            <h3 class="card-title" style="margin:0;">Detail Paket Pengadaan (RUP)</h3>
            <button type="button" class="btn btn-outline btn-sm" onclick="document.getElementById('modalDetailRup').style.display='none';">&times;</button>
        </div>
        <div class="modal-body" style="padding:0 0 14px;" id="rupModalBody"></div>
        <div class="modal-foot" style="display:flex;gap:8px;justify-content:flex-end;padding:0;">
            <a id="rupPrintBtn" class="btn btn-navy" href="#" target="_blank">Print (PDF)</a>
            <button type="button" class="btn btn-outline" onclick="document.getElementById('modalDetailRup').style.display='none';">Tutup</button>
        </div>
    </div>
</div>

<script>
var rupMap = @json($detailMap);
function bukaDetailRup(id) {
    var d = rupMap[id];
    if (!d) return;
    var detHtml = '';
    if (d.detils && d.detils.length) {
        detHtml = '<div style="margin-top:12px;"><b>Rincian Anggaran / Detail Akun Belanja</b><table class="tbl" style="margin-top:6px;"><tbody>'
            + d.detils.map(function (x) {
                return '<tr><td class="nomor" style="width:80px;">' + x.kode + '</td><td>' + x.uraian + '</td><td class="r" style="font-variant-numeric:tabular-nums;">' + x.pagu + '</td></tr>';
            }).join('')
            + '</tbody></table></div>';
    }
    var logHtml = '';
    if (d.logs && d.logs.length) {
        logHtml = '<ul style="margin:6px 0 0 16px;padding:0;font-size:12.5px;">'
            + d.logs.map(function (l) { return '<li><b>' + l.waktu + '</b> (' + l.oleh + '): ' + l.ringkasan + '</li>'; }).join('')
            + '</ul>';
    } else {
        logHtml = '<span class="muted" style="font-size:12.5px;">-</span>';
    }
    document.getElementById('rupModalBody').innerHTML =
        '<table class="tbl" style="margin:0;"><tbody>'
        + '<tr><th style="width:190px;">Tanggal Penyusunan Paket</th><td>' + d.tgl_susun + '</td></tr>'
        + '<tr><th>Kode RUP</th><td class="nomor">' + d.kode_rup + '</td></tr>'
        + '<tr><th>Nama Paket</th><td><b>' + d.nama + '</b></td></tr>'
        + '<tr><th>Akun / MAK</th><td>' + d.akun + '</td></tr>'
        + '<tr><th>Pagu Paket</th><td><b>' + d.pagu + '</b></td></tr>'
        + '<tr><th>Jenis Pengadaan</th><td>' + d.jenis + '</td></tr>'
        + '<tr><th>Metode Pengadaan</th><td>' + d.metode + '</td></tr>'
        + '<tr><th>Waktu Pelaksanaan</th><td>' + d.waktu + '</td></tr>'
        + '<tr><th>Nilai Realisasi (Terkunci)</th><td><input class="in" type="text" readonly value="' + d.realisasi + '" style="max-width:220px;font-weight:700;"></td></tr>'
        + '<tr><th>History Paket</th><td>' + logHtml + '</td></tr>'
        + '</tbody></table>'
        + detHtml;
    document.getElementById('rupPrintBtn').href = d.pdf_url;
    document.getElementById('modalDetailRup').style.display = 'flex';
}
</script>
@endsection
