@extends('layouts.app')

@section('title', 'Revisi Baru')

@section('content')
@php
    $rupiah = fn ($n) => 'Rp '.number_format((float) $n, 0, ',', '.');
    $baris = old('item', [['ro_kro_id' => '', 'nominal_sesudah' => '']]);
@endphp
<div class="page-head">
    <div>
        <h2 class="h2">Revisi Anggaran Baru</h2>
        <p class="muted">Catat nomor revisi, tanggal pengesahan SAKTI, lalu pilih Akun / MAK yang berubah beserta nominal sesudahnya.</p>
    </div>
</div>

<form class="card form-wide" id="formRevisi" method="POST" action="{{ route('revisi.store') }}">
    @csrf
    <div class="form-grid-2">
        <div class="field">
            <label class="lbl" for="nomor_revisi">Revisi ke-</label>
            <input class="in @error('nomor_revisi') is-invalid @enderror" id="nomor_revisi" type="number" name="nomor_revisi" min="1" value="{{ old('nomor_revisi', $nomorBerikut) }}" required>
            @error('nomor_revisi') <div class="field-error">{{ $message }}</div> @enderror
        </div>
        <div class="field">
            <label class="lbl" for="tanggal_pengesahan">Tanggal pengesahan (SAKTI)</label>
            <input class="in @error('tanggal_pengesahan') is-invalid @enderror" id="tanggal_pengesahan" type="date" name="tanggal_pengesahan" value="{{ old('tanggal_pengesahan', now()->toDateString()) }}" required>
            @error('tanggal_pengesahan') <div class="field-error">{{ $message }}</div> @enderror
        </div>
    </div>
    <div class="field">
        <label class="lbl" for="catatan">Catatan (opsional)</label>
        <input class="in @error('catatan') is-invalid @enderror" id="catatan" name="catatan" maxlength="500" value="{{ old('catatan') }}">
        @error('catatan') <div class="field-error">{{ $message }}</div> @enderror
    </div>

    <div class="field" style="margin-bottom:12px;">
        <label class="lbl" for="cari">Cari Akun / MAK (kata kunci)</label>
        <input class="in" id="cari" type="text" placeholder="Kode MAK atau uraian" autocomplete="off" aria-describedby="cari-info" aria-controls="baris">
        <div class="hint" id="cari-info" aria-live="polite"></div>
    </div>

    @if ($errors->has('item'))
        <div class="field-error" role="alert" style="margin-bottom:10px;">{{ $errors->first('item') }}</div>
    @endif

    <div class="revisi-item-head" aria-hidden="true">
        <span>Akun / MAK</span>
        <span>Pagu Sebelum</span>
        <span>Pagu Sesudah (Rp)</span>
        <span></span>
    </div>

    <div id="baris">
        @foreach ($baris as $i => $b)
            @php
                $errRo = $errors->has("item.$i.ro_kro_id");
                $errNom = $errors->has("item.$i.nominal_sesudah");
            @endphp
            <div class="revisi-item-grid item">
                <div class="revisi-field-wrap revisi-ro-wrap">
                    <label class="lbl-sm mob-only-lbl">Akun / MAK</label>
                    <select class="in ro @if ($errRo) is-invalid @endif" @if ($errRo) data-server-invalid="1" @endif name="item[{{ $i }}][ro_kro_id]" required aria-label="Akun / MAK">
                        <option value="">Pilih Akun / MAK…</option>
                        @foreach ($roList as $ro)
                            <option value="{{ $ro->id }}" data-pagu="{{ (float) $ro->pagu }}" data-minimal="{{ (float) ($ro->pagu_minimal ?? 0) }}" @selected((string) ($b['ro_kro_id'] ?? '') === (string) $ro->id)>{{ $ro->kodeLengkap() }} · {{ $ro->nama }}</option>
                        @endforeach
                    </select>
                    <div class="revisi-ro-preview"></div>
                    @if ($errRo) <div class="field-error">{{ $errors->first("item.$i.ro_kro_id") }}</div> @endif
                    <div class="field-error revisi-row-error" style="display:none;"></div>
                </div>
                <div class="revisi-field-wrap">
                    <label class="lbl-sm mob-only-lbl">Pagu Sebelum</label>
                    <input class="in sebelum" type="text" readonly placeholder="Pagu sebelum" tabindex="-1" aria-label="Pagu sebelum">
                </div>
                <div class="revisi-field-wrap">
                    <label class="lbl-sm mob-only-lbl">Pagu Sesudah (Rp)</label>
                    <input class="in rupiah-input sesudah @if ($errNom) is-invalid @endif" @if ($errNom) data-server-invalid="1" @endif type="text" inputmode="numeric" name="item[{{ $i }}][nominal_sesudah]" value="{{ isset($b['nominal_sesudah']) && $b['nominal_sesudah'] !== '' ? number_format((float) $b['nominal_sesudah'], 0, ',', '.') : '' }}" placeholder="Sesudah (Rp)" required aria-label="Pagu sesudah">
                    @if ($errNom) <div class="field-error">{{ $errors->first("item.$i.nominal_sesudah") }}</div> @endif
                    <div class="hint revisi-min-info" style="display:none;"></div>
                    <div class="hint revisi-diff" style="display:none;"></div>
                </div>
                <button type="button" class="btn btn-danger btn-sm hapus" @if (is_array($baris) && count($baris) <= 1) style="display:none" @endif>Hapus</button>
            </div>
        @endforeach
    </div>

    <button type="button" class="btn btn-outline btn-sm" id="tambah">+ Tambah Akun / MAK</button>

    <div id="ringkasan-revisi" class="revisi-summary">
        <div>Total Sebelum: <b id="sum-sebelum">Rp 0</b></div>
        <div>Total Sesudah: <b id="sum-sesudah">Rp 0</b></div>
        <div>Selisih Bersih: <b id="sum-selisih">Rp 0</b> <span id="sum-badge" class="badge revisi-sum-badge">-</span></div>
        <div>Akun / MAK berubah: <b id="sum-jumlah">0</b></div>
    </div>
    <div class="field-error" id="revisi-form-error" role="alert" style="display:none;"></div>

    <div class="decide">
        <button class="btn btn-navy" id="revisi-submit" type="submit">Simpan Revisi</button>
        <a class="btn btn-outline" href="{{ route('revisi.index') }}">Batal</a>
    </div>
</form>

<script>
(function () {
    var form = document.getElementById('formRevisi');
    var wadah = document.getElementById('baris');
    var cari = document.getElementById('cari');
    var cariInfo = document.getElementById('cari-info');
    var sumSebelum = document.getElementById('sum-sebelum');
    var sumSesudah = document.getElementById('sum-sesudah');
    var sumSelisih = document.getElementById('sum-selisih');
    var sumBadge = document.getElementById('sum-badge');
    var sumJumlah = document.getElementById('sum-jumlah');
    var formError = document.getElementById('revisi-form-error');
    var submitBtn = document.getElementById('revisi-submit');
    var rupiah = function (n) { return 'Rp ' + Math.round(Number(n)).toLocaleString('id-ID'); };
    var parseAngka = function (str) {
        var bersih = String(str || '').replace(/[^\d]/g, '');
        return bersih === '' ? 0 : Number(bersih);
    };
    var masterOpts = Array.prototype.map.call(wadah.querySelector('.ro').options, function (o) {
        return { value: o.value, text: o.text, pagu: o.dataset.pagu, minimal: o.dataset.minimal };
    });
    var state = {
        hasSelected: false,
        hasIncomplete: false,
        hasChanged: false,
        hasDuplicate: false,
        invalidMin: null,
    };

    function tandaiInvalid(el, invalid) {
        var serverInvalid = el.dataset.serverInvalid === '1';
        el.classList.toggle('is-invalid', Boolean(invalid) || serverInvalid);
        if (invalid || serverInvalid) el.setAttribute('aria-invalid', 'true');
        else el.removeAttribute('aria-invalid');
    }

    function hitungRingkasan() {
        var rows = Array.from(wadah.querySelectorAll('.item'));
        var nilaiTerpilih = rows.map(function (row) {
            return row.querySelector('.ro').value;
        }).filter(function (v) { return v !== ''; });
        var hitung = {};
        nilaiTerpilih.forEach(function (v) { hitung[v] = (hitung[v] || 0) + 1; });
        var adaDuplikat = Object.keys(hitung).some(function (v) { return hitung[v] > 1; });

        var totSeb = 0, totSes = 0;
        var adaDipilih = false, adaBelumLengkap = false, adaPerubahan = false, jumlahBerubah = 0;
        var invalidMin = null;

        rows.forEach(function (baris) {
            var sel = baris.querySelector('.ro');
            var opt = sel.options[sel.selectedIndex];
            var sesudah = baris.querySelector('.sesudah');
            var sebelum = baris.querySelector('.sebelum');
            var diffEl = baris.querySelector('.revisi-diff');
            var minEl = baris.querySelector('.revisi-min-info');
            var rowError = baris.querySelector('.revisi-row-error');
            var preview = baris.querySelector('.revisi-ro-preview');
            var val = sel.value;
            var before = opt && opt.dataset.pagu !== undefined ? Number(opt.dataset.pagu) : 0;
            var minimal = opt && opt.dataset.minimal !== undefined ? Number(opt.dataset.minimal) : 0;
            var raw = sesudah.value;
            var isDuplicate = val !== '' && hitung[val] > 1;

            if (isDuplicate) {
                rowError.textContent = 'Akun / MAK ini sudah dipilih di baris lain.';
                rowError.style.display = 'block';
            } else {
                rowError.textContent = '';
                rowError.style.display = 'none';
            }
            tandaiInvalid(sel, isDuplicate);

            var selected = val !== '' && opt !== undefined;
            if (!selected) {
                sebelum.value = '';
                if (preview) preview.textContent = '';
                sesudah.setCustomValidity('');
                minEl.style.display = 'none';
                diffEl.style.display = 'none';
                tandaiInvalid(sesudah, false);
                return;
            }

            adaDipilih = true;
            sebelum.value = rupiah(before);
            if (preview) preview.textContent = opt.textContent;

            if (raw.trim() === '') {
                adaBelumLengkap = true;
                sesudah.setCustomValidity('');
                minEl.style.display = 'none';
                diffEl.style.display = 'none';
                tandaiInvalid(sesudah, false);
                return;
            }

            var after = parseAngka(raw);
            var diff = after - before;
            totSeb += before;
            totSes += after;
            if (diff !== 0) {
                adaPerubahan = true;
                jumlahBerubah++;
            }

            if (minimal > 0) {
                minEl.style.display = 'block';
                minEl.textContent = 'Minimal ' + rupiah(minimal) + ' (terikat pagu paket / realisasi).';
                minEl.classList.toggle('is-danger', after < minimal);
                if (after < minimal) {
                    sesudah.setCustomValidity('Nominal sesudah tidak boleh lebih kecil dari ' + rupiah(minimal) + '.');
                    if (!invalidMin) invalidMin = sesudah;
                } else {
                    sesudah.setCustomValidity('');
                }
            } else {
                minEl.style.display = 'none';
                minEl.classList.remove('is-danger');
                sesudah.setCustomValidity('');
            }

            if (shouldMarkClientInvalid(before, after, minimal)) {
                tandaiInvalid(sesudah, true);
            } else {
                tandaiInvalid(sesudah, false);
            }

            diffEl.style.display = 'block';
            diffEl.textContent = diff === 0
                ? 'Sama dengan pagu sebelum (tidak berubah).'
                : (diff > 0 ? 'Naik ' : 'Turun ') + rupiah(Math.abs(diff));
            diffEl.classList.toggle('is-plus', diff > 0);
            diffEl.classList.toggle('is-minus', diff < 0);
        });

        var diffTotal = totSes - totSeb;
        sumSebelum.textContent = rupiah(totSeb);
        sumSesudah.textContent = rupiah(totSes);
        sumSelisih.textContent = (diffTotal > 0 ? '+' : (diffTotal < 0 ? '-' : '')) + rupiah(Math.abs(diffTotal));
        sumSelisih.style.color = diffTotal > 0 ? 'var(--ok)' : (diffTotal < 0 ? 'var(--err)' : '#334155');
        sumJumlah.textContent = String(jumlahBerubah);

        var badgeClass = 'badge revisi-sum-badge';
        var badgeText = '-';
        if (adaDuplikat) {
            badgeText = 'Ada Akun / MAK ganda';
            badgeClass += ' tolak';
        } else if (invalidMin) {
            badgeText = 'Nominal di bawah batas minimal';
            badgeClass += ' tolak';
        } else if (!adaDipilih) {
            badgeText = '-';
        } else if (adaBelumLengkap) {
            badgeText = 'Lengkapi nominal sesudah';
            badgeClass += ' dikembalikan';
        } else if (!adaPerubahan) {
            badgeText = 'Belum ada perubahan';
            badgeClass += ' dikembalikan';
        } else if (diffTotal === 0) {
            badgeText = 'Pergeseran / POK (Netral)';
            badgeClass += ' proses';
        } else if (diffTotal > 0) {
            badgeText = 'Penambahan Pagu DIPA';
            badgeClass += ' selesai';
        } else {
            badgeText = 'Pengurangan Pagu DIPA';
            badgeClass += ' tolak';
        }
        sumBadge.className = badgeClass;
        sumBadge.textContent = badgeText;

        state.hasSelected = adaDipilih;
        state.hasIncomplete = adaBelumLengkap;
        state.hasChanged = adaPerubahan;
        state.hasDuplicate = adaDuplikat;
        state.invalidMin = invalidMin;
    }

    function shouldMarkClientInvalid(before, after, minimal) {
        return minimal > 0 && after < minimal;
    }

    function segarkan(baris) {
        var sel = baris.querySelector('.ro');
        var opt = sel.options[sel.selectedIndex];
        baris.querySelector('.sebelum').value = opt && opt.value !== '' && opt.dataset.pagu !== undefined ? rupiah(opt.dataset.pagu) : '';
        hitungRingkasan();
    }

    function saring() {
        var k = cari.value.trim().toLowerCase();
        var selects = Array.from(wadah.querySelectorAll('.ro'));
        var terpilih = {};
        selects.forEach(function (sel) {
            if (sel.value !== '') terpilih[sel.value] = true;
        });

        selects.forEach(function (sel) {
            var currentVal = sel.value;
            sel.innerHTML = '';
            masterOpts.forEach(function (item) {
                var match = k === '' || item.text.toLowerCase().indexOf(k) !== -1;
                var isCurrent = item.value !== '' && item.value === currentVal;
                if (item.value !== '' && !match && !isCurrent) return;

                var opt = document.createElement('option');
                opt.value = item.value;
                opt.textContent = item.text;
                if (item.pagu !== undefined) opt.dataset.pagu = item.pagu;
                if (item.minimal !== undefined) opt.dataset.minimal = item.minimal;
                if (item.value !== '' && item.value !== currentVal && terpilih[item.value]) opt.disabled = true;
                if (item.value === currentVal) opt.selected = true;
                sel.appendChild(opt);
            });
        });

        var total = masterOpts.filter(function (item) { return item.value !== ''; }).length;
        var cocok = masterOpts.filter(function (item) {
            return item.value !== '' && (k === '' || item.text.toLowerCase().indexOf(k) !== -1);
        }).length;
        if (k === '') {
            cariInfo.textContent = total + ' Akun / MAK aktif tersedia.';
        } else if (cocok === 0) {
            cariInfo.textContent = 'Tidak ada Akun / MAK yang cocok dengan "' + cari.value.trim() + '". Coba kata kunci lain.';
        } else {
            cariInfo.textContent = cocok + ' Akun / MAK cocok dengan "' + cari.value.trim() + '".';
        }

        hitungRingkasan();
    }

    function perbaruiTombolHapus() {
        var rows = wadah.querySelectorAll('.item');
        rows.forEach(function (row) {
            var btn = row.querySelector('.hapus');
            if (!btn) return;
            var only = rows.length <= 1;
            btn.hidden = only;
            btn.disabled = only;
            btn.style.display = only ? 'none' : '';
            btn.title = only ? 'Minimal satu Akun / MAK harus diisi.' : 'Hapus baris ini';
        });
    }

    function pasang(baris) {
        baris.querySelector('.ro').addEventListener('change', function () {
            segarkan(baris);
            saring();
        });
        baris.querySelector('.sesudah').addEventListener('input', hitungRingkasan);
        baris.querySelector('.hapus').addEventListener('click', function () {
            if (wadah.children.length <= 1) return;
            baris.remove();
            perbaruiTombolHapus();
            saring();
        });
        segarkan(baris);
    }

    wadah.querySelectorAll('.item').forEach(pasang);
    perbaruiTombolHapus();
    saring();
    cari.addEventListener('input', saring);

    document.getElementById('tambah').addEventListener('click', function () {
        var terakhir = wadah.lastElementChild;
        if (!terakhir) return;
        var salin = terakhir.cloneNode(true);
        var n = Date.now();
        while (document.querySelector('[name="item[' + n + '][ro_kro_id]"]')) n++;

        var selBaru = salin.querySelector('.ro');
        selBaru.name = 'item[' + n + '][ro_kro_id]';
        selBaru.value = '';
        var angka = salin.querySelector('.sesudah');
        angka.name = 'item[' + n + '][nominal_sesudah]';
        angka.value = '';
        angka.setCustomValidity('');

        salin.querySelectorAll('.field-error:not(.revisi-row-error)').forEach(function (el) { el.remove(); });
        salin.querySelectorAll('.is-invalid').forEach(function (el) {
            el.classList.remove('is-invalid');
            el.removeAttribute('aria-invalid');
            delete el.dataset.serverInvalid;
        });
        var rowError = salin.querySelector('.revisi-row-error');
        if (rowError) { rowError.textContent = ''; rowError.style.display = 'none'; }
        salin.querySelector('.sebelum').value = '';
        var preview = salin.querySelector('.revisi-ro-preview');
        if (preview) preview.textContent = '';
        salin.querySelector('.revisi-diff').style.display = 'none';
        salin.querySelector('.revisi-min-info').style.display = 'none';

        wadah.appendChild(salin);
        pasang(salin);
        saring();
        perbaruiTombolHapus();
        if (salin.scrollIntoView) salin.scrollIntoView({ behavior: 'smooth', block: 'center' });
        selBaru.focus();
    });

    form.addEventListener('submit', function (e) {
        hitungRingkasan();
        formError.style.display = 'none';
        formError.textContent = '';

        if (state.hasDuplicate) {
            e.preventDefault();
            formError.textContent = 'Ada Akun / MAK yang dipilih lebih dari satu baris. Hapus atau ganti salah satunya.';
            formError.style.display = 'block';
            formError.scrollIntoView({ behavior: 'smooth', block: 'center' });
            return;
        }
        if (state.invalidMin) {
            e.preventDefault();
            state.invalidMin.scrollIntoView({ behavior: 'smooth', block: 'center' });
            state.invalidMin.focus({ preventScroll: true });
            return;
        }
        if (state.hasSelected && !state.hasIncomplete && !state.hasChanged) {
            e.preventDefault();
            formError.textContent = 'Belum ada nominal yang berubah. Ubah minimal satu nominal sesudah.';
            formError.style.display = 'block';
            formError.scrollIntoView({ behavior: 'smooth', block: 'center' });
            return;
        }

        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.textContent = 'Menyimpan...';
        }
    });

    var firstInvalid = form.querySelector('.is-invalid');
    if (firstInvalid) {
        requestAnimationFrame(function () {
            firstInvalid.scrollIntoView({ behavior: 'smooth', block: 'center' });
            firstInvalid.focus({ preventScroll: true });
        });
    }
})();
</script>
@endsection
