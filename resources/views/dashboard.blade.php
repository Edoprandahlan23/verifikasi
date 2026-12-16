@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
@php
    $user = auth()->user();
    $peranLabel = \App\Support\Peran::label($user->peran);
    $rupiah = fn ($n) => 'Rp '.number_format((float) $n, 0, ',', '.');
    $admin = $tahapSaya === null;
    $totalSemua = $proses + $selesai;
    $persenTuntas = $totalSemua > 0 ? round(($selesai / $totalSemua) * 100, 1) : 0;
    $nominalAntrean = $antrean->sum('nominal');

    $alur = [
        ['peran' => 'staf_ppk', 'nama' => 'Staff PPK', 'ket' => 'Paket & Berkas PPK'],
        ['peran' => 'ppk', 'nama' => 'PPK', 'ket' => 'Validasi & SPP'],
        ['peran' => 'bendahara', 'nama' => 'Bendahara', 'ket' => 'Bayar & Berkas PPSPM'],
        ['peran' => 'ppspm', 'nama' => 'PPSPM', 'ket' => 'Pengujian & SPM'],
        ['peran' => 'selesai', 'nama' => 'Selesai', 'ket' => 'SP2D / Arsip Tuntas'],
    ];
@endphp

<div class="page-head">
    <div>
        <h2 class="h2">Dashboard {{ $peranLabel }}</h2>
        <p class="muted">{{ \Carbon\Carbon::now()->locale('id')->translatedFormat('l, d F Y') }} &middot; {{ $user->name }}</p>
    </div>
    <div style="display:flex; gap:8px; flex-wrap:wrap;">
        @if ($user->peran === 'staf_ppk')
            <a class="btn btn-outline" href="{{ route('paket.create') }}">+ Paket Pengadaan</a>
            <a class="btn btn-navy" href="{{ route('pengajuan.create') }}">+ Pengajuan Baru</a>
        @else
            <a class="btn btn-navy" href="{{ route('pengajuan.index') }}">Buka Lembar Verifikasi</a>
        @endif
    </div>
</div>

@if (($voidMenunggu ?? 0) > 0)
    <div class="note-box">
        Ada {{ $voidMenunggu }} permintaan void RO/KRO yang menunggu validasi Anda.
        <a href="{{ route('void.index') }}"><b>Buka Validasi Void</b></a>
    </div>
@endif

@if (! $admin && empty($user->ttd_path))
    <div class="note-box">
        Specimen tanda tangan Anda belum diunggah, sehingga kolom tanda tangan pada dokumen Word/Excel akan kosong.
        <a href="{{ route('profil.ttd') }}"><b>Unggah sekarang</b></a>
    </div>
@endif

<div class="kpi-grid">
    <div class="kpi-card" data-reveal>
        <div class="kpi-top">
            <span class="kpi-label">Data Proses / Transaksi Aktif</span>
            <div class="kpi-ico warn">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
            </div>
        </div>
        <div class="kpi-val warn" data-count="{{ $proses }}">{{ $proses }}</div>
        <div class="kpi-foot">
            <span>Nilai Transaksi Aktif: <span class="kpi-pct">{{ $rupiah($nilaiAktif ?? 0) }}</span></span>
            <a href="{{ route('pengajuan.index') }}">Buka Antrean &rarr;</a>
        </div>
    </div>

    <div class="kpi-card" data-reveal>
        <div class="kpi-top">
            <span class="kpi-label">Data Selesai / Akumulasi Realisasi</span>
            <div class="kpi-ico ok">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M20 6 9 17l-5-5"/></svg>
            </div>
        </div>
        <div class="kpi-val ok" data-count="{{ $selesai }}">{{ $selesai }}</div>
        <div class="kpi-foot">
            <span>Total Realisasi: <span class="kpi-pct">{{ $rupiah($nilaiSelesai ?? 0) }}</span></span>
            <span><span class="kpi-pct">{{ $persenTuntas }}%</span> selesai</span>
        </div>
    </div>

    <div class="kpi-card" data-reveal>
        <div class="kpi-top">
            <span class="kpi-label">Total Pagu DIPA (RKKL)</span>
            <div class="kpi-ico primary">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 10h18"/></svg>
            </div>
        </div>
        <div class="kpi-val">{{ $rupiah($totalPaguDipa ?? 0) }}</div>
        <div class="kpi-foot">
            <span>Akumulasi otomatis dari Manajemen RKKL</span>
        </div>
    </div>
</div>

<div class="card" data-reveal>
    <div class="card-head">
        <div>
            <div class="card-title">Alur Verifikasi &amp; Pencairan Satker</div>
            <p class="card-sub">Posisi peran Anda dalam siklus persetujuan dokumen pertanggungjawaban</p>
        </div>
        <span class="badge">{{ $peranLabel }}</span>
    </div>

    <div class="steps">
        @foreach ($alur as $idx => $step)
            @php $isMe = $user->peran === $step['peran']; @endphp
            <div class="step {{ $isMe ? 'now' : '' }}">
                <div class="dot">{{ $idx + 1 }}</div>
                <span>{{ $step['nama'] }}</span>
                <div style="font-size:11.5px; color: var(--text-muted); margin-top:2px;">{{ $step['ket'] }}</div>
            </div>
        @endforeach
    </div>
</div>

<div class="card" data-reveal>
    <div class="card-head">
        <div>
            <div class="card-title">{{ $admin ? 'Ringkasan Sistem' : 'Antrean Perlu Tindakan' }}</div>
            <p class="card-sub">{{ $admin ? 'Daftar pengajuan dikelola pada menu Lembar Verifikasi' : 'Pengajuan terbaru yang sedang berada di meja Anda' }}</p>
        </div>
        <a class="btn btn-outline btn-sm" href="{{ route('pengajuan.index') }}">Lihat Semua</a>
    </div>

    @if ($antrean->isEmpty())
        <div class="empty">
            {{ $admin ? 'Mode Admin hanya melihat ringkasan. Buka Lembar Verifikasi untuk melihat seluruh data.' : 'Tidak ada antrean pengajuan yang menunggu pemeriksaan Anda.' }}
        </div>
    @else
        <div class="table-wrap">
            <table class="tbl">
                <thead>
                    <tr>
                        <th>Nomor &amp; Uraian</th>
                        <th>Jenis</th>
                        <th>Nama Transaksi</th>
                        <th class="r">Nominal</th>
                        <th class="r">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($antrean->take(5) as $item)
                        <tr>
                            <td>
                                <div class="nomor">{{ $item->nomor }}</div>
                                @if ($item->judul)
                                    <div class="sub-note">{{ $item->judul }}</div>
                                @endif
                            </td>
                            <td>{{ $item->jenis->nama ?? '-' }}</td>
                            <td>{{ $item->uraian ? \Illuminate\Support\Str::limit($item->uraian, 70) : '-' }}</td>
                            <td class="r">{{ $rupiah($item->nominal) }}</td>
                            <td class="r">
                                <a class="btn btn-outline btn-sm" href="{{ route('pengajuan.show', $item) }}">Periksa</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
@endsection
