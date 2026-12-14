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
    <div class="kpi-card">
        <div class="kpi-top">
            <span class="kpi-label">{{ $admin ? 'Total Pengajuan Proses' : 'Antrean Menunggu Anda' }}</span>
            <div class="kpi-ico warn">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
            </div>
        </div>
        <div class="kpi-val warn">{{ $proses }}</div>
        <div class="kpi-foot">
            <span>{{ $admin ? 'Belum tuntas' : 'Perlu diperiksa sekarang' }}</span>
            <a href="{{ route('pengajuan.index') }}">Buka Antrean &rarr;</a>
        </div>
    </div>

    <div class="kpi-card">
        <div class="kpi-top">
            <span class="kpi-label">{{ $admin ? 'Pengajuan Tuntas' : 'Selesai Diproses' }}</span>
            <div class="kpi-ico ok">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M20 6 9 17l-5-5"/></svg>
            </div>
        </div>
        <div class="kpi-val ok">{{ $selesai }}</div>
        <div class="kpi-foot">
            <span>{{ $user->peran === 'ppspm' || $admin ? 'Tuntas seluruh tahap' : 'Sudah diteruskan ke tahap berikutnya' }}</span>
        </div>
    </div>

    <div class="kpi-card">
        <div class="kpi-top">
            <span class="kpi-label">{{ $admin ? 'Tingkat Penyelesaian' : 'Nilai Antrean Aktif' }}</span>
            <div class="kpi-ico primary">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 10h18"/></svg>
            </div>
        </div>
        <div class="kpi-val">{{ $admin ? $persenTuntas.'%' : $rupiah($nominalAntrean) }}</div>
        <div class="kpi-foot">
            <span>{{ $admin ? 'Rasio pengajuan tuntas' : 'Akumulasi nominal antrean Anda' }}</span>
            <span>{{ $persenTuntas }}% selesai</span>
        </div>
    </div>
</div>

<div class="card">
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

<div class="bento-2">
    <div class="card">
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
                            <th class="r">Nominal</th>
                            <th class="r">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($antrean->take(5) as $item)
                            <tr>
                                <td>
                                    <div class="nomor">{{ $item->nomor }}</div>
                                    <div class="sub-note">{{ $item->judul }}</div>
                                </td>
                                <td>{{ $item->jenis->nama ?? '-' }}</td>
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

    <div class="card">
        <div class="card-head">
            <div>
                <div class="card-title">Akses Cepat {{ $peranLabel }}</div>
                <p class="card-sub">Menu utama sesuai kewenangan peran Anda</p>
            </div>
        </div>

        <div class="quick-grid">
            @if ($user->peran === 'staf_ppk')
                <a class="quick-btn" href="{{ route('paket.index') }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 8 12 3 3 8l9 5z"/><path d="M3 8v8l9 5 9-5V8M12 13v8"/></svg>
                    <b>Paket Pengadaan</b>
                    <span>Kelola RUP, kontrak &amp; nomor dokumen</span>
                </a>
                <a class="quick-btn" href="{{ route('penyedia.index') }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg>
                    <b>Master Penyedia</b>
                    <span>NPWP, status PKP &amp; rekening</span>
                </a>
                <a class="quick-btn" href="{{ route('realisasi.index') }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 6 9 17l-5-5"/></svg>
                    <b>Realisasi Pengadaan</b>
                    <span>Input &amp; pantau realisasi paket</span>
                </a>
            @elseif ($user->peran === 'ppk')
                <a class="quick-btn" href="{{ route('pengajuan.index') }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z"/><path d="M14 3v5h5"/></svg>
                    <b>Lembar Verifikasi</b>
                    <span>Periksa &amp; setujui berkas PPK</span>
                </a>
                <a class="quick-btn" href="{{ route('void.index') }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9"/><path d="m8 8 8 8M16 8l-8 8"/></svg>
                    <b>Validasi Void RO/KRO</b>
                    <span>Setujui atau tolak usulan void</span>
                </a>
            @elseif ($user->peran === 'bendahara')
                <a class="quick-btn" href="{{ route('pembayaran.index') }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9"/><path d="M12 7v10"/></svg>
                    <b>Pembayaran Paket</b>
                    <span>Pantau jalur LS &amp; UP/GU</span>
                </a>
                <a class="quick-btn" href="{{ route('pengajuan.index') }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z"/></svg>
                    <b>Lembar Verifikasi</b>
                    <span>Unggah bukti lembar PPSPM</span>
                </a>
            @else
                <a class="quick-btn" href="{{ route('pengajuan.index') }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z"/></svg>
                    <b>Lembar Verifikasi</b>
                    <span>Tinjau seluruh pengajuan</span>
                </a>
            @endif

            <a class="quick-btn" href="{{ route('profil.ttd') }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 17c3-6 5-9 6-9s0 6 2 6 3-4 4-4 1 3 3 3"/><path d="M3 21h18"/></svg>
                <b>Tanda Tangan Saya</b>
                <span>Kelola specimen TTD dokumen</span>
            </a>
        </div>
    </div>
</div>
@endsection
