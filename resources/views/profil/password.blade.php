@extends('layouts.app')

@section('title', 'Ubah Password')

@section('content')
@php
    $user = auth()->user();
    $inisial = collect(explode(' ', trim($user->name)))
        ->filter()
        ->take(2)
        ->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))
        ->implode('');
    $peranLabel = \App\Support\Peran::label($user->peran);
@endphp

<div class="page-head">
    <div>
        <h2 class="h2">Ubah Password</h2>
        <p class="muted">Perbarui password akun Anda untuk menjaga keamanan akses aplikasi.</p>
    </div>
</div>

<div class="password-grid" data-reveal>
    <div class="card pw-form-card">
        <div class="pw-card-head">
            <div class="pw-icon-box" aria-hidden="true">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
            </div>
            <div>
                <h3 class="card-title" style="margin:0;">Keamanan Akun</h3>
                <p class="muted" style="font-size:12.5px;margin:2px 0 0;">Masukkan password saat ini lalu tentukan password baru Anda.</p>
            </div>
        </div>

        @include('partials.form-errors')

        <form method="POST" action="{{ route('profil.password.ubah') }}" id="formUbahPassword">
            @csrf

            <div class="field">
                <label class="lbl" for="current_password">Password Saat Ini</label>
                <div class="pw-input-wrap">
                    <input class="in @error('current_password') is-invalid @enderror" type="password" id="current_password" name="current_password" required autocomplete="current-password" placeholder="Masukkan password saat ini">
                    <button type="button" class="pw-toggle" data-target="current_password" aria-label="Tampilkan password saat ini" title="Tampilkan / sembunyikan password">
                        <span class="eye-anim" aria-hidden="true">
                            <svg class="eye-svg eye-is-closed" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 9a10.6 10.6 0 0 0 20 0"/><path d="m15 18-.72-3.25"/><path d="m9 18 .72-3.25"/><path d="m20 15-1.73-2.05"/><path d="m4 15 1.73-2.05"/></svg>
                            <svg class="eye-svg eye-is-open" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                        </span>
                    </button>
                </div>
                @error('current_password') <div class="field-error">{{ $message }}</div> @enderror
            </div>

            <div class="field">
                <label class="lbl" for="password">Password Baru</label>
                <div class="pw-input-wrap">
                    <input class="in @error('password') is-invalid @enderror" type="password" id="password" name="password" required autocomplete="new-password" placeholder="Masukkan password baru">
                    <button type="button" class="pw-toggle" data-target="password" aria-label="Tampilkan password baru" title="Tampilkan / sembunyikan password">
                        <span class="eye-anim" aria-hidden="true">
                            <svg class="eye-svg eye-is-closed" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 9a10.6 10.6 0 0 0 20 0"/><path d="m15 18-.72-3.25"/><path d="m9 18 .72-3.25"/><path d="m20 15-1.73-2.05"/><path d="m4 15 1.73-2.05"/></svg>
                            <svg class="eye-svg eye-is-open" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                        </span>
                    </button>
                </div>
                @error('password') <div class="field-error">{{ $message }}</div> @enderror
            </div>

            <div class="field">
                <label class="lbl" for="password_confirmation">Konfirmasi Password Baru</label>
                <div class="pw-input-wrap">
                    <input class="in" type="password" id="password_confirmation" name="password_confirmation" required autocomplete="new-password" placeholder="Ulangi password baru">
                    <button type="button" class="pw-toggle" data-target="password_confirmation" aria-label="Tampilkan konfirmasi password baru" title="Tampilkan / sembunyikan password">
                        <span class="eye-anim" aria-hidden="true">
                            <svg class="eye-svg eye-is-closed" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 9a10.6 10.6 0 0 0 20 0"/><path d="m15 18-.72-3.25"/><path d="m9 18 .72-3.25"/><path d="m20 15-1.73-2.05"/><path d="m4 15 1.73-2.05"/></svg>
                            <svg class="eye-svg eye-is-open" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                        </span>
                    </button>
                </div>
                <div class="hint pw-match-hint" id="pwMatchHint" aria-live="polite" style="display:none;"></div>
            </div>

            <div class="pw-actions">
                <button class="btn btn-navy" type="submit">Simpan Password Baru</button>
                <a class="btn btn-outline" href="{{ url()->previous() === url()->current() ? route('dashboard') : url()->previous() }}">Batal</a>
            </div>
        </form>
    </div>

    <aside class="card pw-side-card">
        <div class="pw-account-summary">
            <div class="avatar pw-avatar">{{ $inisial ?: 'U' }}</div>
            <div class="pw-account-meta">
                <b>{{ $user->name }}</b>
                <span>{{ $peranLabel }}</span>
                <small>{{ $user->email }}</small>
            </div>
        </div>

        <div class="pw-side-divider"></div>

        <div class="pw-tips">
            <h4>Catatan</h4>
            <ul>
                <li>Password baru harus berbeda dari password saat ini.</li>
                <li>Pastikan kolom konfirmasi sama persis dengan password baru.</li>
                <li>Jangan bagikan password akun Anda kepada orang lain.</li>
            </ul>
        </div>
    </aside>
</div>

<script>
(function () {
    document.querySelectorAll('.pw-input-wrap').forEach(function (wrap) {
        var input = wrap.querySelector('input');
        var btn = wrap.querySelector('.pw-toggle');
        if (!input || !btn) return;
        function setState(isOpen) {
            input.type = isOpen ? 'text' : 'password';
            btn.classList.toggle('is-open', isOpen);
            btn.setAttribute('aria-pressed', isOpen ? 'true' : 'false');
            btn.setAttribute('aria-label', isOpen ? 'Sembunyikan password' : 'Tampilkan password');
        }
        function syncToggle() {
            var hasVal = input.value.length > 0;
            wrap.classList.toggle('has-value', hasVal);
            if (!hasVal && input.type === 'text') setState(false);
        }
        input.addEventListener('input', syncToggle);
        btn.addEventListener('click', function () {
            setState(input.type === 'password');
        });
        syncToggle();
    });

    var pw = document.getElementById('password');
    var pwc = document.getElementById('password_confirmation');
    var hint = document.getElementById('pwMatchHint');
    function checkMatch() {
        if (!pw || !pwc || !hint) return;
        if (pwc.value === '') {
            hint.style.display = 'none';
            pwc.classList.remove('is-invalid');
            return;
        }
        var ok = pw.value === pwc.value;
        hint.style.display = 'block';
        hint.textContent = ok ? 'Konfirmasi password cocok.' : 'Konfirmasi password belum cocok.';
        hint.classList.toggle('is-ok', ok);
        hint.classList.toggle('is-err', !ok);
        pwc.classList.toggle('is-invalid', !ok);
    }
    if (pw) pw.addEventListener('input', checkMatch);
    if (pwc) pwc.addEventListener('input', checkMatch);
})();
</script>
@endsection
