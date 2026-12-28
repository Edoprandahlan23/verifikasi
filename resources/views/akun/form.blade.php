@extends('layouts.app')

@section('title', $akun ? 'Ubah Akun' : 'Tambah Akun')

@section('content')
@php $v = fn ($k) => old($k, $akun->$k ?? ''); @endphp
<div class="page-head">
    <div>
        <h2 class="h2">{{ $akun ? 'Ubah Data Akun' : 'Tambah Akun Baru' }}</h2>
        <p class="muted">Password wajib diisi untuk akun baru. Pada akun yang sudah ada, kosongkan bila tidak ingin mengubah password.</p>
    </div>
    <a class="btn btn-outline" href="{{ route('akun.index') }}">&larr; Kembali</a>
</div>

<form class="card" method="POST" action="{{ $akun ? route('akun.update', $akun) : route('akun.store') }}">
    @csrf
    @if ($akun) @method('PUT') @endif

    <div class="field">
        <label class="lbl" for="name">Nama Lengkap</label>
        <input class="in @error('name') is-invalid @enderror" id="name" name="name" value="{{ $v('name') }}" maxlength="255" required>
        @error('name') <div class="field-error">{{ $message }}</div> @enderror
    </div>

    <div class="field">
        <label class="lbl" for="email">Email</label>
        <input class="in @error('email') is-invalid @enderror" id="email" type="email" name="email" value="{{ $v('email') }}" maxlength="255" required>
        @error('email') <div class="field-error">{{ $message }}</div> @enderror
    </div>

    <div class="field">
        <label class="lbl" for="peran">Peran</label>
        <select class="in @error('peran') is-invalid @enderror" id="peran" name="peran" required>
            @foreach (\App\Support\Peran::SEMUA as $p)
                <option value="{{ $p }}" @selected($v('peran') === $p)>{{ \App\Support\Peran::label($p) }}</option>
            @endforeach
        </select>
        @error('peran') <div class="field-error">{{ $message }}</div> @enderror
    </div>

    <div class="field">
        <label class="lbl" for="password">{{ $akun ? 'Password Baru (opsional)' : 'Password' }}</label>
        <input class="in @error('password') is-invalid @enderror" id="password" type="password" name="password" minlength="8" autocomplete="new-password" @if (! $akun) required @endif>
        @error('password') <div class="field-error">{{ $message }}</div> @enderror
    </div>

    <div class="form-actions">
        <button class="btn btn-navy" type="submit">Simpan</button>
    </div>
</form>

@if ($akun)
<div class="card" style="margin-top:14px;">
    <h3 class="card-title">Specimen Tanda Tangan</h3>
    <p class="muted" style="font-size:13px;margin-bottom:12px;">Dikelola terpusat oleh Admin. Format PNG/JPG (maks. 2 MB).</p>
    @if ($akun->ttd_path && \Illuminate\Support\Facades\Storage::disk('local')->exists($akun->ttd_path))
        <div style="margin-bottom:12px;padding:10px;border:1px solid var(--border);border-radius:8px;display:inline-block;background:#fff;">
            <img src="{{ route('akun.ttd.gambar', $akun) }}" alt="TTD {{ $akun->name }}" style="max-height:90px;max-width:240px;">
        </div>
    @endif
    <form method="POST" action="{{ route('akun.ttd.simpan', $akun) }}" enctype="multipart/form-data" style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
        @csrf
        <input class="in" type="file" name="ttd" accept=".png,.jpg,.jpeg" required style="max-width:300px;">
        <button class="btn btn-navy btn-sm" type="submit">Unggah TTD</button>
    </form>
    @if ($akun->ttd_path)
        <form method="POST" action="{{ route('akun.ttd.hapus', $akun) }}" onsubmit="return confirm('Hapus specimen tanda tangan akun ini?');" style="margin-top:8px;">
            @csrf @method('DELETE')
            <button class="btn btn-outline btn-sm" type="submit" style="color:var(--err);">Hapus TTD</button>
        </form>
    @endif
</div>
@endif
@endsection
