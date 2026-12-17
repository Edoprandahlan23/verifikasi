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

<form class="card" method="POST" action="{{ route('revisi.store') }}" style="max-width:1040px">
    @csrf
    <div class="form-grid-2" style="margin-bottom:4px;">
        <div class="field">
            <label class="lbl" for="nomor_revisi">Revisi ke-</label>
            <input class="in" id="nomor_revisi" type="number" name="nomor_revisi" min="1" value="{{ old('nomor_revisi', $nomorBerikut) }}" required>
        </div>
        <div class="field">
            <label class="lbl" for="tanggal_pengesahan">Tanggal pengesahan (SAKTI)</label>
            <input class="in" id="tanggal_pengesahan" type="date" name="tanggal_pengesahan" value="{{ old('tanggal_pengesahan') }}" required>
        </div>
    </div>
    <div class="field">
        <label class="lbl" for="catatan">Catatan (opsional)</label>
        <input class="in" id="catatan" name="catatan" maxlength="500" value="{{ old('catatan') }}">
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
                <input class="in sebelum" type="text" readonly placeholder="Sebelum" tabindex="-1">
                <input class="in rupiah-input sesudah" type="text" inputmode="numeric" name="item[{{ $i }}][nominal_sesudah]" value="{{ isset($b['nominal_sesudah']) && $b['nominal_sesudah'] !== '' ? number_format((float) $b['nominal_sesudah'], 0, ',', '.') : '' }}" placeholder="Sesudah (Rp)" required>
                <button type="button" class="btn btn-danger btn-sm hapus">Hapus</button>
            </div>
        @endforeach
    </div>

    <button type="button" class="btn btn-outline btn-sm" id="tambah">+ Tambah Akun / MAK</button>

    <div id="ringkasan-revisi" style="margin-top:16px; padding:12px 16px; background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; display:flex; flex-wrap:wrap; gap:18px; align-items:center; justify-content:space-between; font-size:.92rem;">
        <div>Total Sebelum: <b id="sum-sebelum">Rp 0</b></div>
        <div>Total Sesudah: <b id="sum-sesudah">Rp 0</b></div>
        <div>Selisih Bersih: <b id="sum-selisih">Rp 0</b> <span id="sum-badge" class="badge" style="margin-left:6px;">-</span></div>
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
    function saring() {
        var k = cari.value.toLowerCase();
        wadah.querySelectorAll('.ro').forEach(function (sel) {
            Array.prototype.forEach.call(sel.options, function (o) {
                o.hidden = k !== '' && o.value !== '' && !o.selected && o.text.toLowerCase().indexOf(k) === -1;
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
