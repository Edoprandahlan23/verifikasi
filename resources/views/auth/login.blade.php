<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#1b2150">
    <title>Masuk · IFPAS</title>
    <link rel="icon" type="image/png" href="{{ asset('images/favicon-circle.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        button, input, label, a { touch-action: manipulation; }
        body {
            font-family: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif;
            min-height: 100vh;
            min-height: 100dvh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: calc(20px + env(safe-area-inset-top, 0px)) 20px calc(20px + env(safe-area-inset-bottom, 0px));
            background: linear-gradient(135deg, #d8f3ff 0%, #e2ecff 48%, #c7d9ff 100%);
            color: #0f172a;
        }
        .shell {
            width: 100%;
            max-width: 980px;
            background: rgba(255, 255, 255, .48);
            backdrop-filter: blur(18px);
            border: 1px solid rgba(255, 255, 255, .85);
            border-radius: 28px;
            padding: 28px;
            box-shadow: 0 28px 60px rgba(15, 23, 42, .12);
            display: grid;
            grid-template-columns: 400px 1fr;
            gap: 28px;
            align-items: center;
        }
        .login-card {
            background: #ffffff;
            border-radius: 22px;
            padding: 34px 30px;
            box-shadow: 0 18px 40px rgba(30, 58, 138, .10);
        }
        .brand-mini {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 22px;
        }
        .brand-mini img { width: 32px; height: 32px; object-fit: contain; }
        .brand-mini b { font-size: 1rem; color: #1e3a8a; letter-spacing: .02em; }
        .brand-mini small { display: block; font-size: .72rem; color: #64748b; font-weight: 600; }
        .title {
            font-size: 1.45rem;
            font-weight: 800;
            color: #1e3a8a;
            margin-bottom: 6px;
        }
        .sub {
            font-size: .88rem;
            color: #64748b;
            margin-bottom: 22px;
        }
        .err-box {
            background: #fef2f2;
            border: 1px solid #fecaca;
            color: #b91c1c;
            font-size: .85rem;
            padding: 10px 12px;
            border-radius: 12px;
            margin-bottom: 16px;
        }
        .field { margin-bottom: 16px; }
        .lbl {
            display: block;
            font-size: .82rem;
            font-weight: 700;
            color: #334155;
            margin-bottom: 6px;
        }
        .in-wrap {
            display: flex;
            align-items: center;
            border: 1.5px solid #cbd5e1;
            border-radius: 12px;
            background: #f8fafc;
            transition: border-color .15s, box-shadow .15s, background .15s;
            overflow: hidden;
        }
        .in-wrap:focus-within {
            border-color: #2563eb;
            background: #fff;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, .14);
        }
        .in-ico {
            padding: 0 12px;
            color: #64748b;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        .in-wrap input {
            flex: 1;
            min-width: 0;
            width: 100%;
            border: none;
            background: transparent;
            padding: 12px 12px 12px 0;
            font-size: .94rem;
            font-family: inherit;
            color: #0f172a;
            outline: none;
        }
        .eye-btn {
            background: none;
            border: none;
            padding: 0 12px;
            color: #64748b;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        .remember {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: .86rem;
            color: #475569;
            margin: 6px 0 22px;
            cursor: pointer;
            user-select: none;
        }
        .remember input { width: 16px; height: 16px; accent-color: #1d4ed8; }
        .btn-submit {
            width: 100%;
            border: none;
            border-radius: 999px;
            padding: 13px 18px;
            font-size: .95rem;
            font-weight: 700;
            font-family: inherit;
            color: #fff;
            cursor: pointer;
            background: linear-gradient(90deg, #1d4ed8 0%, #0284c7 55%, #06b6d4 100%);
            box-shadow: 0 10px 22px rgba(29, 78, 216, .28);
            transition: transform .12s, box-shadow .15s;
        }
        .btn-submit:hover {
            transform: translateY(-1px);
            box-shadow: 0 14px 26px rgba(29, 78, 216, .34);
        }
        .showcase {
            padding: 20px 24px;
            text-align: center;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
        }
        .showcase-logo {
            width: 72px;
            height: 72px;
            border-radius: 50%;
            background: #0f296b;
            border: 3px solid #ffffff;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 12px 28px rgba(30, 58, 138, .22);
            margin-bottom: 18px;
            overflow: hidden;
        }
        .showcase-logo img { width: 100%; height: 100%; object-fit: cover; }
        .showcase-eyebrow {
            font-family: 'Plus Jakarta Sans', system-ui, sans-serif;
            font-size: .72rem;
            font-weight: 700;
            letter-spacing: .18em;
            text-transform: uppercase;
            color: #1d4ed8;
            margin-bottom: 4px;
        }
        .showcase h2 {
            font-family: 'Outfit', 'Plus Jakarta Sans', system-ui, sans-serif;
            font-size: 2.25rem;
            font-weight: 800;
            letter-spacing: .06em;
            color: #0f296b;
            line-height: 1.1;
            margin-bottom: 10px;
        }
        .showcase p {
            font-size: .92rem;
            font-weight: 500;
            font-style: italic;
            color: #475569;
            max-width: 360px;
            line-height: 1.6;
            margin-bottom: 24px;
        }
        .illus { width: 100%; max-width: 320px; height: auto; }
        .mobile-hero {
            display: none;
        }
        .mobile-foot {
            display: none;
        }
        @media (max-width: 840px) {
            body {
                display: block;
                padding: 0;
                background: #ffffff;
                min-height: 100vh;
                min-height: 100dvh;
            }
            .shell {
                display: flex;
                flex-direction: column;
                min-height: 100vh;
                min-height: 100dvh;
                max-width: none;
                padding: 0;
                gap: 0;
                border: 0;
                border-radius: 0;
                background: transparent;
                backdrop-filter: none;
                box-shadow: none;
                align-items: stretch;
            }
            .showcase { display: none; }

            .mobile-hero {
                display: flex;
                flex-direction: column;
                align-items: center;
                text-align: center;
                background: linear-gradient(160deg, #1b2150 0%, #141941 65%, #1e3a8a 100%);
                color: #ffffff;
                padding: calc(32px + env(safe-area-inset-top, 0px)) 24px 48px;
                position: relative;
                overflow: hidden;
            }
            .mobile-hero::after {
                content: "";
                position: absolute;
                width: 240px;
                height: 240px;
                border-radius: 50%;
                background: radial-gradient(circle, rgba(56, 189, 248, .20) 0%, rgba(56, 189, 248, 0) 70%);
                top: -80px;
                right: -60px;
                pointer-events: none;
            }
            .mobile-hero-logo {
                width: 62px;
                height: 62px;
                border-radius: 50%;
                background: rgba(255, 255, 255, .12);
                border: 2px solid rgba(255, 255, 255, .35);
                display: flex;
                align-items: center;
                justify-content: center;
                overflow: hidden;
                box-shadow: 0 10px 24px rgba(0, 0, 0, .25);
                margin-bottom: 12px;
                position: relative;
                z-index: 1;
            }
            .mobile-hero-logo img {
                width: 100%;
                height: 100%;
                object-fit: cover;
            }
            .mobile-hero b {
                font-size: 1.25rem;
                font-weight: 800;
                letter-spacing: .04em;
                line-height: 1.2;
                position: relative;
                z-index: 1;
            }
            .mobile-hero small {
                display: block;
                font-size: .82rem;
                color: #cbd5e1;
                font-weight: 500;
                margin-top: 4px;
                max-width: 280px;
                line-height: 1.4;
                position: relative;
                z-index: 1;
            }

            .login-card {
                flex: 1;
                display: flex;
                flex-direction: column;
                width: 100%;
                max-width: 480px;
                margin: -24px auto 0;
                background: #ffffff;
                border-radius: 26px 26px 0 0;
                padding: 28px 22px calc(24px + env(safe-area-inset-bottom, 0px));
                box-shadow: 0 -8px 28px rgba(15, 23, 42, .12);
                position: relative;
                z-index: 2;
            }
            .title {
                font-size: 1.35rem;
                color: #151a3d;
            }
            .sub {
                font-size: .88rem;
                margin-bottom: 22px;
            }
            .field {
                margin-bottom: 16px;
            }
            .lbl {
                font-size: .85rem;
                margin-bottom: 7px;
            }
            .in-wrap {
                min-height: 50px;
                border-radius: 14px;
            }
            .in-ico {
                padding: 0 12px 0 14px;
            }
            .in-wrap input {
                font-size: 16px;
                padding: 13px 10px 13px 0;
            }
            .eye-btn {
                min-width: 46px;
                min-height: 46px;
                padding: 0 12px;
            }
            .remember {
                min-height: 44px;
                margin: 2px 0 20px;
                font-size: .9rem;
            }
            .remember input {
                width: 20px;
                height: 20px;
            }
            .btn-submit {
                min-height: 50px;
                font-size: 1rem;
                border-radius: 14px;
                background: linear-gradient(90deg, #1b2150 0%, #1d4ed8 100%);
                box-shadow: 0 8px 20px rgba(27, 33, 80, .24);
            }
            .btn-submit:active {
                transform: scale(.98);
            }
            .mobile-foot {
                display: block;
                margin-top: auto;
                padding-top: 28px;
                text-align: center;
                font-size: .78rem;
                color: #94a3b8;
                font-weight: 500;
            }
        }
    </style>
</head>
<body>
    <div class="shell">
        <div class="mobile-hero">
            <div class="mobile-hero-logo">
                <img src="{{ asset('images/favicon-circle.png') }}" alt="Pengayoman">
            </div>
            <b>IFPAS</b>
            <small>Integrated Financial &amp; Procurement Administration System</small>
        </div>

        <div class="login-card">
            <h1 class="title">Masuk</h1>
            <p class="sub">Silakan masuk menggunakan akun Anda.</p>

            @if ($errors->any())
                <div class="err-box" role="alert">{{ $errors->first() }}</div>
            @endif

            <form method="POST" action="{{ route('login') }}">
                @csrf
                <div class="field">
                    <label class="lbl" for="email">Email</label>
                    <div class="in-wrap">
                        <span class="in-ico" aria-hidden="true">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/></svg>
                        </span>
                        <input id="email" type="email" inputmode="email" autocomplete="email" name="email" value="{{ old('email') }}" required autofocus placeholder="nama@kemenkum.go.id">
                    </div>
                </div>

                <div class="field">
                    <label class="lbl" for="password">Password</label>
                    <div class="in-wrap">
                        <span class="in-ico" aria-hidden="true">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                        </span>
                        <input id="password" type="password" autocomplete="current-password" name="password" required placeholder="••••••••">
                        <button type="button" class="eye-btn" id="togglePwd" aria-label="Tampilkan password" aria-pressed="false">
                            <svg id="eyeOpen" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                            <svg id="eyeClosed" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="display:none;"><path d="M9.88 9.88a3 3 0 1 0 4.24 4.24"/><path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c7 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68"/><path d="M6.61 6.61A13.526 13.526 0 0 0 2 12s3 7 10 7a9.74 9.74 0 0 0 5.39-1.61"/><line x1="2" x2="22" y1="2" y2="22"/></svg>
                        </button>
                    </div>
                </div>

                <label class="remember">
                    <input type="checkbox" name="remember" @checked(old('remember'))>
                    <span>Ingat saya</span>
                </label>

                <button type="submit" class="btn-submit">Masuk ke Dashboard</button>
            </form>

            <div class="mobile-foot">&copy; 2026 IFPAS &middot; Kementerian Hukum</div>
        </div>

        <div class="showcase">
            <div class="showcase-logo">
                <img src="{{ asset('images/favicon-circle.png') }}" alt="Pengayoman">
            </div>
            <div class="showcase-eyebrow">Selamat Datang di</div>
            <h2>IFPAS</h2>
            <p>Integrated Financial &amp; Procurement Administration System</p>
            <svg class="illus" viewBox="0 0 360 220" fill="none" xmlns="http://www.w3.org/2000/svg">
                <rect x="35" y="145" width="290" height="45" rx="14" fill="rgba(255,255,255,0.65)"/>
                <rect x="65" y="105" width="32" height="55" rx="6" fill="#93c5fd"/>
                <rect x="110" y="82" width="32" height="78" rx="6" fill="#60a5fa"/>
                <rect x="155" y="58" width="32" height="102" rx="6" fill="#3b82f6"/>
                <rect x="200" y="34" width="32" height="126" rx="6" fill="#1d4ed8"/>
                <rect x="225" y="65" width="95" height="72" rx="12" fill="#0f296b" stroke="#fff" stroke-width="3"/>
                <path d="M245 92h55M245 106h38" stroke="#38bdf8" stroke-width="4" stroke-linecap="round"/>
                <circle cx="292" cy="116" r="10" fill="#10b981"/>
                <path d="m288 116 3 3 5-6" stroke="#fff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
        </div>
    </div>
    <script>
        (function () {
            var btn = document.getElementById('togglePwd');
            var pwd = document.getElementById('password');
            var openIco = document.getElementById('eyeOpen');
            var closedIco = document.getElementById('eyeClosed');
            if (!btn || !pwd) return;
            btn.addEventListener('click', function () {
                var show = pwd.type === 'password';
                pwd.type = show ? 'text' : 'password';
                btn.setAttribute('aria-pressed', show ? 'true' : 'false');
                btn.setAttribute('aria-label', show ? 'Sembunyikan password' : 'Tampilkan password');
                if (openIco) openIco.style.display = show ? 'none' : 'block';
                if (closedIco) closedIco.style.display = show ? 'block' : 'none';
            });
        })();
    </script>
</body>
</html>
