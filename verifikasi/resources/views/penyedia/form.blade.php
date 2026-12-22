@extends('layouts.app')

@section('title', $penyedia ? 'Ubah Penyedia' : 'Tambah Penyedia')

@section('content')
@php $v = fn ($k) => old($k, $penyedia->$k ?? ''); @endphp
<div class="page-head">
    <div>
        <h2 class="h2">{{ $penyedia ? 'Ubah Data Penyedia' : 'Tambah Data Penyedia' }}</h2>
        <p class="muted">Data NPWP, status PKP, dan rekening bank digunakan untuk kontrak &amp; perhitungan pajak.</p>
    </div>
    <a class="btn btn-outline" href="{{ route('penyedia.index') }}">&larr; Kembali</a>
</div>

<form class="card" method="POST" action="{{ $penyedia ? route('penyedia.update', $penyedia) : route('penyedia.store') }}">
    @csrf
    @if ($penyedia) @method('PUT') @endif

    <div class="field">
        <label class="lbl" for="nama">Nama Penyedia / Perusahaan</label>
        <input class="in @error('nama') is-invalid @enderror" id="nama" name="nama" value="{{ $v('nama') }}" maxlength="255" required placeholder="Contoh: PT Maju Jaya">
        @error('nama') <div class="field-error">{{ $message }}</div> @enderror
    </div>

    <div class="form-grid-2">
        <div class="field">
            <label class="lbl" for="npwp">NPWP</label>
            <input class="in @error('npwp') is-invalid @enderror" id="npwp" name="npwp" inputmode="numeric" value="{{ $v('npwp') }}" maxlength="30" placeholder="Contoh: 01.234.567.8-901.000">
            @error('npwp') <div class="field-error">{{ $message }}</div> @enderror
        </div>
        <div class="field field-checkbox-align">
            <label class="pkp-toggle-lbl" style="display:flex; align-items:center; gap:10px; cursor:pointer; min-height:44px;">
                <input type="checkbox" name="is_pkp" value="1" style="width:18px; height:18px; accent-color:var(--navy-900);" @checked(old('is_pkp', $penyedia->is_pkp ?? false))>
                <span>Pengusaha Kena Pajak (PKP)</span>
            </label>
        </div>
    </div>

    <div class="field">
        <label class="lbl" for="alamat">Alamat</label>
        <textarea class="in" id="alamat" name="alamat" rows="2" maxlength="1000">{{ $v('alamat') }}</textarea>
    </div>

    <div class="form-grid-2">
        <div class="field">
            <label class="lbl" for="nama_bank">Nama Bank</label>
            <input class="in" id="nama_bank" name="nama_bank" value="{{ $v('nama_bank') }}" maxlength="100" placeholder="Contoh: Bank Mandiri">
        </div>
        <div class="field">
            <label class="lbl" for="nomor_rekening">Nomor Rekening</label>
            <input class="in" id="nomor_rekening" name="nomor_rekening" inputmode="numeric" value="{{ $v('nomor_rekening') }}" maxlength="100">
        </div>
    </div>

    <div class="form-grid-2">
        <div class="field">
            <label class="lbl" for="atas_nama_rekening">Atas Nama Rekening</label>
            <input class="in" id="atas_nama_rekening" name="atas_nama_rekening" value="{{ $v('atas_nama_rekening') }}" maxlength="255">
        </div>
        <div class="field">
            <label class="lbl" for="kontak">Kontak / Telepon</label>
            <input class="in" id="kontak" name="kontak" type="tel" inputmode="tel" value="{{ $v('kontak') }}" maxlength="100">
        </div>
    </div>

    <div class="decide">
        <button class="btn btn-navy" type="submit">Simpan</button>
        <a class="btn btn-outline" href="{{ route('penyedia.index') }}">Batal</a>
    </div>
</form>
@endsection
