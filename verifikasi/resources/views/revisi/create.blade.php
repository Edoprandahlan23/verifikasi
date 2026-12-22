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

<form class="card form-wide" method="POST" action="{{ route('revisi.store') }}">
    @csrf
    <div class="form-grid-2">
        <div class="field">
            <label class="lbl" for="nomor_revisi">Revisi ke-</label>
            <input class="in @error('nomor_revisi') is-invalid @enderror" id="nomor_revisi" type="number" name="nomor_revisi" min="1" value="{{ old('nomor_revisi', $nomorBerikut) }}" required>
            @error('nomor_revisi') <div class="field-error">{{ $message }}</div> @enderror
        </div>
        <div class="field">
            <label class="lbl" for="tanggal_pengesahan">Tanggal pengesahan (SAKTI)</label>
            <input class="in @error('tanggal_pengesahan') is-invalid @enderror" id="tanggal_pengesahan" type="date" name="tanggal_pengesahan" value="{{ old('tanggal_pengesahan') }}" required>
            @error('tanggal_pengesahan') <div class="field-error">{{ $message }}</div> @enderror
        </div>
    </div>
    <div class="field">
        <label class="lbl" for="catatan">Catatan (opsional)</label>
        <input class="in @error('catatan') is-invalid @enderror" id="catatan" name="catatan" maxlength="500" value="{{ old('catatan') }}">
        @error('catatan') <div class="field-error">{{ $message }}</div> @enderror
    </div>

    <div class="field">
        <label class="lbl" for="cari">Cari Akun / MAK (kata kunci)</label>
        <input class="in" id="cari" type="text" placeholder="Ketik kode MAK lengkap atau uraian untuk menyaring pilihan di bawah">
    </div>

    <div id="baris">
        @foreach ($baris as $i => $b)
            <div class="revisi-item-grid item">
                <select class="in ro" name="item[{{ $i }}][ro_kro_id]" required>
                    <option value="">Pilih Akun / MAK…</option>
                    @foreach ($roList as $ro)
                        <option value="{{ $ro->id }}" data-pagu="{{ (float) $ro->pagu }}" @selected((string) ($b['ro_kro_id'] ?? '') === (string) $ro->id)>{{ $ro->kodeLengkap() }} · {{ $ro->nama }}</option>
                    @endforeach
                </select>
                <div class="revisi-field-wrap">
                    <label class="lbl-sm mob-only-lbl">Pagu Sebelum</label>
                    <input class="in sebelum" type="text" readonly placeholder="Sebelum" tabindex="-1">
                </div>
                <div class="revisi-field-wrap">
                    <label class="lbl-sm mob-only-lbl">Pagu Sesudah (Rp)</label>
                    <input class="in rupiah-input sesudah" type="text" inputmode="numeric" name="item[{{ $i }}][nominal_sesudah]" value="{{ isset($b['nominal_sesudah']) && $b['nominal_sesudah'] !== '' ? number_format((float) $b['nominal_sesudah'], 0, ',', '.') : '' }}" placeholder="Sesudah (Rp)" required>
                </div>
                <button type="button" class="btn btn-danger btn-sm hapus">Hapus</button>
            </div>
        @endforeach
    </div>

    <button type="button" class="btn btn-outline btn-sm" id="tambah">+ Tambah Akun / MAK</button>
    @if ($errors->has('item') || $errors->has('item.*'))
        <div class="field-error">{{ $errors->first('item') ?: $errors->first('item.*') }}</div>
    @endif

    <div id="ringkasan-revisi" class="revisi-summary">
        <div>Total Sebelum: <b id="sum-sebelum">Rp 0</b></div>
        <div>Total Sesudah: <b id="sum-sesudah">Rp 0</b></div>
        <div>Selisih Bersih: <b id="sum-selisih">Rp 0</b> <span id="sum-badge" class="badge revisi-sum-badge">-</span></div>
    </div>

    <div class="decide">
        <button class="btn btn-navy" type="submit">Simpan Revisi</button>
        <a class="btn btn-outline" href="{{ route('revisi.index') }}">Batal</a>
    </div>
</form>

<script>
(function () {
    var wadah = document.getElementById('baris');
    var cari = document.getElementById('cari');
    var sumSebelum = document.getElementById('sum-sebelum');
    var sumSesudah = document.getElementById('sum-sesudah');
    var sumSelisih = document.getElementById('sum-selisih');
    var sumBadge = document.getElementById('sum-badge');
    var rupiah = function (n) { return 'Rp ' + Math.round(Number(n)).toLocaleString('id-ID'); };
    var parseAngka = function (str) {
        var bersih = String(str || '').replace(/[^\d]/g, '');
        return bersih === '' ? 0 : Number(bersih);
    };

    function hitungRingkasan() {
        var totSeb = 0, totSes = 0, adaIsi = false;
        wadah.querySelectorAll('.item').forEach(function (baris) {
            var sel = baris.querySelector('.ro');
            var opt = sel.options[sel.selectedIndex];
            if (opt && opt.value !== '' && opt.dataset.pagu !== undefined) {
                adaIsi = true;
                totSeb += Number(opt.dataset.pagu);
                totSes += parseAngka(baris.querySelector('.sesudah').value);
            }
        });
        var diff = totSes - totSeb;
        sumSebelum.textContent = rupiah(totSeb);
        sumSesudah.textContent = rupiah(totSes);
        sumSelisih.textContent = (diff > 0 ? '+' : (diff < 0 ? '-' : '')) + rupiah(Math.abs(diff));
        sumSelisih.style.color = diff > 0 ? 'var(--ok, #15803d)' : (diff < 0 ? 'var(--err, #b91c1c)' : '#334155');
        if (!adaIsi) {
            sumBadge.textContent = '-';
        } else if (diff === 0) {
            sumBadge.textContent = 'Pergeseran / POK (Netral)';
        } else if (diff > 0) {
            sumBadge.textContent = 'Penambahan Pagu DIPA';
        } else {
            sumBadge.textContent = 'Pengurangan Pagu DIPA';
        }
    }

    function segarkan(baris) {
        var sel = baris.querySelector('.ro');
        var opt = sel.options[sel.selectedIndex];
        baris.querySelector('.sebelum').value = opt && opt.dataset.pagu !== undefined ? rupiah(opt.dataset.pagu) : '';
        hitungRingkasan();
    }
    var masterOpts = Array.prototype.map.call(wadah.querySelector('.ro').options, function (o) {
        return { value: o.value, text: o.text, pagu: o.dataset.pagu };
    });

    function saring() {
        var k = cari.value.trim().toLowerCase();
        wadah.querySelectorAll('.ro').forEach(function (sel) {
            var currentVal = sel.value;
            sel.innerHTML = '';
            masterOpts.forEach(function (item) {
                var keep = item.value === '' || item.value === currentVal || k === '' || item.text.toLowerCase().indexOf(k) !== -1;
                if (!keep) return;
                var opt = document.createElement('option');
                opt.value = item.value;
                opt.textContent = item.text;
                if (item.pagu !== undefined) opt.dataset.pagu = item.pagu;
                if (item.value === currentVal) opt.selected = true;
                sel.appendChild(opt);
            });
        });
    }
    function pasang(baris) {
        baris.querySelector('.ro').addEventListener('change', function () { segarkan(baris); });
        baris.querySelector('.sesudah').addEventListener('input', hitungRingkasan);
        baris.querySelector('.hapus').addEventListener('click', function () {
            if (wadah.children.length > 1) { baris.remove(); hitungRingkasan(); }
        });
        segarkan(baris);
    }

    wadah.querySelectorAll('.item').forEach(pasang);
    cari.addEventListener('input', saring);

    document.getElementById('tambah').addEventListener('click', function () {
        var terakhir = wadah.lastElementChild;
        var salin = terakhir.cloneNode(true);
        var n = Date.now();
        salin.querySelector('.ro').name = 'item[' + n + '][ro_kro_id]';
        salin.querySelector('.ro').value = '';
        var angka = salin.querySelector('.sesudah');
        angka.name = 'item[' + n + '][nominal_sesudah]';
        angka.value = '';
        salin.querySelector('.sebelum').value = '';
        wadah.appendChild(salin);
        pasang(salin);
        saring();
    });
})();
</script>
@endsection
