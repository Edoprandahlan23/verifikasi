@extends('layouts.app')

@section('title', 'Detail Pos RKAKL')

@section('content')
@php
    $rupiah = fn ($n) => 'Rp '.number_format((float) $n, 0, ',', '.');
    $punya = \App\Support\Peran::bolehKelolaRkakl(auth()->user()->peran);
@endphp

<div class="page-head">
    <div>
        <h2 class="h2">{{ $ro->kodeLengkap() }} &middot; {{ $ro->nama }}</h2>
        <p class="muted">
            Level: <b>{{ $ro->levelLabel() }}</b> &middot;
            Pagu efektif: <b>{{ $rupiah($ro->paguEfektif()) }}</b> &middot;
            Status: {{ $ro->statusLabel() }}
        </p>
    </div>
    <a class="btn btn-outline" href="{{ route('rkakl.index') }}">&larr; Kembali</a>
</div>

@if ($ro->status === 'void_diajukan')
    <div class="note-box">Void diajukan dengan alasan: “{{ $ro->alasan_void }}”. Menunggu validasi PPK.</div>
@elseif ($ro->status === 'void')
    <div class="note-box">Pos anggaran ini sudah di-void. Alasan: “{{ $ro->alasan_void }}”. Tidak dapat dipakai untuk transaksi baru.</div>
@elseif ($ro->alasan_tolak_void)
    <div class="note-box">Pengajuan void terakhir ditolak PPK: “{{ $ro->alasan_tolak_void }}”.</div>
@endif

@if ($ro->aktif() && $punya)
    <div class="card" style="max-width:860px">
        <h3 class="card-title">Ubah Data Pos Anggaran</h3>
        <form method="POST" action="{{ route('rkakl.update', $ro) }}" style="display:grid; grid-template-columns: 1fr 1fr; gap:10px;">
            @csrf @method('PUT')
            <div>
                <label class="lbl" for="parent_id">Induk (opsional)</label>
                <select class="in" id="parent_id" name="parent_id">
                    <option value="">-- Tanpa Induk (Root) --</option>
                    @foreach ($parentList ?? [] as $par)
                        @php $indent = str_repeat('— ', (int) ($par->kedalaman ?? 0)); @endphp
                        <option value="{{ $par->id }}" @selected((string) old('parent_id', $ro->parent_id) === (string) $par->id)>{{ $indent }}[{{ $par->levelLabel() }}] {{ $par->kode }} — {{ \Illuminate\Support\Str::limit($par->nama, 30) }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="lbl" for="level">Level</label>
                <select class="in" id="level" name="level">
                    @foreach ($levelList ?? [] as $lk => $lv)
                        <option value="{{ $lk }}" @selected(old('level', $ro->level ?? 'akun') === $lk)>{{ $lv }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="lbl" for="kode">Kode</label>
                <input class="in" id="kode" name="kode" value="{{ old('kode', $ro->kode) }}" maxlength="60" required>
            </div>
            <div>
                <label class="lbl" for="nama">Uraian / Nama</label>
                <input class="in" id="nama" name="nama" value="{{ old('nama', $ro->nama) }}" maxlength="255" required>
            </div>
            <div style="grid-column: 1 / -1;">
                <button class="btn btn-navy" type="submit">Simpan Perubahan</button>
            </div>
        </form>
        <p class="hint" style="margin-top:8px;">Nominal diubah lewat menu Revisi Anggaran (Bagian Anggaran) supaya riwayatnya tercatat.</p>
    </div>
@endif

@if ($ro->pakets->isNotEmpty())
    <div class="card" data-reveal>
        <h3 class="card-title">Paket Pengadaan pada Akun Ini</h3>
        <p class="muted" style="margin-bottom:10px;">
            Total dialokasikan: <b>{{ $rupiah($ro->totalDialokasikanPaket()) }}</b> &middot;
            Sisa pagu belum dialokasikan: <b>{{ $rupiah($ro->sisaPaguPaket()) }}</b>
        </p>
        <div class="table-wrap">
            <table class="tbl">
                <thead><tr><th>Kode RUP</th><th>Nama Paket</th><th>Metode</th><th class="r">Pagu Paket</th></tr></thead>
                <tbody>
                    @foreach ($ro->pakets as $pk)
                        <tr>
                            <td class="nomor">{{ $pk->kode_rup }}</td>
                            <td>{{ $pk->nama }}</td>
                            <td>{{ $pk->metode_pemilihan }}</td>
                            <td class="r">{{ $rupiah($pk->totalPagu()) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endif

<div class="card" data-reveal>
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
    <div class="card" style="max-width:860px">
        <h3 class="card-title">Void Pos Anggaran</h3>
        <p class="card-sub">Void harus divalidasi PPK. Setelah disetujui, pos anggaran tidak muncul untuk transaksi baru, tetapi tetap tampil bagi Staf PPK untuk pembaruan paket.</p>
        <form method="POST" action="{{ route('rkakl.void', $ro) }}" data-confirm="Ajukan void untuk pos anggaran ini?">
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
