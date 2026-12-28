@extends('layouts.app')

@section('title', 'Kelola RKAKL')

@section('content')
@php
    $rupiah = fn ($n) => 'Rp '.number_format((float) $n, 0, ',', '.');
    $angka = fn ($n) => number_format((float) $n, 0, ',', '.');
    $punya = \App\Support\Peran::bolehKelolaRkakl(auth()->user()->peran);
    $satkerLabel = $satker ?? strtoupper((string) config('verifikasi.divisi', 'Balai Harta Peninggalan Medan'));
    $labelAnak = $levelAnak ? ($levelList[$levelAnak] ?? strtoupper($levelAnak)) : null;
    $judulHalaman = $ro->adalahAkun()
        ? 'Kelola Akun Belanja'
        : ('Kelola '.($labelAnak ?: $ro->levelLabel()));
    $labelTurunanAnak = match ($levelAnak) {
        'kegiatan' => 'Daftar Klasifikasi Rincian Output',
        'kro' => 'Daftar Rincian Output',
        'ro' => 'Daftar Komponen',
        'komponen' => 'Daftar Sub Komponen',
        'subkomponen' => 'Daftar Akun Belanja',
        default => 'Kelola',
    };
    $targetVal = (float) ($ro->pagu_target ?? 0);
    $anakVal = (float) ($totalAnak ?? 0);
    $selVal = $selisihBalance ?? null;
    $selColor = $selVal === null ? 'var(--text-muted)' : (abs($selVal) < 0.01 ? 'var(--ok)' : ($selVal < 0 ? 'var(--err)' : 'var(--warn)'));
@endphp

<div class="page-head">
    <div>
        <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
            <a class="btn btn-outline btn-sm" href="{{ $ro->parent ? route('rkakl.show', $ro->parent) : route('rkakl.index') }}" aria-label="Kembali">&larr;</a>
            <h2 class="h2" style="margin:0;">{{ $judulHalaman }}</h2>
        </div>
        <p class="muted" style="margin-top:4px;">{{ $ro->kodeLengkap() }} &middot; {{ $ro->nama }}</p>
    </div>
    <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
        @if ($punya && $ro->aktif())
            <button type="button" class="btn btn-outline" onclick="bukaModalEditShow({{ $ro->id }}, '{{ e($ro->kode) }}', '{{ e($ro->nama) }}', '{{ $ro->pagu_target !== null ? (float) $ro->pagu_target : '' }}', '{{ $ro->tahun_anggaran ?: date('Y') }}', '{{ $ro->ppk_id ?? '' }}', '{{ $ro->level }}')">Ubah {{ $ro->levelLabel() }}</button>
        @endif
        <a class="btn btn-outline" href="{{ route('rkakl.index') }}">Kelola Program</a>
    </div>
</div>

@if ($ro->status === 'void_diajukan')
    <div class="note-box">Void diajukan dengan alasan: “{{ $ro->alasan_void }}”. Menunggu validasi PPK.</div>
@elseif ($ro->status === 'void')
    <div class="note-box">Pos anggaran ini sudah di-void. Alasan: “{{ $ro->alasan_void }}”. Tidak dapat dipakai untuk transaksi baru.</div>
@elseif ($ro->alasan_tolak_void)
    <div class="note-box">Pengajuan void terakhir ditolak PPK: “{{ $ro->alasan_tolak_void }}”.</div>
@endif

@if (! $ro->adalahAkun() && $ro->aktif() && $punya && $levelAnak)
    <div class="card" style="padding:14px 18px;margin-bottom:14px;">
        <button type="button" class="btn btn-navy" onclick="var p=document.getElementById('panelTambahAnak');p.style.display=p.style.display==='none'?'block':'none';">
            Tambah {{ $labelAnak }} +
        </button>

        <div id="panelTambahAnak" style="display:{{ $errors->hasAny(['kode','nama','pagu_target','pagu']) ? 'block' : 'none' }};margin-top:14px;padding-top:14px;border-top:1px solid var(--border);">
            <form method="POST" action="{{ route('rkakl.store') }}" id="formTambahAnak">
                @csrf
                <input type="hidden" name="parent_id" value="{{ $ro->id }}">
                <input type="hidden" name="level" value="{{ $levelAnak }}">
                <input type="hidden" name="kembali_induk" value="1">
                <div class="form-grid-2">
                    <div class="field">
                        <label class="lbl" for="anak_tahun">Tahun Anggaran</label>
                        <input class="in" id="anak_tahun" type="number" name="tahun_anggaran" value="{{ old('tahun_anggaran', $ro->tahun_anggaran ?: date('Y')) }}" min="2020" max="2040">
                    </div>
                    <div class="field">
                        <label class="lbl" for="anak_nama">Nama {{ $labelAnak }}</label>
                        <input class="in @error('nama') is-invalid @enderror" id="anak_nama" name="nama" value="{{ old('nama') }}" maxlength="255" placeholder="Isikan nama sesuai dengan anggaran" required>
                        @error('nama') <div class="field-error">{{ $message }}</div> @enderror
                    </div>
                    <div class="field">
                        <label class="lbl" for="anak_kode">Kode {{ $labelAnak }}</label>
                        <input class="in @error('kode') is-invalid @enderror" id="anak_kode" name="kode" value="{{ old('kode') }}" maxlength="60" placeholder="Isikan kode {{ $labelAnak }}" required>
                        @error('kode') <div class="field-error">{{ $message }}</div> @enderror
                    </div>
                    <div class="field">
                        <label class="lbl" for="anak_pagu">Pagu {{ $labelAnak }} (Rp)</label>
                        @php $oldAnakPagu = old($levelAnak === 'akun' ? 'pagu' : 'pagu_target'); @endphp
                        <input class="in rupiah-input @error('pagu_target') is-invalid @enderror" id="anak_pagu" type="text" inputmode="numeric" autocomplete="off" name="{{ $levelAnak === 'akun' ? 'pagu' : 'pagu_target' }}" value="{{ $oldAnakPagu !== null && $oldAnakPagu !== '' ? number_format((float) str_replace('.', '', (string) $oldAnakPagu), 0, ',', '.') : '' }}" placeholder="0">
                        @error('pagu_target') <div class="field-error">{{ $message }}</div> @enderror
                    </div>
                    <div class="field">
                        <label class="lbl" for="anak_ppk">Delegasikan Kepada (PPK)</label>
                        <select class="in" id="anak_ppk" name="ppk_id">
                            <option value="">Pilih PPK</option>
                            @foreach ($ppkList ?? [] as $u)
                                <option value="{{ $u->id }}">{{ $u->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field">
                        <label class="lbl" for="anak_sd">Sumber Dana (opsional)</label>
                        <input class="in" id="anak_sd" name="sumber_dana" value="{{ old('sumber_dana') }}" maxlength="10" placeholder="RM / PNP">
                    </div>
                </div>
                <div style="display:flex;gap:8px;justify-content:flex-end;margin-top:8px;">
                    <button type="button" class="btn btn-outline" onclick="document.getElementById('panelTambahAnak').style.display='none';">Batal</button>
                    <button type="button" class="btn btn-navy" onclick="document.getElementById('modalKonfirmasiAnak').style.display='flex';">Simpan</button>
                </div>
            </form>
        </div>
    </div>

    <div id="modalKonfirmasiAnak" class="modal-backdrop rkakl-modal" role="dialog" aria-modal="true" style="display:none;">
        <div class="modal-dialog card" style="max-width:420px;width:100%;margin:0;">
            <div class="modal-head" style="padding:0 0 8px;">
                <h3 class="card-title" style="margin:0;">Yakin Simpan {{ $labelAnak }}?</h3>
            </div>
            <div class="modal-body" style="padding:0 0 16px;">
                <p class="muted" style="font-size:13.5px;margin:0;">Setelah klik “Ya, Simpan”, {{ $labelAnak }} akan langsung tersimpan. Pastikan data sudah diisi dengan tepat.</p>
            </div>
            <div class="modal-foot" style="display:flex;gap:8px;justify-content:flex-end;padding:0;">
                <button type="button" class="btn btn-outline" onclick="document.getElementById('modalKonfirmasiAnak').style.display='none';">Batal</button>
                <button type="button" class="btn btn-navy" onclick="document.getElementById('formTambahAnak').submit();">Ya, Simpan</button>
            </div>
        </div>
    </div>
@endif

<div class="card rkakl-context-card" data-reveal style="margin-bottom:14px;">
    <div class="rkakl-context-wrap">
        <div class="rkakl-context-grid">
            @foreach ($rantai as $anc)
                <div>
                    <div class="muted" style="font-size:11.5px;margin-bottom:2px;">{{ $anc->levelLabel() }}</div>
                    <a href="{{ route('rkakl.show', $anc) }}" style="color:var(--primary);text-decoration:none;font-weight:600;font-size:13.5px;">{{ $anc->kode }} - {{ $anc->nama }}</a>
                </div>
            @endforeach
            <div>
                <div class="muted" style="font-size:11.5px;margin-bottom:2px;">{{ $ro->levelLabel() }}</div>
                <span style="font-weight:700;font-size:13.5px;">{{ $ro->kode }} - {{ $ro->nama }}</span>
            </div>
        </div>

        @if (! $ro->adalahAkun())
            <div class="rkakl-balance-panel">
                <div class="rkakl-balance-box">
                    <span class="muted">Pagu Induk</span>
                    <b>{{ $targetVal > 0 ? $angka($targetVal) : '-' }}</b>
                </div>
                <div class="rkakl-balance-box is-main" style="border-color:{{ $selColor }};">
                    <span class="muted">Selisih</span>
                    <b style="color:{{ $selColor }};">
                        @if ($selVal === null)
                            -
                        @elseif (abs($selVal) < 0.01)
                            0
                        @else
                            {{ $selVal < 0 ? '-' : '' }}{{ $angka(abs($selVal)) }}
                        @endif
                    </b>
                </div>
                <div class="rkakl-balance-box">
                    <span class="muted">Total Terinput</span>
                    <b>{{ $angka($anakVal) }}</b>
                </div>
            </div>
        @else
            <div class="rkakl-balance-panel">
                <div class="rkakl-balance-box is-main">
                    <span class="muted">Total Pagu Akun</span>
                    <b>{{ $rupiah($ro->pagu) }}</b>
                </div>
            </div>
        @endif
    </div>
</div>

@if (! $ro->adalahAkun() && $levelAnak)
    <div class="card" data-reveal style="margin-bottom:14px;">
        <div class="table-wrap">
            <table class="tbl">
                <thead>
                    <tr>
                        <th style="width:48px;">No</th>
                        <th>Nama {{ $labelAnak }}</th>
                        <th style="width:100px;">Kode</th>
                        <th>Satker</th>
                        <th class="r" style="width:150px;">Pagu</th>
                        <th style="width:120px;">PPK</th>
                        <th class="r" style="width:140px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($ro->children as $idx => $child)
                        <tr>
                            <td>{{ $idx + 1 }}</td>
                            <td>
                                <span style="font-weight:600;color:var(--text-primary);">{{ $child->nama }}</span>
                                <span class="badge" style="margin-left:6px;font-size:11px;">Manual</span>
                            </td>
                            <td class="nomor">{{ $child->kode }}</td>
                            <td>{{ $satkerLabel }}</td>
                            <td class="r" style="font-variant-numeric:tabular-nums;font-weight:600;">{{ $angka($child->paguAcuan()) }}</td>
                            <td>{{ $child->ppk?->name ?? 'N/A' }}</td>
                            <td class="r">
                                <div class="rkakl-icon-actions">
                                    @if ($punya && $child->aktif())
                                        <button type="button" class="rkakl-icon-btn" title="Ubah {{ $labelAnak }}" aria-label="Ubah {{ $labelAnak }}"
                                            onclick="bukaModalEditShow({{ $child->id }}, '{{ e($child->kode) }}', '{{ e($child->nama) }}', '{{ $child->pagu_target !== null ? (float) $child->pagu_target : '' }}', '{{ $child->tahun_anggaran ?: date('Y') }}', '{{ $child->ppk_id ?? '' }}', '{{ $child->level }}')">
                                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
                                        </button>
                                    @endif
                                    <a class="rkakl-icon-btn is-primary" href="{{ route('rkakl.show', $child) }}" title="{{ $labelTurunanAnak }}" aria-label="{{ $labelTurunanAnak }}">
                                        @if ($levelAnak === 'subkomponen')
                                            <b style="font-size:16px;line-height:1;">+</b>
                                        @else
                                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="8" y1="6" x2="21" y2="6"/><line x1="8" y1="12" x2="21" y2="12"/><line x1="8" y1="18" x2="21" y2="18"/><line x1="3" y1="6" x2="3.01" y2="6"/><line x1="3" y1="12" x2="3.01" y2="12"/><line x1="3" y1="18" x2="3.01" y2="18"/></svg>
                                        @endif
                                    </a>
                                    @if ($punya && $child->aktif())
                                        <form method="POST" action="{{ route('rkakl.destroy', $child) }}" data-confirm="Hapus {{ $labelAnak }} ini?" style="display:inline;margin:0;">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="rkakl-icon-btn is-danger" title="Hapus {{ $labelAnak }}" aria-label="Hapus {{ $labelAnak }}">
                                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6"/><path d="M14 11v6"/><path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/></svg>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="empty">Belum ada data {{ $labelAnak }}. Klik <b>Tambah {{ $labelAnak }} +</b> di atas.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endif

@if ($ro->adalahAkun() || $ro->detils->isNotEmpty())
    <div class="card" data-reveal style="margin-bottom:14px;">
        <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap;margin-bottom:10px;">
            <h3 class="card-title" style="margin:0;">Rincian Detail Akun Belanja</h3>
            <span class="muted" style="font-size:12.5px;">Total otomatis di-rollup ke Pagu Akun: <b>{{ $rupiah($ro->pagu) }}</b></span>
        </div>

        @if ($ro->adalahAkun() && $ro->aktif() && $punya)
            <form method="POST" action="{{ route('rkakl.detil.store', $ro) }}" style="border:1px solid var(--border);border-radius:10px;padding:12px;background:var(--bg-subtle);margin-bottom:14px;">
                @csrf
                <div class="rkakl-detil-form-grid">
                    <div>
                        <label class="lbl" for="dt-tipe">Tipe</label>
                        <select class="in" id="dt-tipe" name="tipe" onchange="var isItem=this.value==='item';['dt-vol','dt-sat','dt-hrg'].forEach(function(id){var el=document.getElementById(id);el.disabled=!isItem;if(!isItem)el.value='';});">
                            <option value="item">Item Detail</option>
                            <option value="grup">Grup (&gt;)</option>
                            <option value="subgrup">Sub-grup (&raquo;)</option>
                        </select>
                    </div>
                    <div class="rkakl-detil-uraian">
                        <label class="lbl" for="dt-uraian">Uraian Detail / Sub-detail</label>
                        <input class="in" id="dt-uraian" name="uraian" placeholder="Mis. Sewa Kendaraan Insidentil Aceh [1 UNIT x 1 HARI x 2 KEG]" required>
                    </div>
                    <div>
                        <label class="lbl" for="dt-vol">Jumlah</label>
                        <input class="in" id="dt-vol" type="number" step="0.01" min="0" name="volume" value="1">
                    </div>
                    <div>
                        <label class="lbl" for="dt-sat">Satuan</label>
                        <input class="in" id="dt-sat" name="satuan" placeholder="UH / OK">
                    </div>
                    <div>
                        <label class="lbl" for="dt-hrg">Harga Satuan</label>
                        <input class="in rupiah-input" id="dt-hrg" type="text" inputmode="numeric" autocomplete="off" name="harga_satuan" placeholder="0">
                    </div>
                    <div>
                        <label class="lbl" for="dt-ket">SD/CP</label>
                        <input class="in" id="dt-ket" name="keterangan" placeholder="SBM">
                    </div>
                    <div class="rkakl-detil-submit">
                        <button type="submit" class="btn btn-navy btn-block">+ Simpan</button>
                    </div>
                </div>
            </form>
        @endif

        <div class="table-wrap">
            <table class="tbl">
                <thead>
                    <tr>
                        <th>Uraian Detail</th>
                        <th class="r">Jumlah</th>
                        <th>Satuan</th>
                        <th class="r">Harga Satuan</th>
                        <th class="r">Total</th>
                        <th>Ket.</th>
                        @if ($ro->adalahAkun() && $ro->aktif() && $punya)
                            <th class="r">Aksi</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @forelse ($ro->detils as $dt)
                        @if ($dt->tipe === 'grup' || $dt->tipe === 'subgrup')
                            <tr class="rkakl-row-parent">
                                <td colspan="4" style="padding-left:{{ $dt->tipe === 'subgrup' ? '24px' : '12px' }};font-weight:600;">{{ $dt->tipe === 'subgrup' ? '» ' : '› ' }}{{ $dt->uraian }}</td>
                                <td class="r fw-700" style="font-variant-numeric:tabular-nums;">{{ $dt->jumlah > 0 ? $rupiah($dt->jumlah) : '-' }}</td>
                                <td></td>
                                @if ($ro->adalahAkun() && $ro->aktif() && $punya)
                                    <td class="r">
                                        <form method="POST" action="{{ route('rkakl.detil.destroy', [$ro, $dt]) }}" data-confirm="Hapus baris ini?" style="display:inline;margin:0;">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="rkakl-icon-btn is-danger" title="Hapus" aria-label="Hapus">
                                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/></svg>
                                            </button>
                                        </form>
                                    </td>
                                @endif
                            </tr>
                        @else
                            <tr>
                                <td style="padding-left:28px;">{{ $dt->uraian }}</td>
                                <td class="r" style="font-variant-numeric:tabular-nums;">{{ $dt->volume !== null ? rtrim(rtrim(number_format((float) $dt->volume, 2, ',', '.'), '0'), ',') : '-' }}</td>
                                <td>{{ $dt->satuan ?? '-' }}</td>
                                <td class="r" style="font-variant-numeric:tabular-nums;">{{ $dt->harga_satuan !== null ? $rupiah($dt->harga_satuan) : '-' }}</td>
                                <td class="r" style="font-variant-numeric:tabular-nums;font-weight:600;">{{ $rupiah($dt->jumlah) }}</td>
                                <td>@if ($dt->keterangan)<span class="badge">{{ $dt->keterangan }}</span>@endif</td>
                                @if ($ro->adalahAkun() && $ro->aktif() && $punya)
                                    <td class="r">
                                        <form method="POST" action="{{ route('rkakl.detil.destroy', [$ro, $dt]) }}" data-confirm="Hapus rincian ini?" style="display:inline;margin:0;">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="rkakl-icon-btn is-danger" title="Hapus" aria-label="Hapus">
                                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/></svg>
                                            </button>
                                        </form>
                                    </td>
                                @endif
                            </tr>
                        @endif
                    @empty
                        <tr><td colspan="7" class="empty">Belum ada rincian detail akun belanja.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endif

@if ($ro->pakets->isNotEmpty())
    <div class="card" data-reveal style="margin-bottom:14px;">
        <h3 class="card-title">Paket Pengadaan pada Akun Ini</h3>
        <div class="table-wrap">
            <table class="tbl">
                <thead><tr><th>Kode RUP</th><th>Nama Paket</th><th>Metode</th><th class="r">Pagu Paket</th></tr></thead>
                <tbody>
                    @foreach ($ro->pakets as $pk)
                        <tr>
                            <td class="nomor">{{ $pk->kode_rup }}</td>
                            <td>{{ $pk->nama }}</td>
                            <td>{{ $pk->dikecualikan ? 'Dikecualikan' : $pk->metode_pemilihan }}</td>
                            <td class="r" style="font-variant-numeric:tabular-nums;">{{ $rupiah($pk->totalPagu()) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endif

@if ($ro->perubahan->isNotEmpty())
    <div class="card" data-reveal style="margin-bottom:14px;">
        <h3 class="card-title">Riwayat Perubahan Nominal</h3>
        <div class="table-wrap">
            <table class="tbl">
                <thead><tr><th>Revisi</th><th>Tanggal Pengesahan</th><th class="r">Sebelum</th><th class="r">Sesudah</th></tr></thead>
                <tbody>
                    @foreach ($ro->perubahan as $i)
                        <tr>
                            <td>Revisi ke-{{ $i->revisi->nomor_revisi }}</td>
                            <td>{{ $i->revisi->tanggal_pengesahan->locale('id')->translatedFormat('d F Y') }}</td>
                            <td class="r">{{ $rupiah($i->nominal_sebelum) }}</td>
                            <td class="r">{{ $rupiah($i->nominal_sesudah) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endif

@if ($ro->aktif() && $punya)
<div id="modalEditShow" class="modal-backdrop rkakl-modal" role="dialog" aria-modal="true" style="display:none;">
    <div class="modal-dialog card" style="max-width:520px;width:100%;margin:0;">
        <div class="modal-head" style="padding:0 0 10px;display:flex;justify-content:space-between;align-items:center;">
            <h3 class="card-title" style="margin:0;">Ubah Pos Anggaran</h3>
            <button type="button" class="btn btn-outline btn-sm" onclick="document.getElementById('modalEditShow').style.display='none';">&times;</button>
        </div>
        <form method="POST" id="formEditShow" action="">
            @csrf @method('PUT')
            <input type="hidden" name="level" id="es-level">
            <div class="modal-body" style="padding:0 0 14px;">
                <div class="form-grid-2">
                    <div class="field">
                        <label class="lbl" for="es-tahun">Tahun Anggaran</label>
                        <input class="in" id="es-tahun" type="number" name="tahun_anggaran" min="2020" max="2040">
                    </div>
                    <div class="field">
                        <label class="lbl" for="es-kode">Kode</label>
                        <input class="in" id="es-kode" name="kode" maxlength="60" required>
                    </div>
                    <div class="field" style="grid-column:1 / -1;">
                        <label class="lbl" for="es-nama">Nama</label>
                        <input class="in" id="es-nama" name="nama" maxlength="255" required>
                    </div>
                    <div class="field" id="es-pagu-wrap">
                        <label class="lbl" for="es-pagu">Pagu Target (Rp)</label>
                        <input class="in rupiah-input" id="es-pagu" type="text" inputmode="numeric" autocomplete="off" name="pagu_target" placeholder="0">
                    </div>
                    <div class="field">
                        <label class="lbl" for="es-ppk">Delegasikan ke PPK</label>
                        <select class="in" id="es-ppk" name="ppk_id">
                            <option value="">Pilih PPK</option>
                            @foreach ($ppkList ?? [] as $u)
                                <option value="{{ $u->id }}">{{ $u->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>
            <div class="modal-foot" style="display:flex;gap:8px;justify-content:flex-end;padding:0;">
                <button type="button" class="btn btn-outline" onclick="document.getElementById('modalEditShow').style.display='none';">Batal</button>
                <button type="submit" class="btn btn-navy">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>
<script>
function bukaModalEditShow(id, kode, nama, pagu, tahun, ppkId, level) {
    document.getElementById('formEditShow').action = '{{ url("/rkakl") }}/' + id;
    document.getElementById('es-kode').value = kode;
    document.getElementById('es-nama').value = nama;
    document.getElementById('es-pagu').value = (pagu !== '' && pagu !== null && Number(pagu) > 0) ? Math.round(Number(pagu)).toLocaleString('id-ID') : '';
    document.getElementById('es-tahun').value = tahun;
    document.getElementById('es-ppk').value = ppkId;
    document.getElementById('es-level').value = level || '';
    document.getElementById('es-pagu-wrap').style.display = level === 'akun' ? 'none' : 'block';
    document.getElementById('modalEditShow').style.display = 'flex';
}
</script>
@endif
@endsection
