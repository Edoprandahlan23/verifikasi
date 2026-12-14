<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Beranda') · IFPAS</title>
    <link rel="icon" type="image/png" href="{{ asset('images/favicon-circle.png') }}">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
@php
    $user = auth()->user();
    $peranLabel = \App\Support\Peran::label($user->peran);
    $tanggal = \Carbon\Carbon::now()->locale('id')->translatedFormat('l, d F Y');
@endphp

<div class="overlay" id="overlay"></div>

<aside class="sidebar" id="sidebar">
    <div class="brand">
        <img src="{{ asset('images/logo-pengayoman-mark.png') }}" alt="Pengayoman">
        <div>
            <b>IFPAS</b>
            <small>Pertanggungjawaban</small>
        </div>
    </div>

    @php
        $ik = [
            'home' => '<path d="M3 11.5 12 4l9 7.5V20a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z" fill="currentColor"/>',
            'doc' => '<path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z"/><path d="M14 3v5h5M9 13h6M9 17h6"/>',
            'list' => '<path d="M4 6h16M4 12h16M4 18h10"/><circle cx="19" cy="18" r="2"/>',
            'box' => '<path d="M21 8 12 3 3 8l9 5z"/><path d="M3 8v8l9 5 9-5V8M12 13v8"/>',
            'coin' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v10M9.5 9.5c0-1 1-1.5 2.5-1.5s2.5.7 2.5 1.7-1 1.5-2.5 1.8-2.5.8-2.5 1.8 1 1.7 2.5 1.7 2.5-.5 2.5-1.5"/>',
            'edit' => '<path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z"/>',
            'void' => '<circle cx="12" cy="12" r="9"/><path d="m8 8 8 8M16 8l-8 8"/>',
            'check' => '<path d="M20 6 9 17l-5-5"/>',
            'sign' => '<path d="M3 17c3-6 5-9 6-9s0 6 2 6 3-4 4-4 1 3 3 3"/><path d="M3 21h18"/>',
        ];
        $peranSaya = $user->peran;
        $menu = [['Dashboard', [['dashboard', 'Beranda', 'home', 'dashboard']]]];

        // 1. Menu Pengadaan (Siklus Transaksi)
        $pengadaan = [];
        if ($peranSaya === 'staf_ppk') {
            $pengadaan[] = ['paket.index', 'RUP', 'box', 'paket.*'];
            $pengadaan[] = ['realisasi.index', 'Realisasi Pengadaan', 'coin', 'realisasi.*'];
        }
        if ($peranSaya === 'bendahara') {
            $pengadaan[] = ['pembayaran.index', 'Pembayaran', 'coin', 'pembayaran.*'];
        }
        if (\App\Support\Peran::bolehLihatPengajuan($peranSaya)) {
            $pengadaan[] = ['pengajuan.index', 'Lembar Verifikasi', 'doc', 'pengajuan.*'];
            $pengadaan[] = ['penyelesaian.index', 'Penyelesaian', 'check', 'penyelesaian.*'];
        }
        if ($pengadaan !== []) {
            $menu[] = ['Pengadaan', $pengadaan];
        }

        // 2. Menu Manajemen (Master Data, Anggaran, & Tanda Tangan)
        $manajemen = [];
        if (in_array($peranSaya, ['anggaran', 'staf_ppk'], true)) {
            $manajemen[] = ['rkakl.index', 'Manajemen RKKL', 'list', 'rkakl.*'];
        }
        if ($peranSaya === 'anggaran') {
            $manajemen[] = ['revisi.index', 'Revisi Anggaran', 'edit', 'revisi.*'];
        }
        if ($peranSaya === 'ppk') {
            $manajemen[] = ['void.index', 'Validasi Void RO/KRO', 'void', 'void.*'];
        }
        if (\App\Support\Peran::bolehLihatPengajuan($peranSaya)) {
            $manajemen[] = ['penyedia.index', 'Master Penyedia', 'box', 'penyedia.*'];
        }
        if (\App\Support\Peran::bolehKelolaMaster($peranSaya)) {
            $manajemen[] = ['master.index', 'Jenis Dokumen Verifikasi', 'list', 'master.*'];
        }
        $manajemen[] = ['profil.ttd', 'Tanda Tangan Saya', 'sign', 'profil.*'];
        $menu[] = ['Manajemen', $manajemen];

        // 3. Menu Administrasi (Cetak BAST, BAHP, BAP / Kuitansi Pembayaran)
        if (\App\Support\Peran::bolehLihatPengajuan($peranSaya)) {
            $menu[] = ['Administrasi', [['administrasi.index', 'Cetak BAST, BAHP, BAP', 'doc', 'administrasi.*']]];
        }
    @endphp

    <nav class="nav">
        @foreach ($menu as [$judul, $butir])
            <div class="nav-title">{{ $judul }}</div>
            @foreach ($butir as [$rute, $teks, $ikon, $pola])
                <a href="{{ route($rute) }}" class="{{ request()->routeIs($pola) ? 'active' : '' }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">{!! $ik[$ikon] !!}</svg>
                    {{ $teks }}
                </a>
            @endforeach
        @endforeach

    </nav>

    <div class="side-foot" style="display:flex; align-items:center; justify-content:space-between; gap:8px;">
        <div style="flex:1; text-align:center;">@2026 IFPAS<br>KEMENKUM</div>
        <form method="POST" action="{{ route('logout') }}" style="margin:0;">
            @csrf
            <button type="submit" title="Keluar" aria-label="Keluar" style="background:rgba(255,255,255,.1); border:1px solid rgba(255,255,255,.2); color:#fff; border-radius:8px; padding:7px 9px; cursor:pointer; display:inline-flex; align-items:center; justify-content:center;">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/></svg>
            </button>
        </form>
    </div>
</aside>

<div class="main">
    <header class="topbar">
        <div style="display:flex;align-items:center;gap:12px">
            <button class="burger" id="burger" aria-label="Menu">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
            </button>
            <div>
                <h1>@yield('title', 'Beranda')</h1>
                <div class="date">{{ $tanggal }}</div>
            </div>
        </div>
        <div class="who">
            <div class="name">
                <b>{{ $user->name }}</b>
                <span>{{ $peranLabel }}</span>
            </div>
            @php
                $inisial = collect(explode(' ', trim($user->name)))->filter()->take(2)->map(fn ($w) => strtoupper(mb_substr($w, 0, 1)))->implode('');
            @endphp
            <div class="avatar" aria-hidden="true">{{ $inisial ?: 'U' }}</div>
        </div>
    </header>

    <main class="content">
        <div class="container">
            @if (session('ok'))
                <div class="flash ok">{{ session('ok') }}</div>
            @endif
            @if (session('error'))
                <div class="flash err">{{ session('error') }}</div>
            @endif
            @if ($errors->any())
                <div class="flash err">{{ $errors->first() }}</div>
            @endif

            @yield('content')
        </div>
    </main>
</div>

<script>
    var sb = document.getElementById('sidebar'), ov = document.getElementById('overlay');
    function toggleSb() { sb.classList.toggle('open'); ov.classList.toggle('open'); }
    document.getElementById('burger').addEventListener('click', toggleSb);
    ov.addEventListener('click', toggleSb);
</script>
@stack('scripts')
<script>
document.addEventListener('input', function (e) {
    if (!e.target.classList.contains('rupiah-input')) return;
    let raw = e.target.value.replace(/\D/g, '');
    e.target.value = raw ? raw.replace(/\B(?=(\d{3})+(?!\d))/g, '.') : '';
});
document.addEventListener('submit', function (e) {
    if (e.target.tagName !== 'FORM') return;
    e.target.querySelectorAll('.rupiah-input').forEach(function (el) {
        el.value = el.value.replace(/\./g, '');
    });
});
</script>
</body>
</html>
