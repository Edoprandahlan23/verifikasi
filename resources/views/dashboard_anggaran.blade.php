@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
@php
    $user = auth()->user();
    $persenKomitmen = $totalPagu > 0 ? min(100, round(($totalPaket / $totalPagu) * 100, 1)) : 0;
    $persenRealisasi = $totalPagu > 0 ? min(100, round(($totalRealisasi / $totalPagu) * 100, 1)) : 0;
    $persenProses = $totalPagu > 0 ? min(100, round(($prosesRealisasi / $totalPagu) * 100, 1)) : 0;
    $sisaPagu = max(0, $totalPagu - $totalRealisasi - $prosesRealisasi);
    $persenSisa = max(0, round(100 - $persenRealisasi - $persenProses, 1));

    // Donut SVG circumference (r = 56 -> C = 2 * pi * 56 = 351.86)
    $c = 351.86;
    $lenRealisasi = ($persenRealisasi / 100) * $c;
    $lenProses = ($persenProses / 100) * $c;
    $offProses = -$lenRealisasi;
@endphp

<div class="page-head">
    <div>
        <h2 class="h2">Dashboard Manajer Anggaran</h2>
        <p class="muted">{{ \Carbon\Carbon::now()->locale('id')->translatedFormat('l, d F Y') }} &middot; Ringkasan pagu RKAKL, komitmen paket, dan realisasi anggaran</p>
    </div>
    <div style="display:flex; gap:8px; flex-wrap:wrap;">
        <a class="btn btn-outline" href="{{ route('rkakl.index') }}">Kelola RKAKL</a>
        <a class="btn btn-navy" href="{{ route('revisi.create') }}">+ Revisi Anggaran</a>
    </div>
</div>

@if (empty($user->ttd_path))
    <div class="note-box">
        Specimen tanda tangan Anda belum diunggah. <a href="{{ route('profil.ttd') }}"><b>Unggah sekarang</b></a>
    </div>
@endif

@if ($voidMenunggu > 0)
    <div class="note-box">{{ $voidMenunggu }} permintaan void RO/KRO sedang menunggu validasi PPK.</div>
@endif

<div class="kpi-grid">
    <div class="kpi-card">
        <div class="kpi-top">
            <span class="kpi-label">Total Pagu RKAKL</span>
            <div class="kpi-ico primary">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 10h18"/></svg>
            </div>
        </div>
        <div class="kpi-val">Rp {{ number_format($totalPagu, 0, ',', '.') }}</div>
        <div class="kpi-foot">
            <span>{{ $roAktif }} RO/KRO aktif</span>
            <a href="{{ route('rkakl.index') }}">Lihat RKAKL &rarr;</a>
        </div>
    </div>

    <div class="kpi-card">
        <div class="kpi-top">
            <span class="kpi-label">Komitmen Paket</span>
            <div class="kpi-ico">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 8 12 3 3 8l9 5z"/><path d="M3 8v8l9 5 9-5V8M12 13v8"/></svg>
            </div>
        </div>
        <div class="kpi-val">Rp {{ number_format($totalPaket, 0, ',', '.') }}</div>
        <div class="kpi-foot">
            <span>{{ $persenKomitmen }}% dari total pagu</span>
            <span>{{ $revisi }} revisi tercatat</span>
        </div>
    </div>

    <div class="kpi-card">
        <div class="kpi-top">
            <span class="kpi-label">Proses Verifikasi</span>
            <div class="kpi-ico warn">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
            </div>
        </div>
        <div class="kpi-val warn">Rp {{ number_format($prosesRealisasi, 0, ',', '.') }}</div>
        <div class="kpi-foot">
            <span>{{ $persenProses }}% sedang diverifikasi</span>
            <span>PPK / Bendahara / PPSPM</span>
        </div>
    </div>

    <div class="kpi-card">
        <div class="kpi-top">
            <span class="kpi-label">Realisasi Selesai</span>
            <div class="kpi-ico ok">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M20 6 9 17l-5-5"/></svg>
            </div>
        </div>
        <div class="kpi-val ok">Rp {{ number_format($totalRealisasi, 0, ',', '.') }}</div>
        <div class="kpi-foot">
            <span>{{ $persenRealisasi }}% terserap tuntas</span>
            <a href="{{ route('revisi.index') }}">Riwayat Revisi &rarr;</a>
        </div>
    </div>
</div>

<div class="bento-2">
    <div class="card">
        <div class="card-head">
            <div>
                <div class="card-title">Komposisi Serapan Pagu RKAKL</div>
                <p class="card-sub">Distribusi realisasi selesai, proses verifikasi, dan sisa pagu tersedia</p>
            </div>
        </div>

        <div class="chart-wrap">
            <div class="donut-box">
                <svg viewBox="0 0 140 140" width="148" height="148" style="transform: rotate(-90deg);">
                    <circle cx="70" cy="70" r="56" fill="none" stroke="#E2E8F0" stroke-width="16"/>
                    @if ($persenRealisasi > 0)
                        <circle cx="70" cy="70" r="56" fill="none" stroke="#059669" stroke-width="16"
                            stroke-dasharray="{{ $lenRealisasi }} {{ $c }}" stroke-linecap="butt"/>
                    @endif
                    @if ($persenProses > 0)
                        <circle cx="70" cy="70" r="56" fill="none" stroke="#D97706" stroke-width="16"
                            stroke-dasharray="{{ $lenProses }} {{ $c }}" stroke-dashoffset="{{ $offProses }}" stroke-linecap="butt"/>
                    @endif
                </svg>
                <div class="donut-center">
                    <b>{{ $persenRealisasi }}%</b>
                    <span>Terealisasi</span>
                </div>
            </div>

            <div class="legend-list">
                <div class="legend-item">
                    <div class="legend-left"><span class="legend-dot" style="background:#059669;"></span>Realisasi Selesai</div>
                    <div class="legend-val">Rp {{ number_format($totalRealisasi, 0, ',', '.') }}</div>
                </div>
                <div class="legend-item">
                    <div class="legend-left"><span class="legend-dot" style="background:#D97706;"></span>Dalam Proses Verifikasi</div>
                    <div class="legend-val">Rp {{ number_format($prosesRealisasi, 0, ',', '.') }}</div>
                </div>
                <div class="legend-item">
                    <div class="legend-left"><span class="legend-dot" style="background:#CBD5E1;"></span>Sisa Pagu Bebas ({{ $persenSisa }}%)</div>
                    <div class="legend-val">Rp {{ number_format($sisaPagu, 0, ',', '.') }}</div>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-head">
            <div>
                <div class="card-title">Progres &amp; Aksi Cepat</div>
                <p class="card-sub">Indikator serapan terhadap pagu aktif</p>
            </div>
        </div>

        <div class="prog-list" style="margin-bottom: 20px;">
            <div>
                <div class="prog-item-head">
                    <strong>Komitmen Paket</strong>
                    <span>{{ $persenKomitmen }}%</span>
                </div>
                <div class="prog-track">
                    <div class="prog-fill" style="width: {{ $persenKomitmen }}%;"></div>
                </div>
            </div>
            <div>
                <div class="prog-item-head">
                    <strong>Realisasi Tuntas</strong>
                    <span>{{ $persenRealisasi }}%</span>
                </div>
                <div class="prog-track">
                    <div class="prog-fill ok" style="width: {{ $persenRealisasi }}%;"></div>
                </div>
            </div>
        </div>

        <div class="quick-grid">
            <a class="quick-btn" href="{{ route('rkakl.index') }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 6h16M4 12h16M4 18h10"/></svg>
                <b>Manajemen RKAKL</b>
                <span>Tambah atau ubah pos RO/KRO</span>
            </a>
            <a class="quick-btn" href="{{ route('revisi.create') }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z"/></svg>
                <b>Buat Revisi</b>
                <span>Catat perubahan pagu DIPA</span>
            </a>
        </div>
    </div>
</div>
@endsection
