@extends('layouts.app')

@section('title', 'Kelola Program · Manajemen RKAKL')

@section('content')
@php
    $rupiah = fn ($n) => number_format((float) $n, 0, ',', '.');
    $bolehKelola = \App\Support\Peran::bolehKelolaRkakl(auth()->user()->peran);
    $adaErrorTambah = $errors->any() || session('error') !== null;
    $satkerLabel = $satker ?? strtoupper((string) config('verifikasi.divisi', 'Balai Harta Peninggalan Medan'));
@endphp

<div class="page-head">
    <div>
        <h2 class="h2">{{ $modeFilter ? 'Hasil Filter RKA-K/L' : 'Kelola Program' }}</h2>
        <p class="muted">
            @if ($modeFilter)
                Menampilkan struktur anggaran sesuai filter berjenjang. Total Pagu DIPA aktif: <b>Rp {{ $rupiah($totalPaguDipa ?? 0) }}</b>.
            @else
                Manajemen RKAKL berjenjang (Program &rarr; Kegiatan &rarr; KRO &rarr; RO &rarr; Komponen &rarr; Sub Komponen &rarr; Akun Belanja). Total Pagu DIPA aktif: <b>Rp {{ $rupiah($totalPaguDipa ?? 0) }}</b>.
            @endif
        </p>
    </div>
    @if ($modeFilter)
        <a class="btn btn-outline" href="{{ route('rkakl.index') }}">&larr; Kembali ke Kelola Program</a>
    @endif
</div>

@php
    $jumlahFilterBerjenjang = collect([
        $filterAncestors['program_id'] ?? null,
        $filterAncestors['kegiatan_id'] ?? null,
        $filterAncestors['kro_id'] ?? null,
        $filterAncestors['ro_id'] ?? null,
        $filterAncestors['komponen_id'] ?? null,
    ])->filter()->count();
@endphp

<form class="card rkakl-filter-card" method="GET" action="{{ route('rkakl.index') }}" id="formFilterRkakl" style="margin-bottom:14px;">
    <div class="rkakl-search-bar">
        <input class="in rkakl-search-input" id="f-q" type="search" enterkeyhint="search" name="q" value="{{ request('q') }}" placeholder="Cari kode akun / MAK (mis. 521211) atau uraian...">
        <button class="btn btn-navy" type="submit">Cari</button>
        <button type="button" class="btn btn-outline rkakl-filter-toggle" id="btnToggleFilterRkakl" aria-expanded="{{ $jumlahFilterBerjenjang > 0 ? 'true' : 'false' }}" aria-controls="rkaklFilterPanel" onclick="var p=document.getElementById('rkaklFilterPanel');var open=p.style.display==='none';p.style.display=open?'block':'none';this.setAttribute('aria-expanded',open?'true':'false');">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/></svg>
            <span>Filter Berjenjang</span>
            @if ($jumlahFilterBerjenjang > 0)
                <span class="mobile-filter-badge">{{ $jumlahFilterBerjenjang }}</span>
            @endif
        </button>
    </div>

    <div id="rkaklFilterPanel" class="rkakl-filter-panel" style="display:{{ $jumlahFilterBerjenjang > 0 ? 'block' : 'none' }};">
        <div class="rkakl-filter-head">
            <span class="muted" style="font-size:12.5px;"><b>Filter RKA-K/L</b> — Pilih berjenjang untuk melihat struktur &amp; rincian akun belanja</span>
        </div>
        <div class="rkakl-filter-grid">
            <div>
                <label class="lbl" for="f-program">Program</label>
                <select class="in" id="f-program" name="program_id">
                    <option value="">Semua Program</option>
                    @foreach ($opsiFilter['program'] ?? [] as $opt)
                        <option value="{{ $opt->id }}" @selected(($filterAncestors['program_id'] ?? null) === $opt->id)>{{ $opt->kode }} - {{ $opt->nama }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="lbl" for="f-kegiatan">Kegiatan</label>
                <select class="in" id="f-kegiatan" name="kegiatan_id">
                    <option value="">Semua Kegiatan</option>
                    @foreach ($opsiFilter['kegiatan'] ?? [] as $opt)
                        <option value="{{ $opt->id }}" data-parent="{{ $opt->parent_id }}" @selected(($filterAncestors['kegiatan_id'] ?? null) === $opt->id)>{{ $opt->kode }} - {{ $opt->nama }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="lbl" for="f-kro">Klasifikasi Rincian Output</label>
                <select class="in" id="f-kro" name="kro_id">
                    <option value="">Semua KRO</option>
                    @foreach ($opsiFilter['kro'] ?? [] as $opt)
                        <option value="{{ $opt->id }}" data-parent="{{ $opt->parent_id }}" @selected(($filterAncestors['kro_id'] ?? null) === $opt->id)>{{ $opt->kode }} - {{ $opt->nama }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="lbl" for="f-ro">Rincian Output</label>
                <select class="in" id="f-ro" name="ro_id">
                    <option value="">Semua RO</option>
                    @foreach ($opsiFilter['ro'] ?? [] as $opt)
                        <option value="{{ $opt->id }}" data-parent="{{ $opt->parent_id }}" @selected(($filterAncestors['ro_id'] ?? null) === $opt->id)>{{ $opt->kode }} - {{ $opt->nama }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="lbl" for="f-komponen">Komponen</label>
                <select class="in" id="f-komponen" name="komponen_id">
                    <option value="">Semua Komponen</option>
                    @foreach ($opsiFilter['komponen'] ?? [] as $opt)
                        <option value="{{ $opt->id }}" data-parent="{{ $opt->parent_id }}" @selected(($filterAncestors['komponen_id'] ?? null) === $opt->id)>{{ $opt->kode }} - {{ $opt->nama }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="rkakl-filter-actions">
            <a class="btn btn-outline" href="{{ route('rkakl.index') }}">Reset Filter</a>
            <button class="btn btn-navy" type="submit">Terapkan Filter</button>
        </div>
    </div>
</form>

@if ($bolehKelola && ! $modeFilter)
<div class="card" style="padding:14px 18px;margin-bottom:14px;">
    <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;">
        <button type="button" class="btn btn-navy" id="btnToggleTambahProgram" onclick="var p=document.getElementById('panelTambahProgram');p.style.display=p.style.display==='none'?'block':'none';">
            Tambah Program +
        </button>
        <span class="muted" style="font-size:12.5px;">Klik ikon <b>Daftar Kegiatan</b> atau nama program untuk mengelola turunan anggaran.</span>
    </div>

    <div id="panelTambahProgram" style="display:{{ $adaErrorTambah ? 'block' : 'none' }};margin-top:14px;padding-top:14px;border-top:1px solid var(--border);">
        <form method="POST" action="{{ route('rkakl.store') }}" id="formTambahProgram">
            @csrf
            <input type="hidden" name="level" value="program">
            <div class="form-grid-2">
                <div class="field">
                    <label class="lbl" for="prog-tahun">Tahun Anggaran</label>
                    <input class="in" id="prog-tahun" type="number" name="tahun_anggaran" value="{{ old('tahun_anggaran', date('Y')) }}" min="2020" max="2040">
                </div>
                <div class="field">
                    <label class="lbl" for="prog-kode">Kode Program</label>
                    <input class="in @error('kode') is-invalid @enderror" id="prog-kode" name="kode" value="{{ old('kode') }}" placeholder="Mis. BF atau 135.04.BF" maxlength="60" required>
                    @error('kode') <div class="field-error">{{ $message }}</div> @enderror
                </div>
                <div class="field" style="grid-column:1 / -1;">
                    <label class="lbl" for="prog-nama">Nama Program</label>
                    <input class="in @error('nama') is-invalid @enderror" id="prog-nama" name="nama" value="{{ old('nama') }}" placeholder="Mis. Program Penegakan dan Pelayanan Hukum" maxlength="255" required>
                    @error('nama') <div class="field-error">{{ $message }}</div> @enderror
                </div>
                <div class="field">
                    <label class="lbl" for="prog-pagu">Pagu Program (Rp)</label>
                    <input class="in rupiah-input @error('pagu_target') is-invalid @enderror" id="prog-pagu" type="text" inputmode="numeric" name="pagu_target" value="{{ old('pagu_target') ? number_format((float) old('pagu_target'), 0, ',', '.') : '' }}" placeholder="0">
                    @error('pagu_target') <div class="field-error">{{ $message }}</div> @enderror
                </div>
                <div class="field">
                    <label class="lbl" for="prog-ppk">Delegasikan ke PPK (opsional)</label>
                    <select class="in" id="prog-ppk" name="ppk_id">
                        <option value="">Pilih PPK</option>
                        @foreach ($ppkList ?? [] as $u)
                            <option value="{{ $u->id }}" @selected((string) old('ppk_id') === (string) $u->id)>{{ $u->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div style="display:flex;gap:8px;justify-content:flex-end;margin-top:8px;">
                <button type="button" class="btn btn-outline" onclick="document.getElementById('panelTambahProgram').style.display='none';">Batal</button>
                <button type="button" class="btn btn-navy" onclick="document.getElementById('modalKonfirmasiProgram').style.display='flex';">Simpan</button>
            </div>
        </form>
    </div>
</div>

<div id="modalKonfirmasiProgram" class="modal-backdrop rkakl-modal" role="dialog" aria-modal="true" style="display:none;">
    <div class="modal-dialog card" style="max-width:420px;width:100%;margin:0;">
        <div class="modal-head" style="padding:0 0 8px;">
            <h3 class="card-title" style="margin:0;">Yakin Simpan Program?</h3>
        </div>
        <div class="modal-body" style="padding:0 0 16px;">
            <p class="muted" style="font-size:13.5px;margin:0;">Setelah klik “Ya, Simpan”, data Program akan langsung tersimpan. Pastikan kode, nama, dan pagu sudah diisi dengan tepat.</p>
        </div>
        <div class="modal-foot" style="display:flex;gap:8px;justify-content:flex-end;padding:0;">
            <button type="button" class="btn btn-outline" onclick="document.getElementById('modalKonfirmasiProgram').style.display='none';">Batal</button>
            <button type="button" class="btn btn-navy" onclick="document.getElementById('formTambahProgram').submit();">Ya, Simpan</button>
        </div>
    </div>
</div>
@endif

@if (! $modeFilter)
<div class="card" data-reveal style="margin-bottom:14px;">
    <div class="table-wrap">
        <table class="tbl">
            <thead>
                <tr>
                    <th style="width:52px;">No</th>
                    <th>Nama</th>
                    <th style="width:110px;">Kode</th>
                    <th>Satker</th>
                    <th class="r" style="width:160px;">Pagu</th>
                    <th class="r" style="width:140px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($programs as $idx => $prog)
                    <tr>
                        <td>{{ $idx + 1 }}</td>
                        <td>
                            <span style="font-weight:600;color:var(--text-primary);">{{ $prog->nama }}</span>
                            <span class="badge" style="margin-left:6px;font-size:11px;">Manual</span>
                        </td>
                        <td class="nomor">{{ $prog->kode }}</td>
                        <td>{{ $satkerLabel }}</td>
                        <td class="r" style="font-variant-numeric:tabular-nums;font-weight:600;">{{ $rupiah($prog->paguAcuan()) }}</td>
                        <td class="r">
                            <div class="rkakl-icon-actions">
                                @if ($bolehKelola && $prog->aktif())
                                    <button type="button" class="rkakl-icon-btn" title="Ubah Program" aria-label="Ubah Program"
                                        onclick="bukaModalEditPos({{ $prog->id }}, '{{ e($prog->kode) }}', '{{ e($prog->nama) }}', '{{ $prog->pagu_target !== null ? (float) $prog->pagu_target : '' }}', '{{ $prog->tahun_anggaran ?: date('Y') }}', '{{ $prog->ppk_id ?? '' }}', '{{ $prog->level }}')">
                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
                                    </button>
                                @endif
                                <a class="rkakl-icon-btn is-primary" href="{{ route('rkakl.show', $prog) }}" title="Daftar Kegiatan" aria-label="Daftar Kegiatan">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="8" y1="6" x2="21" y2="6"/><line x1="8" y1="12" x2="21" y2="12"/><line x1="8" y1="18" x2="21" y2="18"/><line x1="3" y1="6" x2="3.01" y2="6"/><line x1="3" y1="12" x2="3.01" y2="12"/><line x1="3" y1="18" x2="3.01" y2="18"/></svg>
                                </a>
                                @if ($bolehKelola && $prog->aktif())
                                    <form method="POST" action="{{ route('rkakl.destroy', $prog) }}" data-confirm="Hapus program ini?" style="display:inline;margin:0;">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="rkakl-icon-btn is-danger" title="Hapus Program" aria-label="Hapus Program">
                                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6"/><path d="M14 11v6"/><path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/></svg>
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="empty">Belum ada data Program. Klik <b>Tambah Program +</b> untuk mulai mengisi RKAKL.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endif

@if ($modeFilter)
<div class="card" data-reveal>
    <div class="table-wrap">
        <table class="tbl">
            <thead><tr><th>Kode &amp; Struktur RKAKL</th><th>Level</th><th class="r">Pagu</th><th>Status</th><th class="r">Aksi</th></tr></thead>
            <tbody>
                @forelse ($items as $ro)
                    @php
                        $depth = (int) ($ro->kedalaman ?? 0);
                        $isAkun = $ro->adalahAkun();
                        $hasDetil = $isAkun && $ro->detils->isNotEmpty();
                    @endphp
                    <tr class="{{ $isAkun ? '' : 'rkakl-row-parent' }}">
                        <td class="rkakl-indent" style="--depth: {{ $depth }};">
                            @if ($depth > 0)
                                <span class="rkakl-branch" aria-hidden="true">&#x2514;</span>
                            @endif
                            @if ($hasDetil)
                                <button type="button" class="btn btn-outline btn-sm" style="padding:1px 7px;min-width:26px;height:24px;margin-right:4px;" onclick="toggleDetilRkakl({{ $ro->id }}, this)" aria-expanded="false">+</button>
                            @elseif (! $isAkun)
                                <a class="btn btn-outline btn-sm" style="padding:1px 7px;min-width:26px;height:24px;margin-right:4px;" href="{{ route('rkakl.show', $ro) }}">+</a>
                            @endif
                            <span class="nomor rkakl-kode">{{ $ro->kode }}</span>
                            <span class="rkakl-nama{{ $isAkun ? '' : ' is-parent' }}">{{ $ro->nama }}</span>
                            @if ($isAkun && $ro->kodeLengkap() !== $ro->kode)
                                <span class="table-sub">MAK: {{ $ro->kodeLengkap() }}</span>
                            @endif
                        </td>
                        <td><span class="badge">{{ $ro->levelLabel() }}</span></td>
                        <td class="r{{ $isAkun ? '' : ' fw-700' }}" style="font-variant-numeric:tabular-nums;">Rp {{ $rupiah($ro->paguAcuan()) }}</td>
                        <td><span class="badge {{ $ro->status === 'aktif' ? 'selesai' : ($ro->status === 'void' ? 'tolak' : 'dikembalikan') }}">{{ $ro->statusLabel() }}</span></td>
                        <td class="r"><a class="btn btn-outline btn-sm" href="{{ route('rkakl.show', $ro) }}">Kelola</a></td>
                    </tr>
                    @if ($hasDetil)
                        <tr id="detil-row-{{ $ro->id }}" style="display:none;background:var(--bg-subtle);">
                            <td colspan="5" style="padding:10px 12px;">
                                <div class="table-wrap" style="margin:0;">
                                    <table class="tbl" style="margin:0;background:var(--bg-surface);">
                                        <thead><tr><th>Uraian Detail Akun Belanja</th><th class="r">Volume</th><th class="r">Harga Satuan</th><th class="r">Jumlah</th><th>SD/CP</th></tr></thead>
                                        <tbody>
                                            @foreach ($ro->detils as $dt)
                                                @if ($dt->tipe !== 'item')
                                                    <tr style="background:var(--bg-subtle);"><td colspan="5" style="font-weight:600;">{{ $dt->tipe === 'subgrup' ? '>> ' : '> ' }}{{ $dt->uraian }}</td></tr>
                                                @else
                                                    <tr>
                                                        <td>- {{ $dt->uraian }}</td>
                                                        <td class="r">{{ rtrim(rtrim(number_format((float) $dt->volume, 2, ',', '.'), '0'), ',') }} {{ $dt->satuan }}</td>
                                                        <td class="r">Rp {{ $rupiah($dt->harga_satuan) }}</td>
                                                        <td class="r" style="font-weight:600;">Rp {{ $rupiah($dt->jumlah) }}</td>
                                                        <td>{{ $dt->keterangan ?: '-' }}</td>
                                                    </tr>
                                                @endif
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </td>
                        </tr>
                    @endif
                @empty
                    <tr><td colspan="5" class="empty">Tidak ada data RKAKL yang cocok dengan filter.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endif

@if ($bolehKelola)
<div id="modalEditPos" class="modal-backdrop rkakl-modal" role="dialog" aria-modal="true" style="display:none;">
    <div class="modal-dialog card" style="max-width:520px;width:100%;margin:0;">
        <div class="modal-head" style="padding:0 0 10px;display:flex;justify-content:space-between;align-items:center;">
            <h3 class="card-title" style="margin:0;">Ubah Program</h3>
            <button type="button" class="btn btn-outline btn-sm" onclick="tutupModalEditPos()">&times;</button>
        </div>
        <form method="POST" id="formEditPos" action="">
            @csrf @method('PUT')
            <input type="hidden" name="level" id="edit-level" value="program">
            <div class="modal-body" style="padding:0 0 14px;">
                <div class="form-grid-2">
                    <div class="field">
                        <label class="lbl" for="edit-tahun">Tahun Anggaran</label>
                        <input class="in" id="edit-tahun" type="number" name="tahun_anggaran" min="2020" max="2040">
                    </div>
                    <div class="field">
                        <label class="lbl" for="edit-kode">Kode Program</label>
                        <input class="in" id="edit-kode" name="kode" maxlength="60" required>
                    </div>
                    <div class="field" style="grid-column:1 / -1;">
                        <label class="lbl" for="edit-nama">Nama Program</label>
                        <input class="in" id="edit-nama" name="nama" maxlength="255" required>
                    </div>
                    <div class="field">
                        <label class="lbl" for="edit-pagu">Pagu Program (Rp)</label>
                        <input class="in rupiah-input" id="edit-pagu" type="text" inputmode="numeric" autocomplete="off" name="pagu_target" placeholder="0">
                    </div>
                    <div class="field">
                        <label class="lbl" for="edit-ppk">Delegasikan ke PPK</label>
                        <select class="in" id="edit-ppk" name="ppk_id">
                            <option value="">Pilih PPK</option>
                            @foreach ($ppkList ?? [] as $u)
                                <option value="{{ $u->id }}">{{ $u->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>
            <div class="modal-foot" style="display:flex;gap:8px;justify-content:flex-end;padding:0;">
                <button type="button" class="btn btn-outline" onclick="tutupModalEditPos()">Batal</button>
                <button type="submit" class="btn btn-navy">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>
@endif

<script>
function toggleDetilRkakl(id, btn) {
    var row = document.getElementById('detil-row-' + id);
    if (!row) return;
    var open = row.style.display === 'none';
    row.style.display = open ? 'table-row' : 'none';
    btn.textContent = open ? '−' : '+';
    btn.setAttribute('aria-expanded', open ? 'true' : 'false');
}
function bukaModalEditPos(id, kode, nama, pagu, tahun, ppkId, level) {
    document.getElementById('formEditPos').action = '{{ url("/rkakl") }}/' + id;
    document.getElementById('edit-kode').value = kode;
    document.getElementById('edit-nama').value = nama;
    document.getElementById('edit-pagu').value = (pagu !== '' && pagu !== null && Number(pagu) > 0) ? Math.round(Number(pagu)).toLocaleString('id-ID') : '';
    document.getElementById('edit-tahun').value = tahun;
    document.getElementById('edit-ppk').value = ppkId;
    document.getElementById('edit-level').value = level || 'program';
    document.getElementById('modalEditPos').style.display = 'flex';
}
function tutupModalEditPos() {
    document.getElementById('modalEditPos').style.display = 'none';
}
(function () {
    var chain = ['f-program', 'f-kegiatan', 'f-kro', 'f-ro', 'f-komponen'].map(function (id) { return document.getElementById(id); });
    function filterNext(idx) {
        var parentVal = chain[idx] ? chain[idx].value : '';
        var next = chain[idx + 1];
        if (!next) return;
        Array.from(next.options).forEach(function (opt, i) {
            if (i === 0) return;
            var p = opt.getAttribute('data-parent') || '';
            var show = !parentVal || p === parentVal;
            opt.hidden = !show;
            if (!show && opt.selected) next.value = '';
        });
        filterNext(idx + 1);
    }
    chain.forEach(function (el, idx) {
        if (!el) return;
        el.addEventListener('change', function () { filterNext(idx); });
    });
    filterNext(0);
})();
</script>
@endsection
