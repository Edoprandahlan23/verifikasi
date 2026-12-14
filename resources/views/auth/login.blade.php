<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk · IFPAS</title>
    <link rel="icon" type="image/png" href="{{ asset('images/favicon-circle.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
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
        }
        .in-wrap input {
            flex: 1;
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
        .showcase h2 {
            font-size: 1.55rem;
            font-weight: 800;
            color: #0f296b;
            line-height: 1.3;
            margin-bottom: 10px;
        }
        .showcase p {
            font-size: .92rem;
            color: #475569;
            max-width: 360px;
            line-height: 1.55;
            margin-bottom: 24px;
        }
        .illus { width: 100%; max-width: 320px; height: auto; }
        @media (max-width: 840px) {
            .shell { grid-template-columns: 1fr; padding: 18px; }
            .showcase { display: none; }
        }
    </style>
</head>
<body>
    <div class="shell">
        <div class="login-card">
            <h1 class="title">Masuk</h1>
            <p class="sub">Silakan masuk menggunakan akun Anda.</p>

            @if ($errors->any())
                <div class="err-box">{{ $errors->first() }}</div>
            @endif

            <form method="POST" action="{{ route('login') }}">
                @csrf
                <div class="field">
                    <label class="lbl" for="email">Email</label>
                    <div class="in-wrap">
                        <span class="in-ico">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/></svg>
                        </span>
                        <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus placeholder="nama@kemenkum.go.id">
                    </div>
                </div>

                <div class="field">
                    <label class="lbl" for="password">Password</label>
                    <div class="in-wrap">
                        <span class="in-ico">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                        </span>
                        <input id="password" type="password" name="password" required placeholder="••••••••">
                        <button type="button" class="eye-btn" onclick="var p=document.getElementById('password'); p.type=p.type==='password'?'text':'password';" aria-label="Tampilkan password">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                        </button>
                    </div>
                </div>

                <label class="remember">
                    <input type="checkbox" name="remember" @checked(old('remember'))>
                    <span>Ingat saya</span>
                </label>

                <button type="submit" class="btn-submit">Masuk ke Dashboard</button>
            </form>
        </div>

        <div class="showcase">
            <div class="showcase-logo">
                <img src="{{ asset('images/favicon-circle.png') }}" alt="Pengayoman">
            </div>
            <h2>Selamat Datang di IFPAS</h2>
            <p>Sistem Manajemen Anggaran, Pengadaan, dan Verifikasi Pertanggungjawaban Terpadu.</p>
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
</body>
</html>
