@extends('layouts.app')

@section('title', 'Manajemen RKAKL')

@section('content')
@php
    $rupiah = fn ($n) => 'Rp '.number_format((float) $n, 0, ',', '.');
    $bolehKelola = \App\Support\Peran::bolehKelolaRkakl(auth()->user()->peran);
@endphp

<div class="page-head">
    <div>
        <h2 class="h2">Manajemen RKAKL</h2>
        <p class="muted">Struktur hierarki DIPA/RKAKL standar SAKTI (Program &rarr; Kegiatan &rarr; KRO &rarr; RO &rarr; Komponen &rarr; Subkomponen &rarr; Akun/MAK). Total Pagu DIPA aktif: <b>{{ $rupiah($totalPaguDipa ?? 0) }}</b>.</p>
    </div>
</div>

@if ($bolehKelola)
<div class="card" data-reveal id="form-tambah-rkakl">
    <h3 class="card-title">Tambah Pos Anggaran RKAKL</h3>
    <form class="rkakl-add-grid" method="POST" action="{{ route('rkakl.store') }}">
        @csrf
        <div>
            <label class="lbl" for="rkakl-parent">Induk (opsional)</label>
            <select class="in @error('parent_id') is-invalid @enderror" id="rkakl-parent" name="parent_id" title="Induk pos anggaran">
                <option value="">-- Tanpa Induk (Root) --</option>
                @foreach ($parentList ?? [] as $par)
                    @php $indent = str_repeat('— ', (int) ($par->kedalaman ?? 0)); @endphp
                    <option value="{{ $par->id }}" data-kode-lengkap="{{ $par->kodeLengkap() }}" @selected((string) old('parent_id') === (string) $par->id)>{{ $indent }}[{{ $par->levelLabel() }}] {{ $par->kode }} — {{ \Illuminate\Support\Str::limit($par->nama, 30) }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="lbl" for="rkakl-level">Level</label>
            <select class="in @error('level') is-invalid @enderror" id="rkakl-level" name="level">
                @foreach ($levelList ?? [] as $lk => $lv)
                    <option value="{{ $lk }}" @selected(old('level', 'akun') === $lk)>{{ $lv }}</option>
                @endforeach
            </select>
        </div>
        <div class="rkakl-kode-wrap">
            <label class="lbl" for="rkakl-kode">Kode (SAKTI / BAS)</label>
            <input class="in @error('kode') is-invalid @enderror" id="rkakl-kode" name="kode" value="{{ old('kode') }}" placeholder="Mis. 7110.BAH.002 / 521211" maxlength="60" autocomplete="off" required>
            <div id="rkakl-dropdown" class="rkakl-dropdown" style="display:none;">
                @foreach ($posturList ?? [] as $pk)
                    <div class="rkakl-opt" data-kode="{{ $pk['kode'] }}" data-uraian="{{ $pk['uraian'] }}" data-parent-kode="{{ $pk['parent_kode'] ?? '' }}" data-level="{{ $pk['level'] ?? '' }}">
                        <span class="rkakl-opt-kode">{{ $pk['kode'] }}</span>
                        <span class="rkakl-opt-uraian">{{ $pk['uraian'] }}</span>
                    </div>
                @endforeach
            </div>
        </div>
        <div>
            <label class="lbl" for="rkakl-nama">Uraian / Nama Pos</label>
            <input class="in @error('nama') is-invalid @enderror" id="rkakl-nama" name="nama" value="{{ old('nama') }}" placeholder="Mis. Belanja Bahan" maxlength="255" required>
        </div>
        <div>
            <label class="lbl" for="rkakl-pagu">Pagu Akun (Rp)</label>
            <input class="in rupiah-input @error('pagu') is-invalid @enderror" id="rkakl-pagu" type="text" inputmode="numeric" name="pagu" value="{{ old('pagu') ? number_format((float) old('pagu'), 0, ',', '.') : '' }}" placeholder="Diisi pada level Akun">
        </div>
        <div>
            <button class="btn btn-navy btn-block" type="submit">Tambah</button>
        </div>
    </form>
    @if ($errors->hasAny(['parent_id', 'level', 'kode', 'nama', 'pagu']))
        <div class="field-error">Periksa kembali isian pos anggaran di atas.</div>
    @endif
    <p class="hint hint-top">Pagu hanya perlu diisi pada level <b>Akun / MAK</b> (6 digit, mis. <code>521211</code>, <code>532111</code>). Nominal level induk di atasnya otomatis dijumlahkan dari Akun di bawahnya.</p>
    <script>
    (function () {
        const kodeIn = document.getElementById('rkakl-kode');
        const namaIn = document.getElementById('rkakl-nama');
        const levelSel = document.getElementById('rkakl-level');
        const paguIn = document.getElementById('rkakl-pagu');
        const dd = document.getElementById('rkakl-dropdown');
        const opts = Array.from(dd.querySelectorAll('.rkakl-opt'));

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
            paguIn.placeholder = isAkun ? 'Nominal Pagu (Rp)' : 'Otomatis dari sub-pos';
        }

        levelSel.addEventListener('change', syncPaguState);
        syncPaguState();

        let ddAnim = null;
        let ddOpen = false;

        function showDd() {
            if (ddOpen) return;
            ddOpen = true;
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

        const parentSel = document.getElementById('rkakl-parent');

        function getSelectedParentKode() {
            const opt = parentSel.options[parentSel.selectedIndex];
            return opt && opt.dataset ? (opt.dataset.kodeLengkap || '') : '';
        }

        function filterOpts() {
            const q = kodeIn.value.trim().toLowerCase();
            const parentKode = getSelectedParentKode();
            const detected = deteksiLevel(kodeIn.value);
            if (detected) {
                levelSel.value = detected;
                syncPaguState();
            }
            const hasContextual = parentKode !== '' && opts.some(o => (o.dataset.parentKode || '') === parentKode);
            let visible = 0;
            opts.forEach(o => {
                const pMatch = hasContextual
                    ? (o.dataset.parentKode || '') === parentKode
                    : (parentKode === '' && !q ? (o.dataset.parentKode || '') === '' : true);
                const qMatch = !q || o.dataset.kode.toLowerCase().includes(q) || o.dataset.uraian.toLowerCase().includes(q);
                const match = pMatch && qMatch;
                o.style.display = match ? 'flex' : 'none';
                if (match) visible++;
            });
            if (visible > 0) showDd();
            else hideDd();
        }

        kodeIn.addEventListener('focus', filterOpts);
        kodeIn.addEventListener('input', filterOpts);
        parentSel.addEventListener('change', () => {
            if (document.activeElement === kodeIn) filterOpts();
        });

        opts.forEach(o => {
            o.addEventListener('mouseenter', () => o.style.background = '#f8fafc');
            o.addEventListener('mouseleave', () => o.style.background = '#fff');
            o.addEventListener('mousedown', function (e) {
                e.preventDefault();
                kodeIn.value = o.dataset.kode;
                namaIn.value = o.dataset.uraian;
                const detected = o.dataset.level || deteksiLevel(o.dataset.kode);
                if (detected) {
                    levelSel.value = detected;
                    syncPaguState();
                }
                hideDd();
            });
        });

        document.addEventListener('click', function (e) {
            if (!kodeIn.contains(e.target) && !dd.contains(e.target)) {
                hideDd();
            }
        });

        window.pilihIndukRkakl = function (parentId) {
            const sel = document.getElementById('rkakl-parent');
            sel.value = String(parentId);
            document.getElementById('form-tambah-rkakl').scrollIntoView({ behavior: 'smooth', block: 'center' });
            kodeIn.focus();
        };
    })();
    </script>
</div>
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
