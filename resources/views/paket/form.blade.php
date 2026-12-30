@extends('layouts.app')

@section('title', $paket ? 'Edit Paket' : 'Tambah Paket')

@section('content')
@php
    $rupiah = fn ($n) => 'Rp '.number_format((float) $n, 0, ',', '.');
    $pilih = old('ro_kro_id', $paket->ro_kro_id ?? '');
    $selectedDetils = collect(old('detil_ids', $paket ? $paket->detils->pluck('id')->all() : []))->map(fn ($x) => (int) $x)->all();
    $v = fn ($k) => old($k, $paket->$k ?? '');
    $dikecualikan = (bool) old('dikecualikan', $paket->dikecualikan ?? false);
@endphp
<div class="page-head">
    <div>
        <h2 class="h2">{{ $paket ? 'Edit Paket Pengadaan (RUP)' : 'Tambah Paket Pengadaan (RUP)' }}</h2>
        <p class="muted">Isi data paket sesuai urutan RUP. Pilih satu atau beberapa detail akun belanja pada bagian <b>Anggaran</b>.</p>
    </div>
    <a class="btn btn-outline" href="{{ route('paket.index') }}">&larr; Kembali</a>
</div>

<form class="card" method="POST" action="{{ $paket ? route('paket.update', $paket) : route('paket.store') }}">
    @csrf
    @if ($paket) @method('PUT') @endif

    <div class="form-grid-2">
        <div class="field">
            <label class="lbl" for="kode_rup">Kode RUP</label>
            <input class="in @error('kode_rup') is-invalid @enderror" id="kode_rup" name="kode_rup" value="{{ $v('kode_rup') }}" maxlength="50" required>
            @error('kode_rup') <div class="field-error">{{ $message }}</div> @enderror
        </div>
        <div class="field">
            <label class="lbl" for="nama">Nama Paket</label>
            <input class="in @error('nama') is-invalid @enderror" id="nama" name="nama" value="{{ $v('nama') }}" maxlength="255" required placeholder="Contoh: Pengadaan Belanja Sewa Kendaraan...">
            @error('nama') <div class="field-error">{{ $message }}</div> @enderror
        </div>
    </div>

    <div class="field">
        <label class="lbl" for="jenis_pengadaan">Jenis Pengadaan</label>
        @php $jp = old('jenis_pengadaan', $paket->jenis_pengadaan ?? ''); @endphp
        <select class="in @error('jenis_pengadaan') is-invalid @enderror" id="jenis_pengadaan" name="jenis_pengadaan" required>
            <option value="">Pilih Jenis Pengadaan…</option>
            @foreach (['Barang', 'Jasa Konsultansi', 'Jasa Lainnya', 'Pekerjaan Konstruksi'] as $opt)
                <option value="{{ $opt }}" @selected($jp === $opt)>{{ $opt }}</option>
            @endforeach
        </select>
        @error('jenis_pengadaan') <div class="field-error">{{ $message }}</div> @enderror
    </div>

    <div class="revisi-filter-bar" style="margin-bottom:12px;">
        <div class="revisi-filter-head">
            <label class="lbl" style="margin:0;">Filter RKAKL (Akun Belanja)</label>
            <div class="revisi-filter-meta">
                <span class="hint" id="pf-info" aria-live="polite"></span>
                <button type="button" class="btn btn-outline btn-sm" id="btnResetFilterPaket">Reset Filter</button>
            </div>
        </div>
        <div class="revisi-filter-grid">
            <div class="revisi-filter-item">
                <label for="pf-program">Program</label>
                <select class="in" id="pf-program" aria-label="Filter Program"><option value="">Semua Program</option>@foreach ($opsiFilter['program'] ?? [] as $opt)<option value="{{ $opt->id }}">{{ $opt->kode }} - {{ $opt->nama }}</option>@endforeach</select>
            </div>
            <div class="revisi-filter-item">
                <label for="pf-kegiatan">Kegiatan</label>
                <select class="in" id="pf-kegiatan" aria-label="Filter Kegiatan"><option value="">Semua Kegiatan</option>@foreach ($opsiFilter['kegiatan'] ?? [] as $opt)<option value="{{ $opt->id }}" data-parent="{{ $opt->parent_id }}">{{ $opt->kode }} - {{ $opt->nama }}</option>@endforeach</select>
            </div>
            <div class="revisi-filter-item">
                <label for="pf-kro">KRO</label>
                <select class="in" id="pf-kro" aria-label="Filter KRO"><option value="">Semua KRO</option>@foreach ($opsiFilter['kro'] ?? [] as $opt)<option value="{{ $opt->id }}" data-parent="{{ $opt->parent_id }}">{{ $opt->kode }} - {{ $opt->nama }}</option>@endforeach</select>
            </div>
            <div class="revisi-filter-item">
                <label for="pf-ro">RO</label>
                <select class="in" id="pf-ro" aria-label="Filter RO"><option value="">Semua RO</option>@foreach ($opsiFilter['ro'] ?? [] as $opt)<option value="{{ $opt->id }}" data-parent="{{ $opt->parent_id }}">{{ $opt->kode }} - {{ $opt->nama }}</option>@endforeach</select>
            </div>
            <div class="revisi-filter-item">
                <label for="pf-komponen">Komponen</label>
                <select class="in" id="pf-komponen" aria-label="Filter Komponen"><option value="">Semua Komponen</option>@foreach ($opsiFilter['komponen'] ?? [] as $opt)<option value="{{ $opt->id }}" data-parent="{{ $opt->parent_id }}">{{ $opt->kode }} - {{ $opt->nama }}</option>@endforeach</select>
            </div>
        </div>
    </div>

    <div class="field" style="border:1px solid var(--border);border-radius:10px;padding:12px;background:var(--bg-subtle);">
        <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap;margin-bottom:8px;">
            <label class="lbl" style="margin:0;">Anggaran (Detail Akun Belanja)</label>
            <span style="font-size:13px;">Total Pagu Dipilih: <b id="totalDetilPagu">{{ $rupiah($paket ? $paket->totalPagu() : 0) }}</b></span>
        </div>

        <div id="selectedChipsWrap" style="display:none;flex-direction:column;gap:8px;margin-bottom:10px;padding:10px 12px;background:var(--bg-surface);border:1px solid var(--border);border-radius:var(--r-sm);">
            <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap;">
                <span id="selectedCountLabel" style="font-size:12px;font-weight:600;color:var(--text-secondary);"></span>
                <button type="button" id="btnClearAllDetil" style="border:none;background:none;padding:0;font-size:12px;font-weight:600;color:var(--err);cursor:pointer;">Hapus semua</button>
            </div>
            <div id="selectedChips" style="display:flex;flex-wrap:wrap;gap:6px;align-items:center;"></div>
        </div>

        @if (($detilList ?? collect())->isNotEmpty())
            <div class="table-wrap" style="max-height:280px;overflow-y:auto;background:var(--bg-surface);border:1px solid var(--border);border-radius:8px;margin-bottom:10px;">
                <table class="tbl" style="margin:0;">
                    <thead>
                        <tr>
                            <th style="width:90px;">Kode</th>
                            <th>Detail Akun Belanja</th>
                            <th class="r" style="width:140px;">Jumlah Pagu</th>
                            <th class="r" style="width:60px;">Pilih</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($detilList as $dt)
                            @php
                                $checked = in_array((int) $dt->id, $selectedDetils, true);
                                $ancestors = $dt->roKro ? $dt->roKro->rantaiInduk(false)->pluck('id')->implode(',') : '';
                                $kodeMakLengkap = $dt->roKro ? $dt->roKro->kodeLengkap().' · '.$dt->roKro->nama : '-';
                            @endphp
                            <tr class="detil-row" data-ancestors="{{ $ancestors }}">
                                <td class="nomor">{{ $dt->roKro?->kode ?? '-' }}</td>
                                <td>{{ $dt->uraian }}</td>
                                <td class="r" style="font-variant-numeric:tabular-nums;">{{ $rupiah($dt->jumlah) }}</td>
                                <td class="r">
                                    <label style="cursor:pointer;display:inline-flex;align-items:center;gap:4px;">
                                        <input type="checkbox" class="chk-detil" name="detil_ids[]" value="{{ $dt->id }}" data-jumlah="{{ (float) $dt->jumlah }}" data-ro="{{ $dt->ro_kro_id }}" data-kode="{{ $dt->roKro?->kode ?? '-' }}" data-mak="{{ $kodeMakLengkap }}" data-uraian="{{ $dt->uraian }}" @checked($checked)>
                                        <span class="badge {{ $checked ? 'selesai' : '' }}">+</span>
                                    </label>
                                </td>
                            </tr>
                        @endforeach
                        <tr id="detilEmptyRow" style="display:none;">
                            <td colspan="4" class="muted" style="text-align:center;padding:16px;">Tidak ada detail akun belanja untuk filter yang dipilih.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        @endif

        @php
            $hasManualOnly = ($pilih !== '' && count($selectedDetils) === 0) || $errors->has('ro_kro_id') || $errors->has('pagu_paket');
        @endphp

        <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;padding:10px 12px;background:var(--bg-surface);border:1px solid var(--border);border-radius:8px;">
            <div style="display:flex;gap:20px;flex-wrap:wrap;align-items:center;min-width:0;flex:1;">
                <div style="min-width:0;">
                    <div class="hint" style="font-size:11px;margin-bottom:2px;">Akun / MAK Utama (otomatis)</div>
                    <div id="summaryMak" style="font-size:13px;font-weight:600;color:var(--text-primary);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:460px;">Pilih detail akun belanja di atas</div>
                </div>
                <div>
                    <div class="hint" style="font-size:11px;margin-bottom:2px;">Total Pagu Paket</div>
                    <div id="summaryPagu" style="font-size:14px;font-weight:700;color:var(--navy-900);font-variant-numeric:tabular-nums;">{{ $rupiah($paket ? $paket->totalPagu() : 0) }}</div>
                </div>
            </div>
            <button type="button" class="btn btn-outline btn-sm" id="btnToggleManualMak" aria-expanded="{{ $hasManualOnly ? 'true' : 'false' }}" aria-controls="manualAkunPanel">
                {{ $hasManualOnly ? 'Sembunyikan pilih manual' : 'Tidak ada detail? Pilih Akun / MAK langsung' }}
            </button>
        </div>

        <div id="manualAkunPanel" class="form-grid-2" style="display:{{ $hasManualOnly ? 'grid' : 'none' }};margin-top:10px;padding:12px;background:var(--bg-surface);border:1px solid var(--border);border-radius:8px;">
            <div>
                <label class="lbl-sm" for="ro_kro_id">Akun / MAK Langsung (opsional jika tanpa detail)</label>
                <select class="in @error('ro_kro_id') is-invalid @enderror" id="ro_kro_id" name="ro_kro_id">
                    <option value="">Otomatis dari Detail Anggaran…</option>
                    @foreach ($roList as $ro)
                        @php
                            $sisaRo = $ro->sisaPaguPaket($paket?->id);
                            $roAncestors = $ro->rantaiInduk(false)->pluck('id')->implode(',');
                        @endphp
                        <option value="{{ $ro->id }}" data-sisa="{{ $sisaRo }}" data-ancestors="{{ $roAncestors }}" @selected((string) $pilih === (string) $ro->id)>{{ $ro->kodeLengkap() }} · {{ $ro->nama }} (Sisa: {{ $rupiah($sisaRo) }})</option>
                    @endforeach
                </select>
                @error('ro_kro_id') <div class="field-error">{{ $message }}</div> @enderror
            </div>
            <div>
                <label class="lbl-sm" for="pagu_paket">Pagu Paket (Rp)</label>
                @php $pp = old('pagu_paket', $paket ? (float) $paket->totalPagu() : ''); @endphp
                <input class="in rupiah-input @error('pagu_paket') is-invalid @enderror" id="pagu_paket" type="text" inputmode="numeric" name="pagu_paket" value="{{ $pp !== '' ? number_format((float) $pp, 0, ',', '.') : '' }}" placeholder="Otomatis dari total detail">
                @error('pagu_paket') <div class="field-error">{{ $message }}</div> @enderror
            </div>
        </div>
    </div>

    <div class="form-grid-2">
        <div class="field">
            <label class="lbl" for="dikecualikan">Pengadaan Dikecualikan</label>
            <select class="in" id="dikecualikan" name="dikecualikan">
                <option value="0" @selected(! $dikecualikan)>Tidak</option>
                <option value="1" @selected($dikecualikan)>Ya</option>
            </select>
        </div>
        <div class="field" id="wrap-metode" style="display:{{ $dikecualikan ? 'none' : 'block' }};">
            <label class="lbl" for="metode_pemilihan">Metode Pengadaan</label>
            @php $mp = old('metode_pemilihan', $paket->metode_pemilihan ?? ''); @endphp
            <select class="in @error('metode_pemilihan') is-invalid @enderror" id="metode_pemilihan" name="metode_pemilihan">
                <option value="">Pilih Metode Pengadaan…</option>
                @foreach (['E-Purchasing', 'Pengadaan Langsung', 'Penunjukan Langsung', 'Seleksi', 'Tender', 'Tender Cepat'] as $opt)
                    <option value="{{ $opt }}" @selected($mp === $opt)>{{ $opt }}</option>
                @endforeach
            </select>
            @error('metode_pemilihan') <div class="field-error">{{ $message }}</div> @enderror
        </div>
    </div>

    <div class="field">
        <label class="lbl">Pelaksanaan Kontrak</label>
        <div class="form-grid-2">
            <div>
                <label class="lbl-sm" for="bulan_awal">Bulan Awal</label>
                <input class="in" id="bulan_awal" name="bulan_mulai" type="month" value="{{ old('bulan_mulai', $paket->bulan_mulai ?? '') }}" required>
            </div>
            <div>
                <label class="lbl-sm" for="bulan_akhir">Bulan Akhir</label>
                <input class="in" id="bulan_akhir" name="bulan_selesai" type="month" value="{{ old('bulan_selesai', $paket->bulan_selesai ?? '') }}" required>
            </div>
        </div>
        <input type="hidden" id="waktu_pelaksanaan" name="waktu_pelaksanaan" value="{{ $v('waktu_pelaksanaan') }}">
        @error('waktu_pelaksanaan') <div class="field-error">{{ $message }}</div> @enderror
    </div>

    <div class="decide">
        <button class="btn btn-navy" type="submit">Simpan</button>
        <a class="btn btn-outline" href="{{ route('paket.index') }}">Batal</a>
    </div>
</form>

<script>
(function () {
    const dikecSel = document.getElementById('dikecualikan');
    const wrapMetode = document.getElementById('wrap-metode');
    const metSel = document.getElementById('metode_pemilihan');
    function syncMetode() {
        const ya = dikecSel.value === '1';
        wrapMetode.style.display = ya ? 'none' : 'block';
        metSel.required = !ya;
    }
    dikecSel.addEventListener('change', syncMetode);
    syncMetode();

    const chks = document.querySelectorAll('.chk-detil');
    const totalEl = document.getElementById('totalDetilPagu');
    const summaryMak = document.getElementById('summaryMak');
    const summaryPagu = document.getElementById('summaryPagu');
    const paguIn = document.getElementById('pagu_paket');
    const roSel = document.getElementById('ro_kro_id');
    const chipsWrap = document.getElementById('selectedChipsWrap');
    const chipsCount = document.getElementById('selectedCountLabel');
    const chipsBox = document.getElementById('selectedChips');
    const btnClearAll = document.getElementById('btnClearAllDetil');
    const manualPanel = document.getElementById('manualAkunPanel');
    const btnManual = document.getElementById('btnToggleManualMak');

    function fmtRp(n) {
        return 'Rp ' + Math.round(Number(n || 0)).toLocaleString('id-ID');
    }

    function renderSelectedChips(selected) {
        if (!chipsWrap || !chipsBox || !chipsCount) return;
        chipsBox.innerHTML = '';
        if (selected.length === 0) {
            chipsWrap.style.display = 'none';
            return;
        }
        chipsWrap.style.display = 'flex';
        chipsCount.textContent = selected.length + ' detail dipilih';
        selected.forEach(function (c) {
            const chip = document.createElement('span');
            chip.title = '[' + (c.dataset.kode || '-') + '] ' + (c.dataset.uraian || '');
            chip.style.cssText = 'display:inline-flex;align-items:center;gap:6px;max-width:340px;padding:4px 6px 4px 10px;border-radius:999px;background:var(--primary-soft);border:1px solid var(--border-strong);color:var(--text-primary);font-size:12.5px;line-height:1.3;';

            const codeEl = document.createElement('strong');
            codeEl.textContent = c.dataset.kode || '-';
            codeEl.style.cssText = 'color:var(--primary);font-size:11.5px;font-variant-numeric:tabular-nums;flex-shrink:0;';

            const txt = document.createElement('span');
            txt.style.cssText = 'overflow:hidden;text-overflow:ellipsis;white-space:nowrap;';
            const uraian = c.dataset.uraian || '';
            txt.textContent = uraian;

            const btn = document.createElement('button');
            btn.type = 'button';
            btn.textContent = '×';
            btn.setAttribute('aria-label', 'Hapus pilihan ' + uraian);
            btn.style.cssText = 'display:inline-flex;align-items:center;justify-content:center;width:18px;height:18px;border-radius:50%;border:none;background:rgba(37,99,235,.12);color:var(--text-primary);cursor:pointer;font-size:13px;line-height:1;padding:0;flex-shrink:0;transition:background-color 120ms,color 120ms;';
            btn.addEventListener('mouseenter', function () {
                btn.style.background = 'var(--err)';
                btn.style.color = '#fff';
            });
            btn.addEventListener('mouseleave', function () {
                btn.style.background = 'rgba(37,99,235,.12)';
                btn.style.color = 'var(--text-primary)';
            });
            btn.addEventListener('click', function () {
                c.checked = false;
                syncDetil();
            });

            chip.appendChild(codeEl);
            chip.appendChild(txt);
            chip.appendChild(btn);
            chipsBox.appendChild(chip);
        });
    }

    if (btnClearAll) {
        btnClearAll.addEventListener('click', function () {
            chks.forEach(function (c) { c.checked = false; });
            syncDetil();
        });
    }

    function syncDetil() {
        let sum = 0;
        let firstRo = '';
        let firstMak = '';
        const selected = [];

        chks.forEach(function (c) {
            const badge = c.parentElement ? c.parentElement.querySelector('.badge') : null;
            if (badge) badge.classList.toggle('selesai', c.checked);
            if (c.checked) {
                selected.push(c);
                sum += Number(c.dataset.jumlah || 0);
                if (!firstRo && c.dataset.ro) {
                    firstRo = c.dataset.ro;
                    firstMak = c.dataset.mak || '';
                }
            }
        });

        renderSelectedChips(selected);

        if (selected.length > 0) {
            totalEl.textContent = fmtRp(sum);
            if (summaryPagu) summaryPagu.textContent = fmtRp(sum);
            if (summaryMak) summaryMak.textContent = firstMak || '-';
            if (paguIn) {
                paguIn.value = Math.round(sum).toLocaleString('id-ID');
                paguIn.dataset.auto = '1';
            }
            if (firstRo && roSel) {
                roSel.value = firstRo;
                roSel.dataset.auto = '1';
            }
        } else {
            if (roSel && roSel.dataset.auto === '1') {
                roSel.value = '';
                roSel.dataset.auto = '0';
            }
            if (paguIn && paguIn.dataset.auto === '1') {
                paguIn.value = '';
                paguIn.dataset.auto = '0';
            }

            const manualOpt = roSel && roSel.selectedIndex > 0 ? roSel.options[roSel.selectedIndex] : null;
            const manualPagu = paguIn ? Number(String(paguIn.value || '').replace(/\D/g, '')) : 0;
            if (manualOpt && manualOpt.value) {
                if (summaryMak) summaryMak.textContent = manualOpt.textContent.replace(/\s*\(Sisa:.*\)$/, '');
                totalEl.textContent = fmtRp(manualPagu);
                if (summaryPagu) summaryPagu.textContent = fmtRp(manualPagu);
            } else {
                if (summaryMak) summaryMak.textContent = 'Pilih detail akun belanja di atas';
                totalEl.textContent = 'Rp 0';
                if (summaryPagu) summaryPagu.textContent = 'Rp 0';
            }
        }
    }

    chks.forEach(function (c) { c.addEventListener('change', syncDetil); });
    if (roSel) {
        roSel.addEventListener('change', function () {
            roSel.dataset.auto = '0';
            syncDetil();
        });
    }
    if (paguIn) {
        paguIn.addEventListener('input', function () {
            paguIn.dataset.auto = '0';
            syncDetil();
        });
    }

    if (btnManual && manualPanel) {
        btnManual.addEventListener('click', function () {
            const open = manualPanel.style.display !== 'none';
            manualPanel.style.display = open ? 'none' : 'grid';
            btnManual.setAttribute('aria-expanded', open ? 'false' : 'true');
            btnManual.textContent = open
                ? 'Tidak ada detail? Pilih Akun / MAK langsung'
                : 'Sembunyikan pilih manual';
        });
    }

    syncDetil();

    const pfIds = ['pf-program', 'pf-kegiatan', 'pf-kro', 'pf-ro', 'pf-komponen'];
    const pfEls = pfIds.map(function (id) { return document.getElementById(id); });
    const pfInfo = document.getElementById('pf-info');
    const detilRows = Array.from(document.querySelectorAll('.detil-row'));
    const detilEmptyRow = document.getElementById('detilEmptyRow');
    const btnResetPf = document.getElementById('btnResetFilterPaket');

    function getDeepestAncestor() {
        for (let i = pfEls.length - 1; i >= 0; i--) {
            if (pfEls[i] && pfEls[i].value) return pfEls[i].value;
        }
        return '';
    }

    function applyFilter() {
        const deepest = getDeepestAncestor();
        let shown = 0;

        detilRows.forEach(function (row) {
            const ancs = (row.dataset.ancestors || '').split(',');
            const match = !deepest || ancs.indexOf(deepest) !== -1;
            row.style.display = match ? '' : 'none';
            if (match) shown++;
        });

        if (detilEmptyRow) {
            detilEmptyRow.style.display = shown === 0 ? '' : 'none';
        }

        if (roSel) {
            Array.from(roSel.options).forEach(function (opt, idx) {
                if (idx === 0) return;
                const ancs = (opt.dataset.ancestors || '').split(',');
                const match = !deepest || ancs.indexOf(deepest) !== -1;
                opt.hidden = !match;
            });
        }

        if (pfInfo) {
            const total = detilRows.length;
            pfInfo.textContent = deepest
                ? (shown + ' dari ' + total + ' detail akun belanja ditampilkan.')
                : (total + ' detail akun belanja tersedia.');
        }
    }

    function cascadeStep(idx) {
        const parentVal = pfEls[idx] ? pfEls[idx].value : '';
        const next = pfEls[idx + 1];
        if (!next) { applyFilter(); return; }
        Array.from(next.options).forEach(function (opt, i) {
            if (i === 0) return;
            const show = !parentVal || (opt.getAttribute('data-parent') || '') === parentVal;
            opt.hidden = !show;
            if (!show && opt.selected) next.value = '';
        });
        cascadeStep(idx + 1);
    }

    pfEls.forEach(function (el, idx) {
        if (!el) return;
        el.addEventListener('change', function () { cascadeStep(idx); });
    });

    if (btnResetPf) {
        btnResetPf.addEventListener('click', function () {
            pfEls.forEach(function (el) { if (el) el.value = ''; });
            cascadeStep(0);
        });
    }

    cascadeStep(0);

    const bulanNama = ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
    const awal = document.getElementById('bulan_awal');
    const akhir = document.getElementById('bulan_akhir');
    const target = document.getElementById('waktu_pelaksanaan');
    function fmt(ym) {
        if (!ym || !ym.includes('-')) return '';
        const p = ym.split('-');
        return (bulanNama[parseInt(p[1], 10) - 1] || '') + ' ' + p[0];
    }
    function syncWaktu() {
        if (awal.value && akhir.value) {
            target.value = awal.value === akhir.value ? fmt(awal.value) : (fmt(awal.value) + ' - ' + fmt(akhir.value));
        }
    }
    awal.addEventListener('change', syncWaktu);
    akhir.addEventListener('change', syncWaktu);
    syncWaktu();
})();
</script>
@endsection
