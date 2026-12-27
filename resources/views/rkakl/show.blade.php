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
        <p class="muted">Detail struktur pos anggaran, rincian RAB SAKTI, dan riwayat revisi DIPA</p>
    </div>
    <a class="btn btn-outline" href="{{ route('rkakl.index') }}">&larr; Kembali</a>
</div>

<div class="kpi-grid">
    <div class="kpi-card" data-reveal>
        <div class="kpi-top"><span class="kpi-label">Pagu Efektif</span></div>
        <div class="kpi-val" style="font-size:22px;">{{ $rupiah($ro->paguEfektif()) }}</div>
        <div class="kpi-foot"><span>Total pagu aktif pos ini</span></div>
    </div>
    <div class="kpi-card" data-reveal>
        <div class="kpi-top"><span class="kpi-label">Level Struktur</span></div>
        <div class="kpi-val" style="font-size:20px;">{{ $ro->levelLabel() }}</div>
        <div class="kpi-foot"><span>Kode: <b>{{ $ro->kode }}</b></span></div>
    </div>
    <div class="kpi-card" data-reveal>
        <div class="kpi-top"><span class="kpi-label">Sumber Dana</span></div>
        <div class="kpi-val" style="font-size:20px;">{{ $ro->sumber_dana ?: '-' }}</div>
        <div class="kpi-foot">
            <span>{{ $ro->sumber_dana === 'RM' ? 'Rupiah Murni' : ($ro->sumber_dana === 'PNP' ? 'PNBP' : 'Mengikuti akun turunan') }}</span>
        </div>
    </div>
    <div class="kpi-card" data-reveal>
        <div class="kpi-top"><span class="kpi-label">Status Pos</span></div>
        <div class="kpi-val" style="font-size:20px;">{{ $ro->statusLabel() }}</div>
        <div class="kpi-foot">
            @if ($ro->aktif())
                <span><span class="kpi-pct kpi-pct-ok">Aktif</span> siap digunakan</span>
            @elseif ($ro->status === 'void_diajukan')
                <span><span class="kpi-pct kpi-pct-warn">Menunggu PPK</span></span>
            @else
                <span><span class="kpi-pct">Nonaktif</span> tidak dapat dipakai</span>
            @endif
        </div>
    </div>
</div>

@if ($ro->status === 'void_diajukan')
    <div class="note-box">Void diajukan dengan alasan: “{{ $ro->alasan_void }}”. Menunggu validasi PPK.</div>
@elseif ($ro->status === 'void')
    <div class="note-box">Pos anggaran ini sudah di-void. Alasan: “{{ $ro->alasan_void }}”. Tidak dapat dipakai untuk transaksi baru.</div>
@elseif ($ro->alasan_tolak_void)
    <div class="note-box">Pengajuan void terakhir ditolak PPK: “{{ $ro->alasan_tolak_void }}”.</div>
@endif

@if ($ro->aktif() && $punya)
    <div class="rkakl-detail-grid">
        <div class="card" data-reveal>
            <h3 class="card-title">Ubah Data Pos Anggaran</h3>
            <form method="POST" action="{{ route('rkakl.update', $ro) }}">
                @csrf @method('PUT')
                <div class="form-grid-2">
                <div class="field">
                    <label class="lbl" for="parent_id">Induk (opsional)</label>
                    <select class="in @error('parent_id') is-invalid @enderror" id="parent_id" name="parent_id">
                        <option value="">-- Tanpa Induk (Root) --</option>
                        @foreach ($parentList ?? [] as $par)
                            @php $indent = str_repeat('— ', (int) ($par->kedalaman ?? 0)); @endphp
                            <option value="{{ $par->id }}" @selected((string) old('parent_id', $ro->parent_id) === (string) $par->id)>{{ $indent }}[{{ $par->levelLabel() }}] {{ $par->kode }} — {{ \Illuminate\Support\Str::limit($par->nama, 30) }}</option>
                        @endforeach
                    </select>
                    @error('parent_id') <div class="field-error">{{ $message }}</div> @enderror
                </div>
                <div class="field">
                    <label class="lbl" for="level">Level</label>
                    <select class="in @error('level') is-invalid @enderror" id="level" name="level">
                        @foreach ($levelList ?? [] as $lk => $lv)
                            <option value="{{ $lk }}" @selected(old('level', $ro->level ?? 'akun') === $lk)>{{ $lv }}</option>
                        @endforeach
                    </select>
                    @error('level') <div class="field-error">{{ $message }}</div> @enderror
                </div>
                <div class="field">
                    <label class="lbl" for="kode">Kode</label>
                    <input class="in @error('kode') is-invalid @enderror" id="kode" name="kode" value="{{ old('kode', $ro->kode) }}" maxlength="60" required>
                    @error('kode') <div class="field-error">{{ $message }}</div> @enderror
                </div>
                <div class="field">
                    <label class="lbl" for="nama">Uraian / Nama</label>
                    <input class="in @error('nama') is-invalid @enderror" id="nama" name="nama" value="{{ old('nama', $ro->nama) }}" maxlength="255" required>
                    @error('nama') <div class="field-error">{{ $message }}</div> @enderror
                </div>
                </div>
                <button class="btn btn-navy" type="submit">Simpan Perubahan</button>
            </form>
            <p class="hint hint-top">Nominal diubah lewat menu Revisi Anggaran (Bagian Anggaran) supaya riwayatnya tercatat.</p>
        </div>

        <div class="card card-danger-zone" data-reveal>
            <h3 class="card-title">Void Pos Anggaran</h3>
            <p class="card-sub">Void harus divalidasi PPK. Setelah disetujui, pos anggaran tidak muncul untuk transaksi baru, tetapi tetap tampil bagi Staf PPK untuk pembaruan paket.</p>
            <form method="POST" action="{{ route('rkakl.void', $ro) }}" data-confirm="Ajukan void untuk pos anggaran ini?" style="margin-top:auto;">
                @csrf
                <div class="field">
                    <label class="lbl" for="alasan">Alasan dihapus</label>
                    <textarea class="in @error('alasan') is-invalid @enderror" id="alasan" name="alasan" rows="3" maxlength="500" placeholder="Jelaskan alasan pengajuan void pos anggaran..." required>{{ old('alasan') }}</textarea>
                    @error('alasan') <div class="field-error">{{ $message }}</div> @enderror
                </div>
                <button class="btn btn-danger" type="submit">Ajukan Void</button>
            </form>
        </div>
    </div>
@endif

@if ($ro->detils->isNotEmpty())
    <div class="card" data-reveal>
        <h3 class="card-title">Rincian Detil RAB (Kertas Kerja SAKTI)</h3>
        <div class="table-wrap">
            <table class="tbl">
                <thead>
                    <tr>
                        <th>Uraian Detil</th>
                        <th class="r">Volume</th>
                        <th>Satuan</th>
                        <th class="r">Harga Satuan</th>
                        <th class="r">Jumlah</th>
                        <th>Ket.</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($ro->detils as $dt)
                        @if ($dt->tipe === 'grup' || $dt->tipe === 'subgrup')
                            <tr class="rkakl-row-parent">
                                <td colspan="4" style="padding-left: {{ $dt->tipe === 'subgrup' ? '24px' : '12px' }}; font-weight: 600;">
                                    {{ $dt->tipe === 'subgrup' ? '» ' : '› ' }}{{ $dt->uraian }}
                                </td>
                                <td class="r fw-700">{{ $rupiah($dt->jumlah) }}</td>
                                <td></td>
                            </tr>
                        @else
                            <tr>
                                <td style="padding-left: 28px;">{{ $dt->uraian }}</td>
                                <td class="r">{{ $dt->volume !== null ? rtrim(rtrim(number_format((float) $dt->volume, 2, ',', '.'), '0'), ',') : '-' }}</td>
                                <td>{{ $dt->satuan ?? '-' }}</td>
                                <td class="r">{{ $dt->harga_satuan !== null ? $rupiah($dt->harga_satuan) : '-' }}</td>
                                <td class="r">{{ $rupiah($dt->jumlah) }}</td>
                                <td>
                                    @if ($dt->keterangan)
                                        <span class="badge">{{ $dt->keterangan }}</span>
                                    @endif
                                </td>
                            </tr>
                        @endif
                    @endforeach
                </tbody>
            </table>
        </div>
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

@endsection
