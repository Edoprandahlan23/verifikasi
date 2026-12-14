@extends('layouts.app')

@section('title', 'Detail RO/KRO')

@section('content')
@php
    $rupiah = fn ($n) => 'Rp '.number_format((float) $n, 0, ',', '.');
    $punya = \App\Support\Peran::bolehKelolaRkakl(auth()->user()->peran);
@endphp

<div class="page-head">
    <div>
        <h2 class="h2">{{ $ro->kode }} &middot; {{ $ro->nama }}</h2>
        <p class="muted">Nominal terbaru <b>{{ $rupiah($ro->pagu) }}</b> &middot; Status: {{ $ro->statusLabel() }}</p>
    </div>
    <a class="btn btn-outline" href="{{ route('rkakl.index') }}">← Kembali</a>
</div>

@if ($ro->status === 'void_diajukan')
    <div class="note-box">Void diajukan dengan alasan: “{{ $ro->alasan_void }}”. Menunggu validasi PPK.</div>
@elseif ($ro->status === 'void')
    <div class="note-box">RO/KRO ini sudah di-void. Alasan: “{{ $ro->alasan_void }}”. Tidak dapat dipakai untuk transaksi baru.</div>
@elseif ($ro->alasan_tolak_void)
    <div class="note-box">Pengajuan void terakhir ditolak PPK: “{{ $ro->alasan_tolak_void }}”.</div>
@endif

@if ($ro->aktif() && $punya)
    <div class="card" style="max-width:820px">
        <h3 class="card-title">Ubah Data</h3>
        <form method="POST" action="{{ route('rkakl.update', $ro) }}" class="filters" style="grid-template-columns: 1fr 2fr auto; padding:0">
            @csrf @method('PUT')
            <input class="in" name="kode" value="{{ old('kode', $ro->kode) }}" maxlength="60" required>
            <input class="in" name="nama" value="{{ old('nama', $ro->nama) }}" maxlength="255" required>
            <button class="btn btn-navy" type="submit">Simpan</button>
        </form>
        <p class="hint">Nominal diubah lewat menu Revisi Anggaran (Bagian Anggaran) supaya riwayatnya tercatat.</p>
    </div>
@endif

<div class="card">
    <h3 class="card-title">Riwayat Perubahan Nominal</h3>
    <div class="table-wrap">
        <table class="tbl">
            <thead><tr><th>Revisi</th><th>Tanggal Pengesahan</th><th class="r">Sebelum</th><th class="r">Sesudah</th></tr></thead>
            <tbody>
                @forelse ($ro->perubahan as $i)
                    <tr>
                        <td>Revisi ke-{{ $i->revisi->nomor_revisi }}</td>
                        <td>{{ $i->revisi->tanggal_pengesahan->locale('id')->translatedFormat('d F Y') }}</td>
                        <td class="r">{{ $rupiah($i->nominal_sebelum) }}</td>
                        <td class="r">{{ $rupiah($i->nominal_sesudah) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="empty">Belum pernah direvisi.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@if ($ro->aktif() && $punya)
    <div class="card" style="max-width:820px">
        <h3 class="card-title">Void RO/KRO</h3>
        <p class="card-sub">Void harus divalidasi PPK. Setelah disetujui, RO/KRO tidak muncul untuk transaksi baru, tetapi tetap tampil bagi Staf PPK untuk pembaruan paket.</p>
        <form method="POST" action="{{ route('rkakl.void', $ro) }}" data-pesan="Ajukan void untuk RO/KRO ini?" onsubmit="return confirm(this.dataset.pesan);">
            @csrf
            <div class="field">
                <label class="lbl" for="alasan">Alasan dihapus</label>
                <textarea class="in" id="alasan" name="alasan" rows="3" maxlength="500" required>{{ old('alasan') }}</textarea>
            </div>
            <button class="btn btn-danger" type="submit">Ajukan Void</button>
        </form>
    </div>
@endif
@endsection
