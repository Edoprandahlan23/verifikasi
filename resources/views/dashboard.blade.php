@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
@php
    $user = auth()->user();
    $peranLabel = \App\Support\Peran::label($user->peran);
    $rupiah = fn ($n) => 'Rp '.number_format((float) $n, 0, ',', '.');
    $rupiahKompak = function ($n) {
        $n = (float) $n;
        if ($n >= 1000000000) return 'Rp '.number_format($n / 1000000000, 2, ',', '.').' M';
        if ($n >= 1000000) return 'Rp '.number_format($n / 1000000, 1, ',', '.').' Jt';
        return 'Rp '.number_format($n, 0, ',', '.');
    };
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
    <div class="page-actions">
        @if ($user->peran === 'staf_ppk')
            <a class="btn btn-outline" href="{{ route('paket.create') }}">+ Paket Pengadaan</a>
            <a class="btn btn-navy page-action-primary" href="{{ route('pengajuan.create') }}">+ Pengajuan Baru</a>
        @else
            <a class="btn btn-navy page-action-primary" href="{{ route('pengajuan.index') }}">Buka Lembar Verifikasi</a>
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

@if ($user->peran === 'staf_ppk' && ! empty($strukturAnggaran))
<div class="card" data-reveal style="margin-bottom:14px;">
    <div class="card-head" style="margin-bottom:10px;">
        <div>
            <div class="card-title">Struktur Anggaran — {{ strtoupper((string) config('verifikasi.divisi', 'Balai Harta Peninggalan Medan')) }}</div>
            <p class="card-sub">Pagu DIPA tahun berjalan per kelompok belanja (MAK)</p>
        </div>
    </div>
    <div class="struktur-tree">
        <div class="struktur-root">
            <div class="struktur-node is-root">
                <b>{{ $rupiah($strukturAnggaran['total']) }}</b>
                <span>Total Belanja Pengadaan</span>
            </div>
        </div>
        <div class="struktur-stem" aria-hidden="true"></div>
        <div class="struktur-children">
            <div class="struktur-node">
                <b>{{ $rupiah($strukturAnggaran['mak52']) }}</b>
                <span>Barang/Jasa (MAK:52)</span>
            </div>
            <div class="struktur-node">
                <b>{{ $rupiah($strukturAnggaran['mak53']) }}</b>
                <span>Modal (MAK:53)</span>
            </div>
            <div class="struktur-node">
                <b>{{ $rupiah($strukturAnggaran['mak57']) }}</b>
                <span>Bantuan Sosial (MAK:57)</span>
            </div>
            <div class="struktur-node">
                <b>{{ $rupiah($strukturAnggaran['mak56']) }}</b>
                <span>Hibah (MAK:56)</span>
            </div>
            <div class="struktur-node">
                <b>{{ $rupiah($strukturAnggaran['lainnya']) }}</b>
                <span>Lainnya (MAK:54,55,58)</span>
            </div>
        </div>
    </div>
</div>

<div class="kpi-grid">
    <div class="kpi-card kpi-hero" data-reveal>
        <div class="kpi-top"><span class="kpi-label">To Do List</span></div>
        <div class="kpi-val" data-count="{{ $proses }}">{{ $proses }}</div>
        <div class="kpi-foot">
            <span>Transaksi sedang diproses (target: 0)</span>
            <a class="btn btn-outline btn-sm" href="{{ route('pengajuan.index', ['status' => 'proses']) }}">Detail</a>
        </div>
    </div>
    <div class="kpi-card" data-reveal>
        <div class="kpi-top"><span class="kpi-label">Pencatatan Transaksi</span></div>
        <div class="kpi-val" data-count="{{ $selesai }}">{{ $selesai }}</div>
        <div class="kpi-foot">
            <span>Transaksi sudah diproses</span>
            <a class="btn btn-outline btn-sm" href="{{ route('pengajuan.index', ['status' => 'selesai']) }}">Detail</a>
        </div>
    </div>
    <div class="kpi-card" data-reveal>
        <div class="kpi-top"><span class="kpi-label">Nilai Realisasi</span></div>
        <div class="kpi-val" title="{{ $rupiah($nilaiSelesai ?? 0) }}"><span class="rp-full">{{ $rupiah($nilaiSelesai ?? 0) }}</span><span class="rp-compact">{{ $rupiahKompak($nilaiSelesai ?? 0) }}</span></div>
        <div class="kpi-foot">
            <span>Akumulasi realisasi tahun berjalan</span>
            <a href="{{ route('realisasi.index') }}">Realisasi &rarr;</a>
        </div>
    </div>
</div>
@else
<div class="kpi-grid">
    <div class="kpi-card kpi-hero" data-reveal>
        <div class="kpi-top">
            <span class="kpi-label">Data Proses / Transaksi Aktif</span>
        </div>
        <div class="kpi-val" data-count="{{ $proses }}">{{ $proses }}</div>
        <div class="kpi-foot">
            <span>Nilai Transaksi Aktif: <span class="kpi-pct kpi-pct-warn" title="{{ $rupiah($nilaiAktif ?? 0) }}"><span class="rp-full">{{ $rupiah($nilaiAktif ?? 0) }}</span><span class="rp-compact">{{ $rupiahKompak($nilaiAktif ?? 0) }}</span></span></span>
            <a href="{{ route('pengajuan.index') }}">Buka Antrean &rarr;</a>
        </div>
    </div>

    <div class="kpi-card" data-reveal>
        <div class="kpi-top">
            <span class="kpi-label">Data Selesai / Akumulasi Realisasi</span>
        </div>
        <div class="kpi-val" data-count="{{ $selesai }}">{{ $selesai }}</div>
        <div class="kpi-foot">
            <span>Total Realisasi: <span class="kpi-pct kpi-pct-ok" title="{{ $rupiah($nilaiSelesai ?? 0) }}"><span class="rp-full">{{ $rupiah($nilaiSelesai ?? 0) }}</span><span class="rp-compact">{{ $rupiahKompak($nilaiSelesai ?? 0) }}</span></span></span>
            <span><span class="kpi-pct kpi-pct-ok">{{ $persenTuntas }}%</span> selesai</span>
            @if (\App\Support\Peran::bolehLihatPengajuan($user->peran))
                <a href="{{ route('penyelesaian.index') }}">Buka Penyelesaian &rarr;</a>
            @endif
        </div>
    </div>

    <div class="kpi-card" data-reveal>
        <div class="kpi-top">
            <span class="kpi-label">Total Pagu DIPA (RKAKL)</span>
        </div>
        <div class="kpi-val" title="{{ $rupiah($totalPaguDipa ?? 0) }}"><span class="rp-full">{{ $rupiah($totalPaguDipa ?? 0) }}</span><span class="rp-compact">{{ $rupiahKompak($totalPaguDipa ?? 0) }}</span></div>
        <div class="kpi-foot">
            <span>Akumulasi otomatis dari Manajemen RKKL</span>
        </div>
    </div>
</div>
@endif

<div class="card" data-reveal>
    <div class="card-head">
        <div>
            <div class="card-title">Alur Verifikasi &amp; Pencairan Satker</div>
            <p class="card-sub">Posisi peran Anda dalam siklus persetujuan dokumen pertanggungjawaban</p>
        </div>
        <span class="badge tag-info">{{ $peranLabel }}</span>
    </div>

    <div class="steps-scroll-wrap">
    <div class="steps steps-mobile-scroll">
        @foreach ($alur as $idx => $step)
            @php $isMe = $user->peran === $step['peran']; @endphp
            <div class="step {{ $isMe ? 'now' : '' }}">
                <div class="dot">{{ $idx + 1 }}</div>
                <span>{{ $step['nama'] }}</span>
                <div class="sub-note">{{ $step['ket'] }}</div>
            </div>
        @endforeach
    </div>
    <span class="steps-scroll-hint" aria-hidden="true">Geser &rarr;</span>
    </div>
</div>

@if ($user->peran !== 'staf_ppk')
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
@endif
@endsection
