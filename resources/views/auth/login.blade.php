<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login | Web Verifikasi</title>
    <link rel="icon" type="image/png" href="{{ asset('images/favicon-circle.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: "Plus Jakarta Sans", "Segoe UI", system-ui, sans-serif;
            min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 24px;
            color: #1b2150; background: linear-gradient(160deg, #ffffff 0%, #f3f6fd 55%, #fff6e6 100%);
        }
        .wrap { width: 100%; max-width: 440px; text-align: center; }
        .logo { width: 72px; height: 72px; border-radius: 6px; display: block; margin: 0 auto 20px; object-fit: contain; background: #1b2a5c; }
        h1 { font-size: 34px; line-height: 1.2; font-weight: 800; color: #151a3d; }
        .sub { margin-top: 10px; font-size: 16px; color: #5b6385; }
        .card { margin-top: 28px; background: #fff; border-radius: 22px; padding: 28px 28px 30px; text-align: left; box-shadow: 0 10px 40px rgba(27,33,80,.10); border: 1px solid #eef0f7; }
        label.lbl { display: block; font-size: 16px; font-weight: 600; margin-bottom: 8px; color: #2a3160; }
        .field { position: relative; margin-bottom: 20px; }
        .field svg.ic { position: absolute; left: 14px; top: 50%; transform: translateY(-50%); width: 16px; height: 16px; color: #8b93b5; pointer-events: none; }
        .field input { width: 100%; height: 50px; padding: 0 42px 0 40px; border: 1px solid #e3e7f3; background: #eaf0fd; border-radius: 12px; font: inherit; font-size: 17px; color: #1b2150; outline: none; transition: border-color .15s, box-shadow .15s; }
        .field input:focus { border-color: #1b2150; box-shadow: 0 0 0 3px rgba(27,33,80,.15); }
        .toggle { position: absolute; right: 12px; top: 50%; transform: translateY(-50%); background: none; border: 0; cursor: pointer; color: #8b93b5; padding: 4px; display: flex; }
        .toggle svg { width: 18px; height: 18px; }
        .remember { display: flex; align-items: center; gap: 8px; font-size: 16px; color: #4a5278; margin: -4px 0 20px; }
        .remember input { width: 18px; height: 18px; }
        .btn { width: 100%; height: 54px; border: 0; border-radius: 12px; background: #1b2150; color: #fff; font: inherit; font-size: 18px; font-weight: 700; cursor: pointer; transition: background .15s; }
        .btn:hover { background: #121739; }
        .error { background: #fdecec; color: #b42318; border: 1px solid #f9c9c9; border-radius: 10px; padding: 10px 12px; font-size: 16px; margin-bottom: 18px; }
        .foot { margin-top: 18px; font-size: 15px; color: #8b93b5; }
    </style>
</head>
<body>
    <div class="wrap">
        <img class="logo" src="{{ asset('images/logo-pengayoman.png') }}" alt="Logo Pengayoman">

        <h1>Web Verifikasi<br>Pertanggungjawaban</h1>
        <p class="sub">Silakan masuk untuk melanjutkan</p>

        <form class="card" method="POST" action="{{ route('login') }}">
            @csrf

            @if ($errors->any())
                <div class="error">{{ $errors->first() }}</div>
            @endif

            <label class="lbl" for="email">Alamat Email</label>
            <div class="field">
                <svg class="ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username">
            </div>

            <label class="lbl" for="password">Kata Sandi</label>
            <div class="field">
                <svg class="ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                <input id="password" type="password" name="password" required autocomplete="current-password">
                <button type="button" class="toggle" id="togglePw" aria-label="Tampilkan sandi">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                </button>
            </div>

            <label class="remember">
                <input type="checkbox" name="ingat" value="1"> Ingat saya
            </label>

            <button type="submit" class="btn">Masuk ke Dashboard</button>
        </form>

        <p class="foot">Staf PPK &bull; PPK &bull; Bendahara &bull; PPSPM</p>
    </div>

    <script>
        document.getElementById('togglePw').addEventListener('click', function () {
            var p = document.getElementById('password');
            p.type = p.type === 'password' ? 'text' : 'password';
        });
    </script>
</body>
</html>
