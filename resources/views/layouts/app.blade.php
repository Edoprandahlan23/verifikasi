<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#1b2150">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="apple-mobile-web-app-title" content="IFPAS">
    <title>@yield('title', 'Beranda') · IFPAS</title>
    <link rel="manifest" href="{{ asset('manifest.json') }}">
    <link rel="icon" type="image/png" href="{{ asset('images/favicon-circle.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/favicon-circle.png') }}">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="preload" as="style" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/mobile.css') }}?v={{ filemtime(public_path('css/mobile.css')) }}">
</head>
<body>
<a class="skip-link" href="#mainContent">Lewati ke konten utama</a>
<script>
    if (localStorage.getItem('ifpas_sidebar_collapsed') === '1') {
        document.body.classList.add('sidebar-collapsed', 'no-sidebar-anim');
        requestAnimationFrame(() => requestAnimationFrame(() => document.body.classList.remove('no-sidebar-anim')));
    }
</script>
@php
    $user = auth()->user();
    $peranLabel = \App\Support\Peran::label($user->peran);
    $tanggal = \Carbon\Carbon::now()->locale('id')->translatedFormat('l, d F Y');
    $inisial = collect(explode(' ', trim($user->name)))->filter()->take(2)->map(fn ($w) => strtoupper(mb_substr($w, 0, 1)))->implode('');
@endphp

<div class="overlay" id="overlay"></div>
<div class="profile-backdrop" id="profileBackdrop" hidden></div>

<div class="profile-sheet" id="profileSheet" role="menu" hidden>
    <div class="profile-sheet-handle" aria-hidden="true"></div>
    <div class="profile-sheet-head">
        <div class="avatar">{{ $inisial ?: 'U' }}</div>
        <div class="profile-sheet-meta">
            <b>{{ $user->name }}</b>
            <span>{{ $peranLabel }}</span>
            <small>{{ $tanggal }}</small>
        </div>
    </div>
    <div class="profile-sheet-actions">
        <a href="{{ route('profil.password') }}" class="profile-sheet-link" role="menuitem">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
            Ubah Password
        </a>
        <form method="POST" action="{{ route('logout') }}" style="margin:0;" data-confirm="Sesi Anda akan diakhiri. Pastikan pekerjaan sudah tersimpan." data-confirm-title="Keluar dari IFPAS?" data-confirm-ok="Ya, Keluar">
            @csrf
            <button type="submit" class="profile-sheet-link danger" role="menuitem">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/></svg>
                Keluar
            </button>
        </form>
    </div>
</div>

<aside class="sidebar" id="sidebar" aria-label="Navigasi utama">
    <div class="sidebar-sheet-handle" aria-hidden="true"></div>
    <div class="brand">
        <div class="brand-mark">
            <img src="{{ asset('images/logo-pengayoman-mark.png') }}" alt="Pengayoman">
        </div>
        <div class="brand-text">
            <b>IFPAS</b>
            <small>Kemenkum &middot; Pertanggungjawaban</small>
        </div>
        <button type="button" class="sidebar-toggle-in" id="sidebarCollapseBtn" title="Tutup Sidebar" aria-label="Tutup sidebar" aria-controls="sidebar" aria-expanded="true">
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2"/><path d="M9 3v18"/><path class="sb-chevron" d="m15 15-3-3 3-3"/></svg>
        </button>
        <button type="button" class="sidebar-close" id="sidebarClose" aria-label="Tutup menu navigasi">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18M6 6l12 12"/></svg>
        </button>
    </div>

    <div class="drawer-user-card">
        <div class="avatar" aria-hidden="true">{{ $inisial ?: 'U' }}</div>
        <div class="drawer-user-meta">
            <b>{{ $user->name }}</b>
            <span>{{ $peranLabel }}</span>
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
        $tahapSayaNav = \App\Support\Peran::tahapDari($peranSaya);
        $navBadges = [
            'pengajuan.index' => $tahapSayaNav !== null
                ? \App\Models\Pengajuan::where('tahap', $tahapSayaNav)->where('status', '!=', 'selesai')->count()
                : 0,
            'void.index' => $peranSaya === 'ppk'
                ? \App\Models\RoKro::where('status', 'void_diajukan')->count()
                : 0,
        ];
        $menu = [['Dashboard', [['dashboard', 'Beranda', 'home', 'dashboard']]]];

        // 1. Menu Pengadaan (Siklus Transaksi)
        $pengadaan = [];
        if (in_array($peranSaya, ['staf_ppk', 'ppk'], true)) {
            $pengadaan[] = ['paket.index', 'RUP', 'box', 'paket.*'];
        }
        if ($peranSaya === 'staf_ppk') {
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
        if (\App\Support\Peran::bolehLihatRkakl($peranSaya)) {
            $manajemen[] = ['rkakl.index', 'Manajemen RKAKL', 'list', 'rkakl.*'];
        }
        if ($peranSaya === 'anggaran') {
            $manajemen[] = ['revisi.index', 'Revisi Anggaran', 'edit', 'revisi.*'];
            $manajemen[] = ['void-akun.index', 'Void Akun/MAK', 'void', 'void-akun.*'];
        }
        if ($peranSaya === 'ppk') {
            $manajemen[] = ['void.index', 'Validasi Void RKAKL', 'void', 'void.*'];
        }
        if (\App\Support\Peran::bolehLihatPengajuan($peranSaya)) {
            $manajemen[] = ['penyedia.index', 'Master Penyedia', 'box', 'penyedia.*'];
        }
        if (\App\Support\Peran::bolehKelolaMaster($peranSaya)) {
            $manajemen[] = ['master.index', 'Jenis Dokumen Verifikasi', 'list', 'master.*'];
        }
        if ($peranSaya === 'admin') {
            $manajemen[] = ['akun.index', 'Kelola Akun', 'box', 'akun.*'];
            $manajemen[] = ['audit.index', 'Log Audit', 'list', 'audit.*'];
        }
        if ($peranSaya === 'admin') {
            $manajemen[] = ['profil.ttd', 'Tanda Tangan Saya', 'sign', 'profil.ttd*'];
        }
        $manajemen[] = ['profil.password', 'Ubah Password', 'edit', 'profil.password*'];
        $menu[] = ['Manajemen', $manajemen];

        // 3. Menu Cetak BAST, BAHP, BAP (Kuitansi Pembayaran)
        if (\App\Support\Peran::bolehLihatPengajuan($peranSaya)) {
            $menu[] = ['Cetak BAST, BAHP, BAP', [['administrasi.index', 'Cetak BAST, BAHP, BAP', 'doc', 'administrasi.*']]];
        }
    @endphp

    <nav class="nav">
        @foreach ($menu as [$judul, $butir])
            @php
                $isDashboard = $judul === 'Dashboard';
                $hasActive = collect($butir)->contains(fn ($b) => request()->routeIs($b[3]));
                $slug = \Illuminate\Support\Str::slug($judul);
            @endphp
            @if ($isDashboard)
                <div class="nav-title">{{ $judul }}</div>
                @foreach ($butir as [$rute, $teks, $ikon, $pola])
                    <a href="{{ route($rute) }}" class="{{ request()->routeIs($pola) ? 'active' : '' }}" @if (request()->routeIs($pola)) aria-current="page" @endif>
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">{!! $ik[$ikon] !!}</svg>
                        {{ $teks }}
                    </a>
                @endforeach
            @else
                <div class="nav-group{{ $hasActive ? ' has-active' : '' }}" data-group="{{ $slug }}">
                    <button type="button" class="nav-group-btn" aria-expanded="true">
                        <span>{{ $judul }}</span>
                        <svg class="nav-chev" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"/></svg>
                    </button>
                    <div class="nav-group-items">
                        <div class="nav-group-inner">
                            @foreach ($butir as [$rute, $teks, $ikon, $pola])
                                @php $bCount = (int) ($navBadges[$rute] ?? 0); @endphp
                                <a href="{{ route($rute) }}" class="{{ request()->routeIs($pola) ? 'active' : '' }}" @if (request()->routeIs($pola)) aria-current="page" @endif>
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">{!! $ik[$ikon] !!}</svg>
                                    <span class="nav-link-text">{{ $teks }}</span>
                                    @if ($bCount > 0)
                                        <span class="nav-badge" aria-label="{{ $bCount }} menunggu tindakan">{{ $bCount > 99 ? '99+' : $bCount }}</span>
                                    @endif
                                </a>
                            @endforeach
                        </div>
                    </div>
                </div>
            @endif
        @endforeach
    </nav>

    <div class="side-foot">
        <div class="side-foot-text">
            <strong>IFPAS</strong>
            <span>&copy; 2026 Kemenkum</span>
        </div>
        <form method="POST" action="{{ route('logout') }}" class="side-foot-form" data-confirm="Sesi Anda akan diakhiri. Pastikan pekerjaan sudah tersimpan." data-confirm-title="Keluar dari IFPAS?" data-confirm-ok="Ya, Keluar">
            @csrf
            <button type="submit" title="Keluar dari aplikasi" aria-label="Keluar" class="btn-logout">
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/></svg>
            </button>
        </form>
    </div>
</aside>

<div class="main">
    <header class="topbar">
        <div class="topbar-left">
            <button type="button" class="burger burger-gsap" id="burger" title="Buka Sidebar" aria-label="Buka atau tutup sidebar" aria-controls="sidebar" aria-expanded="false">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2"/><path d="M9 3v18"/><path class="sb-chevron" d="m15 15-3-3 3-3"/></svg>
            </button>
            <a href="{{ route('dashboard') }}" class="topbar-mobile-mark" aria-label="Beranda IFPAS">
                <img src="{{ asset('images/logo-pengayoman-mark.png') }}" alt="">
            </a>
            <div class="topbar-title-wrap">
                <h1>@yield('title', 'Beranda')</h1>
                <div class="date">{{ $tanggal }}</div>
            </div>
        </div>
        <div class="who-wrap">
            <button type="button" class="who" id="profileToggle" aria-expanded="false" aria-controls="profileSheet" aria-label="Menu profil {{ $user->name }}">
                <div class="name">
                    <b>{{ $user->name }}</b>
                    <span>{{ $peranLabel }}</span>
                </div>
                <div class="avatar" aria-hidden="true">{{ $inisial ?: 'U' }}</div>
            </button>
        </div>
    </header>

    <main class="content" id="mainContent">
        <div class="container">
            @include('partials.form-errors')
            @yield('content')
        </div>
    </main>
</div>

<div class="toast-stack" id="toastStack" aria-live="polite" aria-atomic="true">
    @if (session('ok'))
        <div class="toast toast-ok" role="status" data-auto-toast>
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>
            <span>{{ session('ok') }}</span>
            <button type="button" class="toast-close" aria-label="Tutup">&times;</button>
        </div>
    @endif
    @if (session('error') && ! $errors->any())
        <div class="toast toast-err" role="alert">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 8v4m0 4h.01"/></svg>
            <span>{{ session('error') }}</span>
            <button type="button" class="toast-close" aria-label="Tutup">&times;</button>
        </div>
    @endif
</div>

<div id="ifpasConfirmModal" class="modal-backdrop" style="display:none;" role="dialog" aria-modal="true" aria-labelledby="ifpasConfirmTitle">
    <div class="card modal-dialog modal-dialog-sm">
        <div class="modal-handle" aria-hidden="true"></div>
        <div class="modal-head">
            <div class="card-title" id="ifpasConfirmTitle" style="margin:0;">Konfirmasi Tindakan</div>
            <button type="button" class="modal-close" id="ifpasConfirmClose" aria-label="Tutup">&times;</button>
        </div>
        <div class="modal-body">
            <p id="ifpasConfirmMsg" style="margin:0 0 18px; color:var(--text-secondary); font-size:14px; line-height:1.55;"></p>
            <div class="modal-foot">
                <button type="button" class="btn btn-outline" id="ifpasConfirmCancel">Batal</button>
                <button type="button" class="btn btn-danger" id="ifpasConfirmOk">Ya, Lanjutkan</button>
            </div>
        </div>
    </div>
</div>

@php
    $shortLabels = [
        'dashboard' => 'Beranda',
        'paket.index' => 'RUP',
        'realisasi.index' => 'Realisasi',
        'pembayaran.index' => 'Bayar',
        'pengajuan.index' => 'Verifikasi',
        'penyelesaian.index' => 'Selesai',
        'rkakl.index' => 'RKKL',
        'revisi.index' => 'Revisi',
        'void-akun.index' => 'Void',
        'void.index' => 'Void',
        'penyedia.index' => 'Penyedia',
        'master.index' => 'Dokumen',
        'profil.ttd' => 'TTD Saya',
        'administrasi.index' => 'Cetak',
    ];
    $allBottomNav = [];
    foreach ($menu as [$judulGrup, $butirGrup]) {
        foreach ($butirGrup as [$rute, $teks, $ikon, $pola]) {
            $allBottomNav[$rute] = [$rute, $shortLabels[$rute] ?? $teks, $teks, $ikon, $pola];
        }
    }
    // Standar industri (Apple HIG / MD3): maksimal 4 tab inti sesuai peran + 1 tombol Menu (Drawer)
    $priorityByRole = match ($peranSaya) {
        'staf_ppk' => ['dashboard', 'pengajuan.index', 'paket.index', 'realisasi.index'],
        'ppk' => ['dashboard', 'pengajuan.index', 'paket.index', 'void.index'],
        'bendahara' => ['dashboard', 'pengajuan.index', 'pembayaran.index', 'administrasi.index'],
        'ppspm' => ['dashboard', 'pengajuan.index', 'penyelesaian.index', 'administrasi.index'],
        'anggaran' => ['dashboard', 'rkakl.index', 'revisi.index', 'void-akun.index'],
        default => ['dashboard', 'pengajuan.index', 'rkakl.index', 'penyelesaian.index'],
    };
    $primaryBottomNav = [];
    foreach ($priorityByRole as $rKey) {
        if (isset($allBottomNav[$rKey]) && count($primaryBottomNav) < 4) {
            $primaryBottomNav[$rKey] = $allBottomNav[$rKey];
        }
    }
    foreach ($allBottomNav as $rKey => $entry) {
        if (count($primaryBottomNav) >= 4) break;
        if (! isset($primaryBottomNav[$rKey])) {
            $primaryBottomNav[$rKey] = $entry;
        }
    }
    $isAnyPrimaryActive = collect($primaryBottomNav)->contains(fn ($item) => request()->routeIs($item[4]));
    $hiddenMenuBadges = 0;
    foreach ($allBottomNav as $rKey => $_) {
        if (! isset($primaryBottomNav[$rKey])) {
            $hiddenMenuBadges += (int) ($navBadges[$rKey] ?? 0);
        }
    }
@endphp
<nav class="mobile-bottom-nav" id="mobileBottomNav" aria-label="Navigasi utama mobile">
    <div class="mbn-track" id="mbnTrack">
        @foreach ($primaryBottomNav as [$rute, $labelPendek, $labelPenuh, $ikon, $pola])
            @php
                $isAktif = request()->routeIs($pola);
                $bCount = (int) ($navBadges[$rute] ?? 0);
            @endphp
            <a href="{{ route($rute) }}"
               class="mbn-item{{ $isAktif ? ' active' : '' }}"
               title="{{ $labelPenuh }}"
               @if ($isAktif) aria-current="page" @endif>
                <span class="mbn-ico-wrap">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">{!! $ik[$ikon] !!}</svg>
                @if ($bCount > 0)
                        <span class="mbn-badge" aria-hidden="true">{{ $bCount > 99 ? '99+' : $bCount }}</span>
                    @endif
                </span>
                <span>{{ $labelPendek }}</span>
                @if ($bCount > 0)
                    <span class="sr-only">, {{ $bCount }} menunggu</span>
                @endif
            </a>
        @endforeach
        <button type="button"
                class="mbn-item{{ ! $isAnyPrimaryActive ? ' active' : '' }}"
                id="mbnMenuBtn"
                data-route-active="{{ ! $isAnyPrimaryActive ? '1' : '0' }}"
                aria-controls="sidebar"
                aria-expanded="false"
                aria-label="Buka semua menu navigasi">
            <span class="mbn-ico-wrap">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="4" y1="6" x2="20" y2="6"/><line x1="4" y1="12" x2="20" y2="12"/><line x1="4" y1="18" x2="14" y2="18"/></svg>
                @if ($hiddenMenuBadges > 0)
                    <span class="mbn-badge">{{ $hiddenMenuBadges > 99 ? '99+' : $hiddenMenuBadges }}</span>
                @endif
            </span>
            <span>Lainnya</span>
        </button>
    </div>
</nav>

<script src="{{ asset('js/gsap.min.js') }}"></script>
<script>
    var sb = document.getElementById('sidebar'),
        mainEl = document.querySelector('.main'),
        ov = document.getElementById('overlay'),
        bg = document.getElementById('burger'),
        sbCollapse = document.getElementById('sidebarCollapseBtn'),
        sbClose = document.getElementById('sidebarClose'),
        mbnMenuBtn = document.getElementById('mbnMenuBtn'),
        profileToggle = document.getElementById('profileToggle'),
        profileSheet = document.getElementById('profileSheet');

    function setDrawer(open) {
        sb.classList.toggle('open', open);
        ov.classList.toggle('open', open);
        document.body.classList.toggle('drawer-open', open);
        if (bg) bg.setAttribute('aria-expanded', open ? 'true' : 'false');
        if (mbnMenuBtn) {
            mbnMenuBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
            const keepRouteActive = mbnMenuBtn.dataset.routeActive === '1';
            mbnMenuBtn.classList.toggle('active', open || keepRouteActive);
        }
        if (open && typeof window.gsap !== 'undefined' && window.innerWidth <= 960) {
            const links = sb.querySelectorAll('.nav a, .nav-group-btn');
            if (links.length) {
                const isSheet = window.innerWidth <= 767;
                gsap.fromTo(links,
                    isSheet ? { opacity: 0, y: 10 } : { opacity: 0, x: -12 },
                    { opacity: 1, x: 0, y: 0, duration: 0.26, stagger: 0.018, ease: 'power2.out', clearProps: 'transform,opacity', overwrite: 'auto' }
                );
            }
        }
    }

    function animateSidebarState(collapsed, instant) {
        const dur = instant ? 0 : 0.36;
        const hasGsap = typeof window.gsap !== 'undefined';

        if (bg) bg.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
        if (sbCollapse) sbCollapse.setAttribute('aria-expanded', collapsed ? 'false' : 'true');

        if (!hasGsap) {
            return;
        }

        const chevrons = document.querySelectorAll('#sidebarCollapseBtn .sb-chevron, #burger .sb-chevron');
        gsap.to(chevrons, {
            scaleX: collapsed ? -1 : 1,
            svgOrigin: '13.5 12',
            duration: instant ? 0 : 0.42,
            ease: 'back.out(1.7)',
            overwrite: 'auto'
        });

        if (window.innerWidth > 960) {
            if (collapsed) {
                gsap.to(sb, {
                    x: -110,
                    y: -24,
                    scaleX: 0.28,
                    scaleY: 0.14,
                    opacity: 0,
                    filter: 'blur(8px)',
                    transformOrigin: 'left top',
                    duration: instant ? 0 : 0.42,
                    ease: 'power3.in',
                    overwrite: 'auto',
                    onComplete: () => {
                        if (document.body.classList.contains('sidebar-collapsed') && window.innerWidth > 960) {
                            gsap.set(sb, { pointerEvents: 'none', visibility: 'hidden' });
                        }
                    }
                });
            } else {
                gsap.set(sb, { visibility: 'visible', pointerEvents: 'auto' });
                gsap.to(sb, {
                    x: 0,
                    y: 0,
                    scaleX: 1,
                    scaleY: 1,
                    opacity: 1,
                    filter: 'blur(0px)',
                    transformOrigin: 'left top',
                    duration: instant ? 0 : 0.52,
                    ease: 'back.out(1.25)',
                    overwrite: 'auto'
                });
            }
            if (mainEl) {
                gsap.to(mainEl, {
                    marginLeft: collapsed ? 0 : 264,
                    duration: instant ? 0 : (collapsed ? 0.42 : 0.48),
                    ease: collapsed ? 'power3.inOut' : 'power3.out',
                    overwrite: 'auto'
                });
            }
            if (bg) {
                if (collapsed) {
                    gsap.set(bg, { display: 'inline-flex', pointerEvents: 'auto' });
                    gsap.fromTo(bg,
                        { opacity: instant ? 1 : 0, scale: instant ? 1 : 0.78, x: instant ? 0 : -10 },
                        { opacity: 1, scale: 1, x: 0, duration: instant ? 0 : 0.34, ease: 'back.out(1.6)', overwrite: 'auto' }
                    );
                } else {
                    gsap.to(bg, {
                        opacity: 0,
                        scale: 0.78,
                        x: -8,
                        duration: instant ? 0 : 0.2,
                        ease: 'power2.in',
                        overwrite: 'auto',
                        onComplete: () => {
                            if (!document.body.classList.contains('sidebar-collapsed') && window.innerWidth > 960) {
                                gsap.set(bg, { display: 'none', pointerEvents: 'none' });
                            }
                        }
                    });
                }
            }
        }
    }

    // Sinkronkan state awal GSAP tanpa animasi saat halaman dimuat
    if (window.innerWidth > 960) {
        animateSidebarState(document.body.classList.contains('sidebar-collapsed'), true);
    }

    // Animasi masuk Dashboard setelah login (Dock Emerge + Page Fade-Up)
    try {
        if (sessionStorage.getItem('ifpas_just_logged_in') === '1' && typeof window.gsap !== 'undefined') {
            sessionStorage.removeItem('ifpas_just_logged_in');
            if (window.innerWidth > 960 && sb && !document.body.classList.contains('sidebar-collapsed')) {
                gsap.fromTo(sb,
                    { x: -110, y: -24, scaleX: 0.28, scaleY: 0.14, opacity: 0, filter: 'blur(8px)', transformOrigin: 'left top' },
                    { x: 0, y: 0, scaleX: 1, scaleY: 1, opacity: 1, filter: 'blur(0px)', duration: 0.56, ease: 'back.out(1.2)', overwrite: 'auto' }
                );
            }
            if (mainEl) {
                gsap.fromTo(mainEl,
                    { opacity: 0, y: 14 },
                    { opacity: 1, y: 0, duration: 0.46, ease: 'power3.out', clearProps: 'transform,opacity', overwrite: 'auto' }
                );
            }
        }
    } catch (e) {}

    function toggleSb() {
        if (window.innerWidth > 960) {
            const collapsed = document.body.classList.toggle('sidebar-collapsed');
            try { localStorage.setItem('ifpas_sidebar_collapsed', collapsed ? '1' : '0'); } catch (e) {}
            animateSidebarState(collapsed, false);
        } else {
            setDrawer(!sb.classList.contains('open'));
        }
    }

    // Animasi logout: Dock Suction + Page Dissolve (GSAP)
    document.querySelectorAll('form[action="{{ route('logout') }}"]').forEach((form) => {
        form.addEventListener('submit', (e) => {
            if (form.dataset.loggingOut === '1' || typeof window.gsap === 'undefined') {
                return;
            }
            if (form.dataset.confirm && form.dataset.confirmed !== '1') {
                return;
            }
            e.preventDefault();
            form.dataset.loggingOut = '1';

            const btn = form.querySelector('button[type="submit"]');
            if (btn) btn.disabled = true;

            const tl = gsap.timeline({
                onComplete: () => form.submit()
            });

            const isDesktop = window.innerWidth > 960;
            if (sb && isDesktop && !document.body.classList.contains('sidebar-collapsed')) {
                tl.to(sb, {
                    x: -110,
                    y: -24,
                    scaleX: 0.28,
                    scaleY: 0.14,
                    opacity: 0,
                    filter: 'blur(8px)',
                    transformOrigin: 'left top',
                    duration: 0.38,
                    ease: 'power3.in'
                }, 0);
            } else if (sb && !isDesktop && sb.classList.contains('open')) {
                const isSheet = window.innerWidth <= 767;
                tl.to(sb, isSheet
                    ? { yPercent: 100, opacity: 0, duration: 0.26, ease: 'power2.in' }
                    : { xPercent: -100, opacity: 0, duration: 0.28, ease: 'power2.in' },
                0);
            }

            if (mainEl) {
                tl.to(mainEl, {
                    y: -12,
                    scale: 0.99,
                    opacity: 0,
                    duration: 0.34,
                    ease: 'power2.in'
                }, 0.04);
            }
        });
    });

    if (bg) bg.addEventListener('click', toggleSb);
    if (sbCollapse) sbCollapse.addEventListener('click', toggleSb);
    if (mbnMenuBtn) mbnMenuBtn.addEventListener('click', () => setDrawer(!sb.classList.contains('open')));
    if (ov) ov.addEventListener('click', () => setDrawer(false));
    if (sbClose) sbClose.addEventListener('click', () => setDrawer(false));

    // Swipe-down (mobile bottom sheet) or swipe-left (tablet drawer) to close menu
    let touchStartX = 0, touchStartY = 0;
    sb.addEventListener('touchstart', e => {
        if (!sb.classList.contains('open')) return;
        touchStartX = e.touches[0].clientX;
        touchStartY = e.touches[0].clientY;
    }, { passive: true });
    sb.addEventListener('touchend', e => {
        if (!sb.classList.contains('open')) return;
        const dx = e.changedTouches[0].clientX - touchStartX;
        const dy = e.changedTouches[0].clientY - touchStartY;
        if (window.innerWidth <= 767) {
            const navEl = sb.querySelector('.nav');
            const atTop = !navEl || navEl.scrollTop <= 2;
            if (atTop && dy > 65 && Math.abs(dx) < 90) setDrawer(false);
        } else {
            if (dx < -60 && Math.abs(dy) < 80) setDrawer(false);
        }
    }, { passive: true });

    // Profile sheet toggle (Desktop popover / Mobile native bottom sheet)
    const profileBackdrop = document.getElementById('profileBackdrop');
    function closeProfileSheet() {
        if (!profileSheet || profileSheet.hidden) return;
        if (profileToggle) profileToggle.setAttribute('aria-expanded', 'false');
        const isMob = window.innerWidth <= 767;
        if (profileBackdrop) profileBackdrop.hidden = true;
        if (typeof window.gsap !== 'undefined') {
            gsap.to(profileSheet, isMob
                ? { y: 40, opacity: 0, duration: 0.18, ease: 'power2.in', overwrite: 'auto', onComplete: () => { profileSheet.hidden = true; gsap.set(profileSheet, { clearProps: 'transform,opacity' }); } }
                : { opacity: 0, scale: 0.94, y: -6, duration: 0.18, ease: 'power2.in', overwrite: 'auto', onComplete: () => { profileSheet.hidden = true; } }
            );
        } else {
            profileSheet.hidden = true;
        }
    }
    if (profileToggle && profileSheet) {
        profileToggle.addEventListener('click', e => {
            e.stopPropagation();
            const willOpen = profileSheet.hidden;
            if (willOpen) {
                const isMob = window.innerWidth <= 767;
                profileSheet.hidden = false;
                if (profileBackdrop && isMob) profileBackdrop.hidden = false;
                profileToggle.setAttribute('aria-expanded', 'true');
                if (typeof window.gsap !== 'undefined') {
                    gsap.fromTo(profileSheet,
                        isMob ? { y: 56, opacity: 0 } : { opacity: 0, scale: 0.92, y: -8, transformOrigin: 'top right' },
                        isMob ? { y: 0, opacity: 1, duration: 0.28, ease: 'power3.out', overwrite: 'auto' } : { opacity: 1, scale: 1, y: 0, duration: 0.28, ease: 'back.out(1.5)', overwrite: 'auto' }
                    );
                }
            } else {
                closeProfileSheet();
            }
        });
        if (profileBackdrop) {
            profileBackdrop.addEventListener('click', closeProfileSheet);
        }
        document.addEventListener('click', e => {
            if (!profileSheet.hidden && !profileSheet.contains(e.target) && !profileToggle.contains(e.target)) {
                closeProfileSheet();
            }
        });

        let psTouchY = 0;
        profileSheet.addEventListener('touchstart', e => {
            psTouchY = e.touches[0].clientY;
        }, { passive: true });
        profileSheet.addEventListener('touchend', e => {
            if (window.innerWidth > 767) return;
            if (e.changedTouches[0].clientY - psTouchY > 60) closeProfileSheet();
        }, { passive: true });
    }

    // Escape closes drawer & profile sheet
    document.addEventListener('keydown', e => {
        if (e.key === 'Escape') {
            if (sb.classList.contains('open')) setDrawer(false);
            closeProfileSheet();
        }
    });

    // Reset drawer lock & clear GSAP inline props when crossing 960px breakpoint
    let wasDesktop = window.innerWidth > 960;
    window.addEventListener('resize', () => {
        const nowDesktop = window.innerWidth > 960;
        if (nowDesktop && sb.classList.contains('open')) {
            setDrawer(false);
        }
        if (nowDesktop !== wasDesktop) {
            wasDesktop = nowDesktop;
            if (typeof window.gsap !== 'undefined') {
                gsap.set([sb, mainEl, bg].filter(Boolean), { clearProps: 'all' });
                if (nowDesktop) {
                    animateSidebarState(document.body.classList.contains('sidebar-collapsed'), true);
                }
            }
        }
    });

    // Auto-center active item & update scroll fade cues on mobile bottom nav
    (function () {
        const nav = document.getElementById('mobileBottomNav');
        const track = document.getElementById('mbnTrack');
        if (!nav || !track) return;

        document.addEventListener('focusin', (e) => {
            if (window.innerWidth <= 767 && e.target.matches('input, select, textarea')) {
                nav.classList.add('keyboard-open');
            }
        });
        document.addEventListener('focusout', () => {
            nav.classList.remove('keyboard-open');
        });

        function updateFades() {
            const maxScroll = track.scrollWidth - track.clientWidth;
            nav.classList.toggle('can-scroll-left', track.scrollLeft > 6);
            nav.classList.toggle('can-scroll-right', maxScroll > 6 && track.scrollLeft < maxScroll - 6);
        }

        const active = track.querySelector('.mbn-item.active');
        if (active && window.innerWidth <= 767) {
            requestAnimationFrame(() => {
                active.scrollIntoView({ inline: 'center', block: 'nearest', behavior: 'instant' });
                updateFades();
            });
        } else {
            updateFades();
        }

        track.addEventListener('scroll', updateFades, { passive: true });
        window.addEventListener('resize', updateFades, { passive: true });
    })();

    // Reveal on scroll (threshold: 0 agar kartu/tabel tinggi di mobile tetap langsung tampil)
    (function () {
        const revealEls = Array.from(document.querySelectorAll('[data-reveal]'));
        if (!revealEls.length) return;
        const showEl = el => el.classList.add('in-view');

        if ('IntersectionObserver' in window) {
            const io = new IntersectionObserver(es => es.forEach(e => {
                if (e.isIntersecting) {
                    showEl(e.target);
                    io.unobserve(e.target);
                }
            }), { threshold: 0, rootMargin: '80px 0px 80px 0px' });
            revealEls.forEach(el => {
                const rect = el.getBoundingClientRect();
                if (rect.top < window.innerHeight + 80 && rect.bottom > -80) {
                    showEl(el);
                } else {
                    io.observe(el);
                }
            });
        } else {
            revealEls.forEach(showEl);
        }
    })();

    // Loading state & progress bar
    function bar(w) {
        let n = document.getElementById('nprogress');
        if (!n) { n = document.createElement('div'); n.id = 'nprogress'; document.body.appendChild(n); }
        n.style.opacity = 1; n.style.width = w + '%';
    }
    document.addEventListener('submit', e => {
        if (e.defaultPrevented) return;
        const b = e.target.querySelector('button[type=submit]:not([data-no-loading])');
        if (b) setTimeout(() => b.classList.add('is-loading'), 0);
        bar(70);
    });
    document.addEventListener('click', e => {
        const a = e.target.closest('a[href]');
        if (a && a.origin === location.origin && !a.target && !e.metaKey && !e.ctrlKey && !a.hash) bar(60);
    });
    window.addEventListener('pageshow', () => {
        document.querySelectorAll('.is-loading').forEach(b => b.classList.remove('is-loading'));
        const n = document.getElementById('nprogress');
        if (n) { n.style.width = '100%'; setTimeout(() => { n.style.opacity = 0; }, 200); }
    });

    // KPI count-up
    if (!matchMedia('(prefers-reduced-motion: reduce)').matches) {
        const f = new Intl.NumberFormat('id-ID');
        document.querySelectorAll('[data-count]').forEach(el => {
            const to = +el.dataset.count, t0 = performance.now(), d = 700;
            if (!to) return;
            (function tick(t) {
                const p = Math.min((t - t0) / d, 1);
                el.textContent = f.format(Math.round(to * (1 - Math.pow(1 - p, 3))));
                if (p < 1) requestAnimationFrame(tick);
            })(t0);
        });
    }

    // Topbar scroll shadow
    const tb = document.querySelector('.topbar');
    if (tb) addEventListener('scroll', () => tb.classList.toggle('scrolled', scrollY > 4), { passive: true });

    // Toast notification helper & auto-hide (GSAP Slide Spring)
    (function () {
        const stack = document.getElementById('toastStack');
        function dismissToast(el) {
            if (!el || el.dataset.closing) return;
            el.dataset.closing = '1';
            if (typeof window.gsap !== 'undefined') {
                gsap.to(el, {
                    x: 24,
                    opacity: 0,
                    scale: 0.96,
                    duration: 0.22,
                    ease: 'power2.in',
                    onComplete: () => el.remove()
                });
            } else {
                el.classList.add('is-hiding');
                setTimeout(() => el.remove(), 220);
            }
        }
        function bindToast(el) {
            if (typeof window.gsap !== 'undefined') {
                gsap.fromTo(el,
                    { x: 28, opacity: 0, scale: 0.96 },
                    { x: 0, opacity: 1, scale: 1, duration: 0.34, ease: 'back.out(1.4)', overwrite: 'auto' }
                );
            }
            const closeBtn = el.querySelector('.toast-close');
            if (closeBtn) closeBtn.addEventListener('click', () => dismissToast(el));
            if (el.hasAttribute('data-auto-toast')) {
                setTimeout(() => dismissToast(el), 4800);
            }
        }
        document.querySelectorAll('.toast').forEach(bindToast);

        window.ifpasToast = function (msg, type = 'ok') {
            if (!stack) return;
            const el = document.createElement('div');
            el.className = 'toast ' + (type === 'err' ? 'toast-err' : 'toast-ok');
            el.setAttribute('role', type === 'err' ? 'alert' : 'status');
            if (type !== 'err') el.setAttribute('data-auto-toast', '');
            const ico = type === 'err'
                ? '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 8v4m0 4h.01"/></svg>'
                : '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>';
            el.innerHTML = ico + '<span></span><button type="button" class="toast-close" aria-label="Tutup">&times;</button>';
            el.querySelector('span').textContent = msg;
            stack.appendChild(el);
            bindToast(el);
        };
    })();

    // Global Custom Confirmation Modal (GSAP Pop-in)
    (function () {
        const modal = document.getElementById('ifpasConfirmModal');
        const dialog = modal ? modal.querySelector('.modal-dialog') : null;
        const msgEl = document.getElementById('ifpasConfirmMsg');
        const btnOk = document.getElementById('ifpasConfirmOk');
        const btnCancel = document.getElementById('ifpasConfirmCancel');
        const btnClose = document.getElementById('ifpasConfirmClose');
        let pendingCb = null;

        function closeConfirm() {
            if (!modal || modal.style.display === 'none') return;
            pendingCb = null;
            if (typeof window.gsap !== 'undefined' && dialog) {
                const isMobileSheet = window.innerWidth <= 767;
                gsap.to(dialog, isMobileSheet
                    ? { y: 40, opacity: 0, duration: 0.2, ease: 'power2.in', overwrite: 'auto' }
                    : { scale: 0.94, y: 10, opacity: 0, duration: 0.18, ease: 'power2.in', overwrite: 'auto' }
                );
                gsap.to(modal, {
                    opacity: 0,
                    duration: 0.2,
                    ease: 'power2.in',
                    overwrite: 'auto',
                    onComplete: () => { modal.style.display = 'none'; }
                });
            } else {
                modal.style.display = 'none';
            }
        }

        window.ifpasConfirm = function (message, onConfirm, opts = {}) {
            if (!modal || !msgEl) {
                if (confirm(message)) onConfirm();
                return;
            }
            msgEl.textContent = message || 'Apakah Anda yakin ingin melanjutkan?';
            const titleEl = document.getElementById('ifpasConfirmTitle');
            if (titleEl) titleEl.textContent = opts.title || 'Konfirmasi Tindakan';
            if (btnOk) btnOk.textContent = opts.ok || 'Ya, Lanjutkan';
            pendingCb = onConfirm;
            modal.style.display = 'flex';
            if (typeof window.gsap !== 'undefined' && dialog) {
                const isMobileSheet = window.innerWidth <= 767;
                gsap.fromTo(modal, { opacity: 0 }, { opacity: 1, duration: 0.22, ease: 'power2.out', overwrite: 'auto' });
                gsap.fromTo(dialog,
                    isMobileSheet ? { y: 48, opacity: 0, scale: 1 } : { scale: 0.93, y: 14, opacity: 0 },
                    { scale: 1, y: 0, opacity: 1, duration: 0.3, ease: isMobileSheet ? 'power3.out' : 'back.out(1.35)', overwrite: 'auto' }
                );
            }
            if (btnOk) btnOk.focus();
        };

        if (btnOk) btnOk.addEventListener('click', () => {
            const cb = pendingCb;
            closeConfirm();
            if (typeof cb === 'function') cb();
        });
        if (btnCancel) btnCancel.addEventListener('click', closeConfirm);
        if (btnClose) btnClose.addEventListener('click', closeConfirm);
        if (modal) modal.addEventListener('click', e => { if (e.target === modal) closeConfirm(); });
        document.addEventListener('keydown', e => {
            if (e.key === 'Escape' && modal && modal.style.display === 'flex') closeConfirm();
        });

        // Auto-intercept forms with data-confirm attribute
        document.addEventListener('submit', e => {
            const form = e.target;
            if (!form || !form.dataset || !form.dataset.confirm || form.dataset.confirmed === '1') return;
            e.preventDefault();
            window.ifpasConfirm(form.dataset.confirm, () => {
                form.dataset.confirmed = '1';
                form.requestSubmit ? form.requestSubmit() : form.submit();
            }, { title: form.dataset.confirmTitle, ok: form.dataset.confirmOk });
        }, true);
    })();

    // Subtle page content fade-up, KPI stagger & checklist micro-pop (GSAP)
    (function () {
        if (typeof window.gsap === 'undefined' || matchMedia('(prefers-reduced-motion: reduce)').matches) return;

        const contentEl = document.querySelector('.content');
        if (contentEl) {
            gsap.fromTo(contentEl,
                { opacity: 0, y: 8 },
                { opacity: 1, y: 0, duration: 0.28, ease: 'power2.out', clearProps: 'transform,opacity' }
            );
        }

        const kpiCards = document.querySelectorAll('.kpi-grid .kpi-card');
        if (kpiCards.length) {
            gsap.fromTo(kpiCards,
                { opacity: 0, y: 12 },
                { opacity: 1, y: 0, duration: 0.38, stagger: 0.055, ease: 'power3.out', clearProps: 'transform,opacity' }
            );
        }

        document.addEventListener('change', e => {
            const input = e.target;
            if (!input || (input.type !== 'radio' && input.type !== 'checkbox')) return;
            const pill = input.closest('label');
            if (pill) {
                gsap.fromTo(pill, { scale: 0.94 }, { scale: 1, duration: 0.24, ease: 'back.out(2)', clearProps: 'transform' });
            }
        });
    })();

    // Progressive mobile table-to-card labeling (supports colspan & auto-skips "No" column)
    document.querySelectorAll('table.tbl').forEach(tbl => {
        if (tbl.classList.contains('no-mobile-cards')) return;
        const headers = Array.from(tbl.querySelectorAll('thead th')).map(th => th.textContent.trim());
        if (!headers.length) return;
        tbl.classList.add('tbl-cards');
        const firstIsNum = (headers[0] || '').toLowerCase() === 'no' && !tbl.classList.contains('tbl-checklist');
        tbl.querySelectorAll('tbody tr').forEach(tr => {
            const cells = Array.from(tr.children);
            if (cells.length === 1 && cells[0].hasAttribute('colspan')) return;
            let colIdx = 0;
            cells.forEach((td, i) => {
                const span = Math.max(1, parseInt(td.getAttribute('colspan') || '1', 10));
                const hdr = headers[colIdx] || '';
                if (!td.hasAttribute('data-label')) {
                    td.setAttribute('data-label', span > 1 ? '' : hdr);
                }
                if (firstIsNum && i === 0) {
                    td.classList.add('cell-num');
                }
                const isPrimaryCell = firstIsNum ? i === 1 : i === 0;
                if (isPrimaryCell && !td.classList.contains('cell-primary') && !tbl.classList.contains('tbl-checklist')) {
                    td.classList.add('cell-primary');
                }
                const lastIdx = cells.length - 1;
                const lastHeader = hdr.trim().toLowerCase();
                const hasAction = !!td.querySelector('a.btn, button.btn');
                if (i === lastIdx && (!lastHeader || lastHeader === 'aksi')) {
                    if (hasAction) {
                        td.classList.add('cell-actions');
                    } else if (!td.textContent.trim()) {
                        td.classList.add('cell-empty-action');
                    }
                }
                if (td.classList.contains('r') && !hasAction && /Rp\s*\d/i.test(td.textContent)) {
                    td.classList.add('cell-amount');
                }
                colIdx += span;
            });
        });
    });

    // Table rows stagger entrance (desktop only for snappy mobile INP)
    if (window.innerWidth > 768 && !matchMedia('(prefers-reduced-motion: reduce)').matches) {
        document.querySelectorAll('table.tbl tbody tr').forEach((tr, i) => {
            if (i >= 15) return;
            tr.animate([
                { opacity: 0, transform: 'translateY(6px)' },
                { opacity: 1, transform: 'translateY(0)' }
            ], { duration: 240, delay: i * 25, easing: 'cubic-bezier(0.22, 0.61, 0.36, 1)', fill: 'backwards' });
        });
    }

    // Checklist tick micro-bounce
    document.addEventListener('change', e => {
        if (!e.target.matches('.tick input')) return;
        const lbl = e.target.nextElementSibling;
        if (lbl && lbl.tagName === 'LABEL') {
            lbl.animate([
                { transform: 'scale(1)' },
                { transform: 'scale(1.16)' },
                { transform: 'scale(1.06)' }
            ], { duration: 240, easing: 'cubic-bezier(0.34, 1.56, 0.64, 1)' });
        }
    });

    // Collapsible sidebar groups (Web Animations API)
    (function () {
        const KEY = 'ifpas_nav_groups';
        let saved = {};
        try { saved = JSON.parse(localStorage.getItem(KEY) || '{}'); } catch (e) {}
        document.querySelectorAll('.nav-group[data-group]').forEach(g => {
            const id = g.dataset.group;
            const btn = g.querySelector('.nav-group-btn');
            const box = g.querySelector('.nav-group-items');
            const inner = g.querySelector('.nav-group-inner');
            const chev = g.querySelector('.nav-chev');
            const collapsed = !g.classList.contains('has-active') && saved[id] === false;
            let anim = null;
            let chevAnim = null;

            if (collapsed) {
                g.classList.add('is-collapsed');
                box.style.height = '0px';
                box.style.opacity = '0';
                btn.setAttribute('aria-expanded', 'false');
            } else {
                box.style.height = 'auto';
                box.style.opacity = '1';
            }

            btn.addEventListener('click', () => {
                const opening = g.classList.contains('is-collapsed');
                const startH = box.getBoundingClientRect().height;
                const startOp = parseFloat(getComputedStyle(box).opacity) || (opening ? 0 : 1);

                if (anim) anim.cancel();
                if (chevAnim) chevAnim.cancel();

                if (opening) {
                    g.classList.remove('is-collapsed');
                    btn.setAttribute('aria-expanded', 'true');
                    const endH = inner.scrollHeight;
                    box.style.height = endH + 'px';
                    box.style.opacity = '1';

                    anim = box.animate([
                        { height: startH + 'px', opacity: startOp, transform: 'translateY(-6px)' },
                        { height: endH + 'px', opacity: 1, transform: 'translateY(0)' }
                    ], { duration: 300, easing: 'cubic-bezier(0.22, 0.61, 0.36, 1)' });

                    anim.onfinish = () => {
                        anim = null;
                        if (!g.classList.contains('is-collapsed')) box.style.height = 'auto';
                    };

                    if (chev) {
                        chevAnim = chev.animate([
                            { transform: 'rotate(-90deg)' },
                            { transform: 'rotate(0deg)' }
                        ], { duration: 280, easing: 'cubic-bezier(0.34, 1.56, 0.64, 1)' });
                    }
                } else {
                    g.classList.add('is-collapsed');
                    btn.setAttribute('aria-expanded', 'false');
                    box.style.height = '0px';
                    box.style.opacity = '0';

                    anim = box.animate([
                        { height: startH + 'px', opacity: startOp, transform: 'translateY(0)' },
                        { height: '0px', opacity: 0, transform: 'translateY(-6px)' }
                    ], { duration: 260, easing: 'cubic-bezier(0.22, 0.61, 0.36, 1)' });

                    anim.onfinish = () => { anim = null; };

                    if (chev) {
                        chevAnim = chev.animate([
                            { transform: 'rotate(0deg)' },
                            { transform: 'rotate(-90deg)' }
                        ], { duration: 260, easing: 'cubic-bezier(0.22, 0.61, 0.36, 1)' });
                    }
                }

                saved[id] = opening;
                try { localStorage.setItem(KEY, JSON.stringify(saved)); } catch (e) {}
            });
        });
    })();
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
