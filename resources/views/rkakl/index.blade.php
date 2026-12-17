@extends('layouts.app')

@section('title', 'Manajemen RKAKL')

@section('content')
@php
    $rupiah = fn ($n) => 'Rp '.number_format((float) $n, 0, ',', '.');
    $bolehKelola = \App\Support\Peran::bolehKelolaRkakl(auth()->user()->peran);
    $levelColors = [
        'program' => '#1e3a8a',
        'kegiatan' => '#1d4ed8',
        'kro' => '#0369a1',
        'ro' => '#0f766e',
        'komponen' => '#4338ca',
        'subkomponen' => '#6d28d9',
        'akun' => '#b45309',
    ];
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
    <form method="POST" action="{{ route('rkakl.store') }}" style="display:grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); gap:10px; align-items:end;">
        @csrf
        <div>
            <label class="lbl" for="rkakl-parent" style="font-size:.82rem;">Induk (opsional)</label>
            <select class="in" id="rkakl-parent" name="parent_id" title="Induk pos anggaran">
                <option value="">-- Tanpa Induk (Root) --</option>
                @foreach ($parentList ?? [] as $par)
                    @php $indent = str_repeat('— ', (int) ($par->kedalaman ?? 0)); @endphp
                    <option value="{{ $par->id }}" @selected((string) old('parent_id') === (string) $par->id)>{{ $indent }}[{{ $par->levelLabel() }}] {{ $par->kode }} — {{ \Illuminate\Support\Str::limit($par->nama, 30) }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="lbl" for="rkakl-level" style="font-size:.82rem;">Level</label>
            <select class="in" id="rkakl-level" name="level">
                @foreach ($levelList ?? [] as $lk => $lv)
                    <option value="{{ $lk }}" @selected(old('level', 'akun') === $lk)>{{ $lv }}</option>
                @endforeach
            </select>
        </div>
        <div style="position:relative;">
            <label class="lbl" for="rkakl-kode" style="font-size:.82rem;">Kode (SAKTI / BAS)</label>
            <input class="in" id="rkakl-kode" name="kode" value="{{ old('kode') }}" placeholder="Mis. 7110.BAH.001 / 521211" maxlength="60" autocomplete="off" required>
            <div id="rkakl-dropdown" class="rkakl-dropdown" style="display:none;">
                @foreach ($posturList ?? [] as $pk)
                    <div class="rkakl-opt" data-kode="{{ $pk['kode'] }}" data-uraian="{{ $pk['uraian'] }}" style="padding:8px 12px; cursor:pointer; border-bottom:1px solid #f1f5f9; display:flex; gap:10px; align-items:baseline; font-size:.88rem;">
                        <span style="font-weight:700; color:#1e3a8a; min-width:95px; flex-shrink:0;">{{ $pk['kode'] }}</span>
                        <span style="color:#334155;">{{ $pk['uraian'] }}</span>
                    </div>
                @endforeach
            </div>
        </div>
        <div>
            <label class="lbl" for="rkakl-nama" style="font-size:.82rem;">Uraian / Nama Pos</label>
            <input class="in" id="rkakl-nama" name="nama" value="{{ old('nama') }}" placeholder="Mis. Belanja Bahan" maxlength="255" required>
        </div>
        <div>
            <label class="lbl" for="rkakl-pagu" style="font-size:.82rem;">Pagu Akun (Rp)</label>
            <input class="in rupiah-input" id="rkakl-pagu" type="text" inputmode="numeric" name="pagu" value="{{ old('pagu') ? number_format((float) old('pagu'), 0, ',', '.') : '' }}" placeholder="Diisi pada level Akun">
        </div>
        <div>
            <button class="btn btn-navy" type="submit" style="width:100%;">Tambah</button>
        </div>
    </form>
    <p class="hint" style="margin-top:8px;">Pagu hanya perlu diisi pada level <b>Akun / MAK</b> (6 digit, mis. <code>521211</code>, <code>532111</code>). Nominal level induk di atasnya otomatis dijumlahkan dari Akun di bawahnya.</p>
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
            if (/^\d{4}\.[A-Z]{3}\.\d{3}$/.test(s)) return 'ro';
            if (/^\d{4}\.[A-Z]{3}$/.test(s)) return 'kro';
            if (/^\d{4}$/.test(s)) return 'kegiatan';
            if (/^\d{3}\.[A-Z0-9]{2}$/.test(s)) return 'program';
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

        function filterOpts() {
            const q = kodeIn.value.trim().toLowerCase();
            const detected = deteksiLevel(kodeIn.value);
            if (detected) {
                levelSel.value = detected;
                syncPaguState();
            }
            let visible = 0;
            opts.forEach(o => {
                const match = !q || o.dataset.kode.toLowerCase().includes(q) || o.dataset.uraian.toLowerCase().includes(q);
                o.style.display = match ? 'flex' : 'none';
                if (match) visible++;
            });
            if (visible > 0) showDd();
            else hideDd();
        }

        kodeIn.addEventListener('focus', filterOpts);
        kodeIn.addEventListener('input', filterOpts);

        opts.forEach(o => {
            o.addEventListener('mouseenter', () => o.style.background = '#f8fafc');
            o.addEventListener('mouseleave', () => o.style.background = '#fff');
            o.addEventListener('mousedown', function (e) {
                e.preventDefault();
                kodeIn.value = o.dataset.kode;
                namaIn.value = o.dataset.uraian;
                const detected = deteksiLevel(o.dataset.kode);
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

<form class="card filters" method="GET" action="{{ route('rkakl.index') }}" style="display:grid; grid-template-columns: 2fr 1fr 1fr auto; gap:10px;">
    <input class="in" name="q" value="{{ request('q') }}" placeholder="Cari kode / MAK lengkap / uraian">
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
    <button class="btn btn-navy" type="submit">Terapkan</button>
</form>

<div class="card" data-reveal>
    <div class="table-wrap">
        <table class="tbl">
            <thead><tr><th>Kode &amp; Struktur RKAKL</th><th>Level</th><th class="r">Pagu</th><th>Paket Pengadaan</th><th>Status</th><th></th></tr></thead>
            <tbody>
                @forelse ($items as $ro)
                    @php
                        $depth = (int) ($ro->kedalaman ?? 0);
                        $lvl = $ro->level ?? 'akun';
                        $warna = $levelColors[$lvl] ?? '#334155';
                        $isAkun = $ro->adalahAkun();
                    @endphp
                    <tr style="{{ $isAkun ? '' : 'background:#f8fafc;' }}">
                        <td style="padding-left: {{ 12 + ($depth * 18) }}px;">
                            @if ($depth > 0)
                                <span style="color:#94a3b8; margin-right:4px;">&#x2514;</span>
                            @endif
                            <span class="nomor" style="font-weight:{{ $isAkun ? '600' : '700' }}; color:{{ $warna }};">{{ $ro->kode }}</span>
                            <span style="margin-left:6px; font-weight:{{ $isAkun ? '400' : '600' }};">{{ $ro->nama }}</span>
                            @if ($isAkun && $ro->kodeLengkap() !== $ro->kode)
                                <div class="muted" style="font-size:.78rem; margin-top:2px;">MAK: {{ $ro->kodeLengkap() }}</div>
                            @endif
                        </td>
                        <td>
                            <span class="badge" style="background:{{ $warna }}15; color:{{ $warna }}; border:1px solid {{ $warna }}30;">{{ $ro->levelLabel() }}</span>
                        </td>
                        <td class="r" style="font-weight:{{ $isAkun ? '600' : '700' }};">{{ $rupiah($ro->paguEfektif()) }}</td>
                        <td>
                            @if ($ro->pakets->isNotEmpty())
                                {{ $ro->pakets->count() }} paket
                                <div class="muted" style="font-size:.78rem;">{{ $ro->pakets->pluck('nama')->take(2)->implode(', ') }}{{ $ro->pakets->count() > 2 ? '…' : '' }}</div>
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
