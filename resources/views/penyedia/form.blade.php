@extends('layouts.app')

@section('title', $penyedia ? 'Ubah Penyedia' : 'Tambah Penyedia')

@section('content')
@php $v = fn ($k) => old($k, $penyedia->$k ?? ''); @endphp
<div class="page-head">
    <div>
        <h2 class="h2">{{ $penyedia ? 'Ubah Data Penyedia' : 'Tambah Data Penyedia' }}</h2>
        <p class="muted">Data NPWP, status PKP, dan rekening bank digunakan untuk kontrak &amp; perhitungan pajak.</p>
    </div>
</div>

<form class="card" method="POST" action="{{ $penyedia ? route('penyedia.update', $penyedia) : route('penyedia.store') }}" style="max-width:720px">
    @csrf
    @if ($penyedia) @method('PUT') @endif

    <div class="field">
        <label class="lbl" for="nama">Nama Penyedia / Perusahaan</label>
        <input class="in" id="nama" name="nama" value="{{ $v('nama') }}" maxlength="255" required placeholder="Contoh: PT Maju Jaya">
    </div>

    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
        <div class="field">
            <label class="lbl" for="npwp">NPWP</label>
            <input class="in" id="npwp" name="npwp" value="{{ $v('npwp') }}" maxlength="30" placeholder="Contoh: 01.234.567.8-901.000">
        </div>
        <div class="field" style="display:flex; align-items:center; padding-top:24px;">
            <label style="display:flex; align-items:center; gap:8px; cursor:pointer;">
                <input type="checkbox" name="is_pkp" value="1" @checked(old('is_pkp', $penyedia->is_pkp ?? false))>
                <span>Pengusaha Kena Pajak (PKP)</span>
            </label>
        </div>
    </div>

    <div class="field">
        <label class="lbl" for="alamat">Alamat</label>
        <textarea class="in" id="alamat" name="alamat" rows="2" maxlength="1000">{{ $v('alamat') }}</textarea>
    </div>

    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
        <div class="field">
            <label class="lbl" for="nama_bank">Nama Bank</label>
            <input class="in" id="nama_bank" name="nama_bank" value="{{ $v('nama_bank') }}" maxlength="100" placeholder="Contoh: Bank Mandiri">
        </div>
        <div class="field">
            <label class="lbl" for="nomor_rekening">Nomor Rekening</label>
            <input class="in" id="nomor_rekening" name="nomor_rekening" value="{{ $v('nomor_rekening') }}" maxlength="100">
        </div>
    </div>

    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
        <div class="field">
            <label class="lbl" for="atas_nama_rekening">Atas Nama Rekening</label>
            <input class="in" id="atas_nama_rekening" name="atas_nama_rekening" value="{{ $v('atas_nama_rekening') }}" maxlength="255">
        </div>
        <div class="field">
            <label class="lbl" for="kontak">Kontak / Telepon</label>
            <input class="in" id="kontak" name="kontak" value="{{ $v('kontak') }}" maxlength="100">
        </div>
    </div>

    <div class="decide">
        <button class="btn btn-navy" type="submit">Simpan</button>
        <a class="btn btn-outline" href="{{ route('penyedia.index') }}">Batal</a>
    </div>
</form>
@endsection
