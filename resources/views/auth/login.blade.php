<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#1b2150">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <title>Masuk · IFPAS</title>
    <link rel="icon" type="image/png" href="{{ asset('images/favicon-circle.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Merriweather:ital,wght@1,700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/login.css') }}?v={{ filemtime(public_path('css/login.css')) }}">
</head>
<body class="login-body">
    <div class="login-page">
        <div class="login-shell">
            {{-- Mobile Hero Header (App-Grade Institutional Canvas) --}}
            <header class="login-mobile-hero" aria-label="Identitas aplikasi IFPAS">
                <div class="login-hero-emblem">
                    <img src="{{ asset('images/logo-pengayoman-mark.png') }}" alt="Logo Pengayoman">
                </div>
                <div class="login-hero-title">IFPAS</div>
                <p class="login-hero-org">Kementerian Hukum Republik Indonesia</p>
                <div class="login-trust-pill">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/></svg>
                    <span>Portal Resmi Keuangan &amp; Pengadaan</span>
                </div>
            </header>

            {{-- Form Panel (Elevated Rounded Sheet on Mobile, Left Column on Desktop) --}}
            <section class="login-panel" aria-labelledby="loginTitle">
                <div class="login-panel-head">
                    <h1 class="login-title" id="loginTitle">Masuk ke Akun</h1>
                    <p class="login-sub">Gunakan email instansi Anda untuk melanjutkan.</p>
                </div>

                @include('partials.form-errors')

                <form method="POST" action="{{ route('login') }}" id="loginForm" novalidate>
                    @csrf
                    <div class="login-field">
                        <label class="lbl" for="email">Email Instansi</label>
                        <div class="login-input-wrap{{ $errors->has('email') ? ' is-invalid' : '' }}">
                            <span class="login-input-icon" aria-hidden="true">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/></svg>
                            </span>
                            <input id="email" type="email" inputmode="email" autocomplete="email" autocapitalize="none" spellcheck="false" enterkeyhint="next" name="email" value="{{ old('email') }}" required placeholder="nama@kemenkum.go.id" aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}">
                        </div>
                        @error('email')
                            <div class="field-error">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="login-field">
                        <div class="login-label-row">
                            <label class="lbl" for="password">Password</label>
                            @if (Route::has('password.request'))
                                <a href="{{ route('password.request') }}" class="login-forgot">Lupa password?</a>
                            @endif
                        </div>
                        <div class="login-input-wrap{{ $errors->has('password') ? ' is-invalid' : '' }}">
                            <span class="login-input-icon" aria-hidden="true">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                            </span>
                            <input id="password" type="password" autocomplete="current-password" enterkeyhint="done" name="password" required placeholder="Masukkan password" aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}">
                            <button type="button" class="login-eye" id="togglePwd" aria-label="Tampilkan password" aria-pressed="false">
                                <span class="eye-anim" aria-hidden="true">
                                    <svg class="eye-svg eye-is-closed" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 9a10.6 10.6 0 0 0 20 0"/><path d="m15 18-.72-3.25"/><path d="m9 18 .72-3.25"/><path d="m20 15-1.73-2.05"/><path d="m4 15 1.73-2.05"/></svg>
                                    <svg class="eye-svg eye-is-open" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                                </span>
                            </button>
                        </div>
                        @error('password')
                            <div class="field-error">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="login-options">
                        <label class="login-remember">
                            <input type="checkbox" name="remember" @checked(old('remember'))>
                            <span>Ingat sesi saya</span>
                        </label>
                    </div>

                    <button type="submit" class="btn btn-navy login-submit">
                        <span>Masuk</span>
                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
                    </button>
                </form>

                <div class="login-help">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4"/><path d="M12 8h.01"/></svg>
                    <span>Kendala akun atau lupa password? Hubungi Admin Satker.</span>
                </div>

                <footer class="login-foot">
                    <span>&copy; 2026 IFPAS &middot; Kementerian Hukum RI</span>
                </footer>
            </section>

            {{-- Desktop Right Panel --}}
            <aside class="login-side" aria-label="Tentang IFPAS">
                <div>
                    <div class="login-side-head">
                        <div class="login-side-emblem">
                            <img src="{{ asset('images/logo-pengayoman-mark.png') }}" alt="">
                        </div>
                        <span>Balai Harta Peninggalan Medan</span>
                    </div>
                </div>
                <div>
                    <h2 class="login-side-title">Integrated Financial &amp; Procurement Administration System</h2>
                    <p class="login-side-desc">Aplikasi Monitoring dan Pencatatan Penggunaan Anggaran</p>
                    <ul class="login-side-list">
                        <li>Pantau sisa pagu RKAKL dan realisasinya kapan saja</li>
                        <li>Berkas diperiksa berurutan: Staf PPK, PPK, Bendahara, lalu PPSPM</li>
                        <li>Lembar verifikasi, BAST, BAHP, dan BAP langsung bisa dicetak</li>
                    </ul>
                </div>
                <div class="login-side-foot">&copy; 2026 Kementerian Hukum Republik Indonesia</div>
            </aside>
        </div>
    </div>

    <script src="{{ asset('js/gsap.min.js') }}"></script>
    <script>
        (function () {
            var emailEl = document.getElementById('email');
            var pwd = document.getElementById('password');
            var btn = document.getElementById('togglePwd');

            // Auto-focus email hanya pada desktop (pointer halus), agar keyboard mobile tidak langsung menutupi hero
            if (emailEl && window.innerWidth > 860 && window.matchMedia && window.matchMedia('(pointer: fine)').matches && !emailEl.value) {
                emailEl.focus();
            }

            // Mobile keyboard "Next" -> pindah fokus ke password
            if (emailEl && pwd) {
                emailEl.addEventListener('keydown', function (e) {
                    if (e.key === 'Enter' && !pwd.value) {
                        e.preventDefault();
                        pwd.focus();
                    }
                });
            }

            if (btn && pwd) {
                function setEyeState(isOpen) {
                    pwd.type = isOpen ? 'text' : 'password';
                    btn.classList.toggle('is-open', isOpen);
                    btn.setAttribute('aria-pressed', isOpen ? 'true' : 'false');
                    btn.setAttribute('aria-label', isOpen ? 'Sembunyikan password' : 'Tampilkan password');
                }
                function syncEye() {
                    var hasVal = pwd.value.length > 0;
                    btn.classList.toggle('is-visible', hasVal);
                    if (!hasVal && pwd.type === 'text') setEyeState(false);
                }
                pwd.addEventListener('input', syncEye);
                syncEye();
                btn.addEventListener('click', function () {
                    setEyeState(pwd.type === 'password');
                });
            }

            var shell = document.querySelector('.login-shell');
            var hero = document.querySelector('.login-mobile-hero');
            var panel = document.querySelector('.login-panel');
            var form = document.getElementById('loginForm');
            var submitBtn = form ? form.querySelector('.login-submit') : null;
            var reducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

            if (typeof window.gsap !== 'undefined' && !reducedMotion) {
                if (window.innerWidth <= 860 && hero && panel) {
                    gsap.from(hero.children, {
                        opacity: 0,
                        y: 10,
                        duration: 0.42,
                        stagger: 0.06,
                        ease: 'power2.out',
                        clearProps: 'transform,opacity'
                    });
                    gsap.from(panel, {
                        opacity: 0,
                        y: 22,
                        duration: 0.46,
                        delay: 0.08,
                        ease: 'power3.out',
                        clearProps: 'transform,opacity'
                    });
                } else if (shell) {
                    gsap.from(shell, {
                        opacity: 0,
                        y: 14,
                        scale: 0.985,
                        duration: 0.45,
                        ease: 'power3.out',
                        clearProps: 'transform,opacity'
                    });
                }
            }

            if (form) {
                form.addEventListener('submit', function (e) {
                    if (!form.checkValidity()) {
                        e.preventDefault();
                        form.reportValidity();
                        return;
                    }
                    if (form.dataset.submitting === '1') return;
                    form.dataset.submitting = '1';

                    try { sessionStorage.setItem('ifpas_just_logged_in', '1'); } catch (err) {}

                    if (submitBtn) {
                        submitBtn.disabled = true;
                        submitBtn.innerHTML = '<span class="login-spinner-wrap"><svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" class="login-spinner"><path d="M21 12a9 9 0 1 1-6.219-8.56"/></svg>Memverifikasi...</span>';
                    }

                    if (typeof window.gsap === 'undefined' || reducedMotion || !shell) {
                        return;
                    }

                    e.preventDefault();
                    gsap.to(shell, {
                        y: -10,
                        opacity: 0,
                        duration: 0.26,
                        ease: 'power2.in',
                        onComplete: function () {
                            form.submit();
                        }
                    });
                });
            }
        })();
    </script>
</body>
</html>
