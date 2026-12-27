@extends('layouts.app')

@section('title', 'Manajemen RKAKL')

@section('content')
@php
    $rupiah = fn ($n) => 'Rp '.number_format((float) $n, 0, ',', '.');
    $bolehKelola = \App\Support\Peran::bolehKelolaRkakl(auth()->user()->peran);
    $adaErrorTambah = $errors->any() || session('error') !== null;
@endphp

<div class="page-head">
    <div>
        <h2 class="h2">Manajemen RKAKL</h2>
        <p class="muted">Struktur hierarki DIPA/RKAKL standar SAKTI (Program &rarr; Kegiatan &rarr; KRO &rarr; RO &rarr; Komponen &rarr; Subkomponen &rarr; Akun/MAK). Total Pagu DIPA aktif: <b>{{ $rupiah($totalPaguDipa ?? 0) }}</b>.</p>
    </div>
</div>

@if ($bolehKelola)
<details class="card rkakl-add-card" data-reveal id="form-tambah-rkakl" {{ $adaErrorTambah ? 'open' : '' }}>
    <summary class="rkakl-add-summary">
        <div>
            <h3 class="card-title" style="margin:0;">
                Tambah Pos Anggaran RKAKL
                <svg class="chev" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
            </h3>
            <p class="card-sub" style="margin:2px 0 0;">Pilih induk, lalu pilih kode dari daftar postur SAKTI atau ketik manual.</p>
        </div>
    </summary>
    <form class="rkakl-add-grid" id="formRkaklTambah" method="POST" action="{{ route('rkakl.store') }}">
        @csrf
        <div>
            <label class="lbl" for="rkakl-parent">Induk (opsional)</label>
            <select class="in @error('parent_id') is-invalid @enderror" id="rkakl-parent" name="parent_id" title="Induk pos anggaran" aria-describedby="rkakl-parent-hint">
                <option value="">-- Tanpa Induk (Root) --</option>
                @foreach ($parentList ?? [] as $par)
                    @php $indent = str_repeat('— ', (int) ($par->kedalaman ?? 0)); @endphp
                    <option value="{{ $par->id }}" data-kode-lengkap="{{ $par->kodeLengkap() }}" data-level="{{ $par->level }}" @selected((string) old('parent_id') === (string) $par->id)>{{ $indent }}[{{ $par->levelLabel() }}] {{ $par->kode }} — {{ \Illuminate\Support\Str::limit($par->nama, 30) }}</option>
                @endforeach
            </select>
            <div class="hint" id="rkakl-parent-hint">Pilih induk agar level &amp; pilihan kode otomatis dipandu.</div>
            @error('parent_id') <div class="field-error">{{ $message }}</div> @enderror
        </div>
        <div>
            <label class="lbl" for="rkakl-level">Level</label>
            <select class="in @error('level') is-invalid @enderror" id="rkakl-level" name="level" aria-describedby="rkakl-level-hint">
                @foreach ($levelList ?? [] as $lk => $lv)
                    <option value="{{ $lk }}" @selected(old('level', 'akun') === $lk)>{{ $lv }}</option>
                @endforeach
            </select>
            <div class="hint" id="rkakl-level-hint">Otomatis mengikuti induk yang dipilih.</div>
            @error('level') <div class="field-error">{{ $message }}</div> @enderror
        </div>
        <div class="rkakl-kode-wrap">
            <label class="lbl" for="rkakl-kode">Kode (SAKTI / BAS)</label>
            <div class="rkakl-combo-field">
                <input class="in @error('kode') is-invalid @enderror" id="rkakl-kode" name="kode" value="{{ old('kode') }}" placeholder="Mis. 7110.BAH.002 / 521211" maxlength="60" autocomplete="off" required role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="rkakl-dropdown" aria-describedby="rkakl-kode-hint">
                <button type="button" class="rkakl-combo-toggle" id="rkakl-kode-toggle" aria-label="Tampilkan pilihan kode postur">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                </button>
                <div id="rkakl-dropdown" class="rkakl-dropdown" role="listbox" aria-label="Pilihan kode postur SAKTI" style="display:none;">
                    @foreach ($posturList ?? [] as $pk)
                        <div class="rkakl-opt" role="option" aria-selected="false" data-kode="{{ $pk['kode'] }}" data-uraian="{{ $pk['uraian'] }}" data-parent-kode="{{ $pk['parent_kode'] ?? '' }}" data-level="{{ $pk['level'] ?? '' }}">
                            <span class="rkakl-opt-kode">{{ $pk['kode'] }}</span>
                            <span class="rkakl-opt-uraian">{{ $pk['uraian'] }}</span>
                        </div>
                    @endforeach
                    <div class="rkakl-opt-empty" id="rkakl-dropdown-empty" style="display:none;"></div>
                </div>
            </div>
            <div class="hint" id="rkakl-kode-hint">Pilih dari daftar atau ketik manual. Level terdeteksi otomatis dari pola kode.</div>
            @error('kode') <div class="field-error">{{ $message }}</div> @enderror
        </div>
        <div>
            <label class="lbl" for="rkakl-nama">Uraian / Nama Pos</label>
            <input class="in @error('nama') is-invalid @enderror" id="rkakl-nama" name="nama" value="{{ old('nama') }}" placeholder="Mis. Belanja Bahan" maxlength="255" required>
            @error('nama') <div class="field-error">{{ $message }}</div> @enderror
        </div>
        <div>
            <label class="lbl" for="rkakl-pagu">Pagu Akun (Rp)</label>
            <input class="in rupiah-input @error('pagu') is-invalid @enderror" id="rkakl-pagu" type="text" inputmode="numeric" name="pagu" value="{{ old('pagu') ? number_format((float) old('pagu'), 0, ',', '.') : '' }}" placeholder="Diisi pada level Akun">
            <div class="hint" id="rkakl-pagu-hint">Hanya untuk level Akun / MAK. Level induk dihitung otomatis dari akun di bawahnya.</div>
            @error('pagu') <div class="field-error">{{ $message }}</div> @enderror
        </div>
        <div class="rkakl-submit-wrap">
            <button class="btn btn-navy btn-block" id="rkakl-submit" type="submit">Tambah</button>
        </div>
    </form>
    <div class="rkakl-preview" aria-live="polite">
        <span>Kode lengkap / MAK:</span>
        <code id="rkakl-preview-kode">—</code>
    </div>
    <p class="hint hint-top">Pagu hanya perlu diisi pada level <b>Akun / MAK</b> (6 digit, mis. <code>521211</code>, <code>532111</code>). Nominal level induk di atasnya otomatis dijumlahkan dari Akun di bawahnya.</p>
    <script>
    (function () {
        const form = document.getElementById('formRkaklTambah');
        const kodeIn = document.getElementById('rkakl-kode');
        const namaIn = document.getElementById('rkakl-nama');
        const levelSel = document.getElementById('rkakl-level');
        const paguIn = document.getElementById('rkakl-pagu');
        const parentSel = document.getElementById('rkakl-parent');
        const dd = document.getElementById('rkakl-dropdown');
        const emptyMsg = document.getElementById('rkakl-dropdown-empty');
        const comboToggle = document.getElementById('rkakl-kode-toggle');
        const previewKode = document.getElementById('rkakl-preview-kode');
        const levelHint = document.getElementById('rkakl-level-hint');
        const submitBtn = document.getElementById('rkakl-submit');
        const opts = Array.from(dd.querySelectorAll('.rkakl-opt'));

        const LEVEL_ORDER = { program: 1, kegiatan: 2, kro: 3, ro: 4, komponen: 5, subkomponen: 6, akun: 7 };
        const NEXT_LEVEL = { program: 'kegiatan', kegiatan: 'kro', kro: 'ro', ro: 'komponen', komponen: 'subkomponen', subkomponen: 'akun' };
        const levelLabels = {};
        Array.from(levelSel.options).forEach(function (o) { levelLabels[o.value] = o.textContent.trim(); });

        opts.forEach(function (o, i) {
            o.id = 'rkakl-opt-' + i;
        });

        let ddAnim = null;
        let ddOpen = false;
        let visibleOpts = [];
        let activeIndex = -1;

        function getParentOption() {
            return parentSel.options[parentSel.selectedIndex] || null;
        }

        function getParentKode() {
            const opt = getParentOption();
            return opt && opt.dataset ? (opt.dataset.kodeLengkap || '') : '';
        }

        function getParentLevel() {
            const opt = getParentOption();
            return opt && opt.dataset ? (opt.dataset.level || '') : '';
        }

        function terapkanLevel(level) {
            if (!level || !LEVEL_ORDER[level]) return;
            const parentLevel = getParentLevel();
            if (parentLevel && LEVEL_ORDER[level] <= LEVEL_ORDER[parentLevel]) return;
            const target = Array.from(levelSel.options).find(function (o) { return o.value === level && !o.disabled; });
            if (!target) return;
            if (levelSel.value !== level) {
                levelSel.value = level;
                syncPaguState();
                perbaruiHintLevel();
            }
        }

        function deteksiLevel(k) {
            const s = k.trim().toUpperCase();
            if (/^\d{6}$/.test(s)) return 'akun';
            if (/^[A-Z]{1,2}$/.test(s)) return 'subkomponen';
            if (/^\d{3}$/.test(s)) return 'komponen';
            if (/^\d{4}\.[A-Z]{3}\.[A-Z0-9]{3}$/.test(s)) return 'ro';
            if (/^\d{4}\.[A-Z]{3}$/.test(s)) return 'kro';
            if (/^\d{4}$/.test(s)) return 'kegiatan';
            if (/^\d{3}(?:\.\d{2})?\.[A-Z0-9]{2}$/.test(s)) return 'program';
            return null;
        }

        function syncPaguState() {
            const isAkun = levelSel.value === 'akun';
            paguIn.disabled = !isAkun;
            paguIn.placeholder = isAkun ? 'Nominal Pagu (Rp)' : 'Hanya untuk level Akun / MAK';
            paguIn.title = isAkun ? '' : 'Pagu hanya diisi pada level Akun / MAK';
            if (!isAkun) paguIn.value = '';
        }

        function syncLevelOptions(options) {
            const autoSelect = options && options.autoSelect;
            const parentLevel = getParentLevel();
            const minOrder = parentLevel ? (LEVEL_ORDER[parentLevel] || 0) : 0;

            Array.from(levelSel.options).forEach(function (opt) {
                const order = LEVEL_ORDER[opt.value] || 99;
                opt.disabled = Boolean(parentLevel) && order <= minOrder;
            });

            const selected = levelSel.options[levelSel.selectedIndex];
            if (parentLevel && (autoSelect || !selected || selected.disabled)) {
                const next = NEXT_LEVEL[parentLevel];
                if (next) {
                    levelSel.value = next;
                }
            }
        }

        function perbaruiHintLevel() {
            const parentLevel = getParentLevel();
            if (!parentLevel) {
                levelHint.textContent = 'Tanpa induk: pilih level manual (umumnya Program).';
                return;
            }
            const next = NEXT_LEVEL[parentLevel];
            levelHint.textContent = 'Induk level ' + (levelLabels[parentLevel] || parentLevel)
                + (next ? '. Level di bawahnya otomatis diarahkan ke ' + (levelLabels[next] || next) + '.' : '.');
        }

        function perbaruiPreview() {
            const kode = kodeIn.value.trim();
            const parentOpt = getParentOption();
            const parentLevel = getParentLevel();
            let base = parentOpt && parentOpt.value ? (parentOpt.dataset.kodeLengkap || '') : '';
            if (parentLevel === 'program') base = '';

            let full = '';
            if (kode !== '') {
                if (!base) full = kode;
                else if (kode === base || kode.indexOf(base + '.') === 0) full = kode;
                else full = base + '.' + kode;
            }
            previewKode.textContent = full !== '' ? full : '—';
        }

        function showDd() {
            if (ddOpen) return;
            ddOpen = true;
            kodeIn.setAttribute('aria-expanded', 'true');
            if (ddAnim) ddAnim.cancel();
            dd.style.display = 'block';
            ddAnim = dd.animate([
                { opacity: 0, transform: 'translateY(-6px) scale(.98)' },
                { opacity: 1, transform: 'translateY(0) scale(1)' }
            ], { duration: 180, easing: 'cubic-bezier(0.22, 0.61, 0.36, 1)' });
            ddAnim.onfinish = () => { ddAnim = null; };
        }

        function hideDd() {
            if (!ddOpen) return;
            ddOpen = false;
            kodeIn.setAttribute('aria-expanded', 'false');
            setActive(-1);
            if (ddAnim) ddAnim.cancel();
            ddAnim = dd.animate([
                { opacity: 1, transform: 'translateY(0) scale(1)' },
                { opacity: 0, transform: 'translateY(-4px) scale(.98)' }
            ], { duration: 140, easing: 'cubic-bezier(0.22, 0.61, 0.36, 1)' });
            ddAnim.onfinish = () => {
                ddAnim = null;
                if (!ddOpen) dd.style.display = 'none';
            };
        }

        function setActive(index) {
            activeIndex = index;
            opts.forEach(function (o) {
                o.classList.remove('is-active');
                o.setAttribute('aria-selected', 'false');
            });
            if (index >= 0 && visibleOpts[index]) {
                const active = visibleOpts[index];
                active.classList.add('is-active');
                active.setAttribute('aria-selected', 'true');
                kodeIn.setAttribute('aria-activedescendant', active.id);
                active.scrollIntoView({ block: 'nearest' });
            } else {
                kodeIn.removeAttribute('aria-activedescendant');
            }
        }

        function pilihOpsi(o) {
            kodeIn.value = o.dataset.kode;
            namaIn.value = o.dataset.uraian;
            terapkanLevel(o.dataset.level || deteksiLevel(o.dataset.kode));
            perbaruiPreview();
            hideDd();
        }

        function filterOpts() {
            const q = kodeIn.value.trim().toLowerCase();
            const parentKode = getParentKode();
            const rootMode = parentKode === '';
            const detected = deteksiLevel(kodeIn.value);
            if (detected) terapkanLevel(detected);

            const hasContextual = !rootMode && opts.some(function (o) { return (o.dataset.parentKode || '') === parentKode; });
            visibleOpts = [];
            opts.forEach(function (o) {
                let pMatch;
                if (!rootMode) {
                    pMatch = (o.dataset.parentKode || '') === parentKode;
                } else {
                    pMatch = q !== '' ? true : (o.dataset.parentKode || '') === '';
                }
                const qMatch = !q || o.dataset.kode.toLowerCase().includes(q) || o.dataset.uraian.toLowerCase().includes(q);
                const match = pMatch && qMatch;
                o.style.display = match ? 'flex' : 'none';
                if (match) visibleOpts.push(o);
            });

            emptyMsg.style.display = visibleOpts.length === 0 ? 'block' : 'none';
            if (visibleOpts.length === 0) {
                if (!rootMode && !hasContextual) {
                    emptyMsg.textContent = 'Belum ada postur standar di bawah induk ini. Ketik kode manual.';
                } else if (q !== '') {
                    emptyMsg.textContent = 'Kode tidak ditemukan di daftar postur. Anda tetap bisa mengetik manual.';
                } else {
                    emptyMsg.textContent = 'Belum ada pilihan postur standar. Ketik kode manual.';
                }
            }

            setActive(-1);
            if (visibleOpts.length > 0 || document.activeElement === kodeIn) showDd();
            else hideDd();
        }

        levelSel.addEventListener('change', function () {
            syncPaguState();
            perbaruiHintLevel();
        });

        parentSel.addEventListener('change', function () {
            syncLevelOptions({ autoSelect: true });
            syncPaguState();
            perbaruiHintLevel();
            perbaruiPreview();
            if (ddOpen || document.activeElement === kodeIn) filterOpts();
        });

        kodeIn.addEventListener('focus', filterOpts);
        kodeIn.addEventListener('input', function () {
            perbaruiPreview();
            filterOpts();
        });

        kodeIn.addEventListener('keydown', function (e) {
            if (e.key === 'ArrowDown') {
                e.preventDefault();
                if (!ddOpen) filterOpts();
                if (visibleOpts.length > 0) {
                    setActive(activeIndex < visibleOpts.length - 1 ? activeIndex + 1 : 0);
                }
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                if (ddOpen && visibleOpts.length > 0) {
                    setActive(activeIndex <= 0 ? visibleOpts.length - 1 : activeIndex - 1);
                }
            } else if (e.key === 'Enter') {
                if (ddOpen && activeIndex >= 0 && visibleOpts[activeIndex]) {
                    e.preventDefault();
                    pilihOpsi(visibleOpts[activeIndex]);
                }
            } else if (e.key === 'Escape') {
                if (ddOpen) {
                    e.preventDefault();
                    hideDd();
                }
            } else if (e.key === 'Tab') {
                hideDd();
            }
        });

        comboToggle.addEventListener('click', function (e) {
            e.stopPropagation();
            if (ddOpen) hideDd();
            else {
                kodeIn.focus();
                if (!ddOpen) filterOpts();
            }
        });

        opts.forEach(function (o) {
            o.addEventListener('mouseenter', function () {
                const idx = visibleOpts.indexOf(o);
                if (idx >= 0) setActive(idx);
            });
            o.addEventListener('mousedown', function (e) {
                e.preventDefault();
                pilihOpsi(o);
            });
        });

        document.addEventListener('click', function (e) {
            if (!kodeIn.contains(e.target) && !dd.contains(e.target) && !comboToggle.contains(e.target)) {
                hideDd();
            }
        });

        form.addEventListener('submit', function () {
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.textContent = 'Menyimpan...';
            }
        });

        window.pilihIndukRkakl = function (parentId) {
            const card = document.getElementById('form-tambah-rkakl');
            if (card && card.tagName === 'DETAILS') card.open = true;
            parentSel.value = String(parentId);
            syncLevelOptions({ autoSelect: true });
            syncPaguState();
            perbaruiHintLevel();
            perbaruiPreview();
            card.scrollIntoView({ behavior: 'smooth', block: 'center' });
            kodeIn.focus();
            filterOpts();
        };

        syncLevelOptions();
        syncPaguState();
        perbaruiHintLevel();
        perbaruiPreview();

        const firstInvalid = form.querySelector('.is-invalid');
        if (firstInvalid) {
            const card = document.getElementById('form-tambah-rkakl');
            if (card && card.tagName === 'DETAILS') card.open = true;
            requestAnimationFrame(function () {
                firstInvalid.scrollIntoView({ behavior: 'smooth', block: 'center' });
                firstInvalid.focus({ preventScroll: true });
            });
        }
    })();
    </script>
</details>
@endif

@php
    $rkaklFilterCount = (request('level') ? 1 : 0) + (request('status') ? 1 : 0);
@endphp
<form class="card filters filters-collapsible{{ $rkaklFilterCount > 0 ? ' is-expanded' : '' }}" method="GET" action="{{ route('rkakl.index') }}">
    <input class="in filter-search" type="search" enterkeyhint="search" name="q" value="{{ request('q') }}" placeholder="Cari kode / MAK lengkap / uraian">

    <button type="button" class="mobile-filter-toggle" aria-expanded="{{ $rkaklFilterCount > 0 ? 'true' : 'false' }}" aria-controls="rkaklFilterExtras" onclick="var f=this.closest('.filters-collapsible');var open=f.classList.toggle('is-expanded');this.setAttribute('aria-expanded',open?'true':'false');">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/></svg>
        <span>Filter</span>
        @if ($rkaklFilterCount > 0)
            <span class="mobile-filter-badge">{{ $rkaklFilterCount }}</span>
        @endif
    </button>

    <div class="filter-extras" id="rkaklFilterExtras">
        <select class="in" name="level">
            <option value="">Semua level</option>
            @foreach ($levelList ?? [] as $lk => $lv)
                <option value="{{ $lk }}" @selected(request('level') === $lk)>{{ $lv }}</option>
            @endforeach
        </select>
        <select class="in" name="status">
            <option value="">Semua status</option>
            @foreach (\App\Models\RoKro::STATUS_LABEL as $k => $v)
                <option value="{{ $k }}" @selected(request('status') === $k)>{{ $v }}</option>
            @endforeach
        </select>
    </div>

    <button class="btn btn-navy filter-submit" type="submit">Terapkan</button>
</form>

<div class="card" data-reveal>
    <div class="table-wrap">
        <table class="tbl">
            <thead><tr><th>Kode &amp; Struktur RKAKL</th><th>Level</th><th class="r">Pagu</th><th>Paket Pengadaan</th><th>Status</th><th></th></tr></thead>
            <tbody>
                @forelse ($items as $ro)
                    @php
                        $depth = (int) ($ro->kedalaman ?? 0);
                        $isAkun = $ro->adalahAkun();
                    @endphp
                    <tr class="{{ $isAkun ? '' : 'rkakl-row-parent' }}">
                        <td class="rkakl-indent" style="--depth: {{ $depth }};">
                            @if ($depth > 0)
                                <span class="rkakl-branch" aria-hidden="true">&#x2514;</span>
                            @endif
                            <span class="nomor rkakl-kode">{{ $ro->kode }}</span>
                            <span class="rkakl-nama{{ $isAkun ? '' : ' is-parent' }}">{{ $ro->nama }}</span>
                            @if ($isAkun && $ro->kodeLengkap() !== $ro->kode)
                                <span class="table-sub">MAK: {{ $ro->kodeLengkap() }}</span>
                            @endif
                        </td>
                        <td>
                            <span class="badge">{{ $ro->levelLabel() }}</span>
                            @if ($ro->sumber_dana)
                                <span class="badge {{ $ro->sumber_dana === 'RM' ? 'selesai' : 'proses' }}" title="Sumber Dana {{ $ro->sumber_dana }}">{{ $ro->sumber_dana }}</span>
                            @endif
                        </td>
                        <td class="r{{ $isAkun ? '' : ' fw-700' }}">{{ $rupiah($ro->paguEfektif()) }}</td>
                        <td>
                            @if ($ro->pakets->isNotEmpty())
                                {{ $ro->pakets->count() }} paket
                                <span class="table-sub">{{ $ro->pakets->pluck('nama')->take(2)->implode(', ') }}{{ $ro->pakets->count() > 2 ? '…' : '' }}</span>
                            @elseif ($ro->adalahAkunPengadaan())
                                <span class="muted">Belum ada paket</span>
                            @else
                                <span class="muted">-</span>
                            @endif
                        </td>
                        <td>
                            <span class="badge {{ $ro->status === 'aktif' ? 'selesai' : ($ro->status === 'void' ? 'tolak' : 'dikembalikan') }}">{{ $ro->statusLabel() }}</span>
                        </td>
                        <td class="r">
                            <div class="row-actions">
                                @if ($bolehKelola && $ro->aktif() && ! $isAkun)
                                    <button type="button" class="btn btn-outline btn-sm" onclick="pilihIndukRkakl({{ $ro->id }})">+ Sub</button>
                                @endif
                                <a class="btn btn-outline btn-sm" href="{{ route('rkakl.show', $ro) }}">Detail</a>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="empty">Belum ada pos anggaran RKAKL.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
