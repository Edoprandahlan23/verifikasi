@extends('layouts.app')

@section('title', 'Ubah Password')

@section('content')
<div class="page-head">
    <div>
        <h2 class="h2">Ubah Password</h2>
        <p class="muted">Perbarui password akun Anda secara berkala. Gunakan minimal 10 karakter dengan kombinasi huruf besar, huruf kecil, angka, dan simbol.</p>
    </div>
</div>

<div class="card" style="max-width: 540px;" data-reveal>
    @include('partials.form-errors')

    <form method="POST" action="{{ route('profil.password.ubah') }}">
        @csrf

        <div class="form-group">
            <label class="form-label" for="current_password">Password Saat Ini</label>
            <input class="form-control" type="password" id="current_password" name="current_password" required autocomplete="current-password">
            @error('current_password') <div class="field-error">{{ $message }}</div> @enderror
        </div>

        <div class="form-group">
            <label class="form-label" for="password">Password Baru</label>
            <input class="form-control" type="password" id="password" name="password" required autocomplete="new-password">
            @error('password') <div class="field-error">{{ $message }}</div> @enderror
        </div>

        <div class="form-group">
            <label class="form-label" for="password_confirmation">Konfirmasi Password Baru</label>
            <input class="form-control" type="password" id="password_confirmation" name="password_confirmation" required autocomplete="new-password">
        </div>

        <div style="margin-top: 18px;">
            <button class="btn btn-navy" type="submit">Simpan Password Baru</button>
        </div>
    </form>
</div>
@endsection
