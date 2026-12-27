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
@endphp

<div class="page-head">
    <div>
        <h2 class="h2">Dashboard Manajer Anggaran</h2>
        <p class="muted">{{ \Carbon\Carbon::now()->locale('id')->translatedFormat('l, d F Y') }} &middot; Ringkasan pagu RKAKL, komitmen paket, dan realisasi anggaran</p>
    </div>
    <div class="page-actions">
        <a class="btn btn-outline" href="{{ route('rkakl.index') }}">Kelola RKAKL</a>
        <a class="btn btn-navy" href="{{ route('revisi.create') }}">+ Revisi Anggaran</a>
    </div>
</div>

@if ($voidMenunggu > 0)
    <div class="note-box">{{ $voidMenunggu }} permintaan void pos RKAKL sedang menunggu validasi PPK.</div>
@endif

<div class="kpi-grid">
    <div class="kpi-card kpi-hero" data-reveal>
        <div class="kpi-top">
            <span class="kpi-label">Total Pagu RKAKL</span>
        </div>
        <div class="kpi-val">Rp {{ number_format($totalPagu, 0, ',', '.') }}</div>
        <div class="kpi-foot">
            <span>{{ $roAktif }} Akun / MAK aktif</span>
            <a href="{{ route('rkakl.index') }}">Lihat RKAKL &rarr;</a>
        </div>
    </div>

    <div class="kpi-card" data-reveal>
        <div class="kpi-top">
            <span class="kpi-label">Komitmen Paket</span>
        </div>
        <div class="kpi-val">Rp {{ number_format($totalPaket, 0, ',', '.') }}</div>
        <div class="kpi-foot">
            <span><span class="kpi-pct kpi-pct-info">{{ $persenKomitmen }}%</span> dari total pagu</span>
            <span>{{ $revisi }} revisi tercatat</span>
        </div>
    </div>

    <div class="kpi-card" data-reveal>
        <div class="kpi-top">
            <span class="kpi-label">Proses Verifikasi</span>
        </div>
        <div class="kpi-val">Rp {{ number_format($prosesRealisasi, 0, ',', '.') }}</div>
        <div class="kpi-foot">
            <span><span class="kpi-pct kpi-pct-warn">{{ $persenProses }}%</span> sedang diverifikasi</span>
        </div>
    </div>

    <div class="kpi-card" data-reveal>
        <div class="kpi-top">
            <span class="kpi-label">Realisasi Selesai</span>
        </div>
        <div class="kpi-val">Rp {{ number_format($totalRealisasi, 0, ',', '.') }}</div>
        <div class="kpi-foot">
            <span><span class="kpi-pct kpi-pct-ok">{{ $persenRealisasi }}%</span> terserap tuntas</span>
            <a href="{{ route('revisi.index') }}">Riwayat Revisi &rarr;</a>
        </div>
    </div>
</div>

<div class="bento-2">
    <div class="card" data-reveal>
        <div class="card-head">
            <div>
                <div class="card-title">Komposisi Serapan Pagu RKAKL</div>
                <p class="card-sub">Distribusi realisasi selesai, proses verifikasi, dan sisa pagu tersedia</p>
            </div>
        </div>

        <div class="chart-wrap">
            <div id="apexDonutAnggaran" style="width: 184px; min-height: 184px; flex: none;"></div>

            <div class="legend-list">
                <div class="legend-item" data-index="0">
                    <div class="legend-left"><span class="legend-dot legend-dot-ok"></span>Realisasi Selesai</div>
                    <div class="legend-val">Rp {{ number_format($totalRealisasi, 0, ',', '.') }}</div>
                </div>
                <div class="legend-item" data-index="1">
                    <div class="legend-left"><span class="legend-dot legend-dot-warn"></span>Dalam Proses Verifikasi</div>
                    <div class="legend-val">Rp {{ number_format($prosesRealisasi, 0, ',', '.') }}</div>
                </div>
                <div class="legend-item" data-index="2">
                    <div class="legend-left"><span class="legend-dot legend-dot-muted"></span>Sisa Pagu Bebas ({{ $persenSisa }}%)</div>
                    <div class="legend-val">Rp {{ number_format($sisaPagu, 0, ',', '.') }}</div>
                </div>
            </div>
        </div>
    </div>

    <div class="card" data-reveal>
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
                    <div class="prog-fill" style="width: 0%;" data-width="{{ $persenKomitmen }}%"></div>
                </div>
            </div>
            <div>
                <div class="prog-item-head">
                    <strong>Realisasi Tuntas</strong>
                    <span>{{ $persenRealisasi }}%</span>
                </div>
                <div class="prog-track">
                    <div class="prog-fill ok" style="width: 0%;" data-width="{{ $persenRealisasi }}%"></div>
                </div>
            </div>
        </div>

        <div class="quick-grid">
            <a class="quick-btn" href="{{ route('rkakl.index') }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 6h16M4 12h16M4 18h10"/></svg>
                <b>Manajemen RKAKL</b>
                <span>Tambah atau ubah pos RKAKL</span>
            </a>
            <a class="quick-btn" href="{{ route('revisi.create') }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z"/></svg>
                <b>Buat Revisi</b>
                <span>Catat perubahan pagu DIPA</span>
            </a>
        </div>
    </div>
</div>

<div class="card" data-reveal>
    <div class="card-head">
        <div>
            <div class="card-title">Monitoring Serapan per Akun / MAK</div>
            <p class="card-sub">Perbandingan Pagu DIPA, komitmen paket, realisasi selesai, dan sisa pagu tiap Akun aktif</p>
        </div>
        <a class="btn btn-outline btn-sm" href="{{ route('rkakl.index') }}">Kelola RKAKL</a>
    </div>
    <div class="table-wrap">
        <table class="tbl">
            <thead>
                <tr>
                    <th>Kode MAK &amp; Uraian</th>
                    <th class="r">Pagu DIPA</th>
                    <th class="r">Komitmen Paket</th>
                    <th class="r">Realisasi Selesai</th>
                    <th class="r">Sisa Pagu</th>
                    <th class="r">Serapan</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($serapanAkun ?? [] as $row)
                    <tr class="serapan-row{{ $loop->index >= 3 ? ' serapan-extra' : '' }}">
                        <td>
                            <a href="{{ route('rkakl.show', $row['id']) }}" class="nomor">{{ $row['kode'] }}</a>
                            <span class="table-sub">{{ $row['nama'] }}</span>
                        </td>
                        <td class="r">Rp {{ number_format($row['pagu'], 0, ',', '.') }}</td>
                        <td class="r">Rp {{ number_format($row['komitmen'], 0, ',', '.') }}</td>
                        <td class="r text-ok">Rp {{ number_format($row['realisasi'], 0, ',', '.') }}</td>
                        <td class="r">Rp {{ number_format($row['sisa'], 0, ',', '.') }}</td>
                        <td class="r"><span class="badge">{{ $row['persen'] }}%</span></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="empty">Belum ada Akun / MAK aktif.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if (count($serapanAkun ?? []) > 3)
        <div class="serapan-more">
            <button type="button" class="btn btn-outline btn-sm" id="serapanToggle" aria-expanded="false">
                Tampilkan semua ({{ count($serapanAkun) }} Akun)
            </button>
        </div>
    @endif
</div>

@push('scripts')
<script>
(function () {
    const btn = document.getElementById('serapanToggle');
    if (!btn) return;
    btn.addEventListener('click', () => {
        const open = btn.getAttribute('aria-expanded') === 'true';
        document.querySelectorAll('.serapan-extra').forEach(tr => tr.classList.toggle('serapan-open', !open));
        btn.setAttribute('aria-expanded', open ? 'false' : 'true');
        btn.textContent = open ? 'Tampilkan semua ({{ count($serapanAkun ?? []) }} Akun)' : 'Tampilkan lebih sedikit';
    });
})();
</script>
<script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>
<script>
(function () {
    const bars = document.querySelectorAll('.prog-fill[data-width]');
    requestAnimationFrame(() => requestAnimationFrame(() => {
        bars.forEach(b => { b.style.width = b.dataset.width; });
    }));

    const el = document.getElementById('apexDonutAnggaran');
    if (!el || typeof ApexCharts === 'undefined') return;

    const totalPagu = {{ (float) $totalPagu }};
    const rawSeries = [{{ (float) $totalRealisasi }}, {{ (float) $prosesRealisasi }}, {{ (float) $sisaPagu }}];
    const hasData = rawSeries.some(v => v > 0);
    const fmtRp = new Intl.NumberFormat('id-ID');

    const chart = new ApexCharts(el, {
        series: hasData ? [0, 0, totalPagu || 1] : [0, 0, 1],
        labels: ['Realisasi Selesai', 'Dalam Proses Verifikasi', 'Sisa Pagu Bebas'],
        colors: ['#059669', '#D97706', '#CBD5E1'],
        chart: {
            type: 'donut',
            width: 184,
            height: 184,
            fontFamily: 'Plus Jakarta Sans, sans-serif',
            animations: {
                enabled: true,
                easing: 'easeinout',
                speed: 900,
                animateGradually: { enabled: true, delay: 120 },
                dynamicAnimation: { enabled: true, speed: 900 }
            }
        },
        stroke: { width: 2, colors: ['#ffffff'] },
        dataLabels: { enabled: false },
        legend: { show: false },
        plotOptions: {
            pie: {
                expandOnClick: false,
                donut: {
                    size: '70%',
                    labels: {
                        show: true,
                        name: {
                            show: true,
                            fontSize: '11.5px',
                            fontWeight: 600,
                            color: '#647096',
                            offsetY: 16
                        },
                        value: {
                            show: true,
                            fontSize: '20px',
                            fontWeight: 800,
                            color: '#151a3d',
                            offsetY: -18,
                            formatter: (val) => {
                                if (!hasData) return '0%';
                                const pct = totalPagu > 0 ? Math.round((Number(val) / totalPagu) * 1000) / 10 : 0;
                                return pct + '%';
                            }
                        },
                        total: {
                            show: true,
                            showAlways: true,
                            label: 'Terealisasi',
                            fontSize: '11.5px',
                            fontWeight: 600,
                            color: '#647096',
                            formatter: () => '{{ $persenRealisasi }}%'
                        }
                    }
                }
            }
        },
        tooltip: {
            enabled: hasData,
            y: {
                formatter: (val) => 'Rp ' + fmtRp.format(Math.round(val))
            }
        },
        states: {
            hover: { filter: { type: 'darken', value: 0.06 } },
            active: { filter: { type: 'none' } }
        }
    });

    chart.render().then(() => {
        if (hasData) {
            setTimeout(() => chart.updateSeries(rawSeries), 80);
        }
    });
})();
</script>
@endpush
@endsection
