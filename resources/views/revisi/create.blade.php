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
        <p class="muted">Catat nomor revisi, tanggal pengesahan, lalu RO/KRO yang berubah beserta nominal sesudahnya.</p>
    </div>
</div>

<form class="card" method="POST" action="{{ route('revisi.store') }}" style="max-width:980px">
    @csrf
    <div class="filters" style="grid-template-columns: 1fr 1fr; padding:0 0 12px">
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
        <label class="lbl" for="cari">Cari RO/KRO (kata kunci)</label>
        <input class="in" id="cari" type="text" placeholder="Ketik kode atau nama untuk menyaring pilihan di bawah">
    </div>

    <div id="baris">
        @foreach ($baris as $i => $b)
            <div class="filters item" style="grid-template-columns: 3fr 1.3fr 1.3fr auto; padding:0 0 12px">
                <select class="in ro" name="item[{{ $i }}][ro_kro_id]" required>
                    <option value="">Pilih RO/KRO…</option>
                    @foreach ($roList as $ro)
                        <option value="{{ $ro->id }}" data-pagu="{{ (float) $ro->pagu }}" @selected((string) ($b['ro_kro_id'] ?? '') === (string) $ro->id)>{{ $ro->kode }} · {{ $ro->nama }}</option>
                    @endforeach
                </select>
                <input class="in sebelum" type="text" readonly placeholder="Sebelum" tabindex="-1">
                <input class="in rupiah-input" type="text" inputmode="numeric" name="item[{{ $i }}][nominal_sesudah]" value="{{ isset($b['nominal_sesudah']) && $b['nominal_sesudah'] !== '' ? number_format((float) $b['nominal_sesudah'], 0, ',', '.') : '' }}" placeholder="Sesudah (Rp)" required>
                <button type="button" class="btn btn-danger btn-sm hapus">Hapus</button>
            </div>
        @endforeach
    </div>

    <button type="button" class="btn btn-outline btn-sm" id="tambah">+ Tambah RO/KRO</button>

    <div class="decide">
        <button class="btn btn-navy" type="submit">Simpan Revisi</button>
        <a class="btn btn-outline" href="{{ route('revisi.index') }}">Batal</a>
    </div>
</form>

<script>
(function () {
    var wadah = document.getElementById('baris');
    var cari = document.getElementById('cari');
    var rupiah = function (n) { return 'Rp ' + Number(n).toLocaleString('id-ID'); };

    function segarkan(baris) {
        var sel = baris.querySelector('.ro');
        var opt = sel.options[sel.selectedIndex];
        baris.querySelector('.sebelum').value = opt && opt.dataset.pagu !== undefined ? rupiah(opt.dataset.pagu) : '';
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
        baris.querySelector('.hapus').addEventListener('click', function () {
            if (wadah.children.length > 1) { baris.remove(); }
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
        var angka = salin.querySelector('input[type=number]');
        angka.name = 'item[' + n + '][nominal_sesudah]';
        angka.value = '';
        wadah.appendChild(salin);
        pasang(salin);
        saring();
    });
})();
</script>
@endsection
