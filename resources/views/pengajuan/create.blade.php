@extends('layouts.app')

@section('title', 'Pengajuan Baru')

@section('content')
<div class="page-head">
    <div>
        <h2 class="h2">Pengajuan Baru</h2>
        <p class="muted">Realisasi dicatat dari paket pengadaan. Daftar dokumen dibuat otomatis sesuai jenis yang dipilih.</p>
    </div>
</div>

@if ($paketList->isEmpty())
    <div class="note-box">Belum ada paket pengadaan yang bisa direalisasikan. <a href="{{ route('paket.create') }}"><b>Catat paket dulu</b></a>.</div>
@endif

<form class="card" method="POST" action="{{ route('pengajuan.store') }}" style="max-width:760px">
    @csrf

    <div class="field">
        <label class="lbl" for="paket_id">Paket pengadaan</label>
        <select class="in" id="paket_id" name="paket_id" required>
            <option value="">Pilih paket…</option>
            @foreach ($paketList as $pk)
                @php $sisa = max(0, $pk->totalPagu() - (float) $pk->terpakai); @endphp
                <option value="{{ $pk->id }}" data-nama="{{ $pk->nama }}" data-mak="{{ $pk->roKro->teksMak() }}" data-sisa="{{ $sisa }}" @selected((string) old('paket_id') === (string) $pk->id)>{{ $pk->nama }} · {{ $pk->roKro->kode }}</option>
            @endforeach
        </select>
        <div class="hint" id="infoSisa">Nominal tidak boleh melebihi sisa pagu paket.</div>
    </div>

    <div class="field">
        <label class="lbl" for="jenis_id">Jenis pertanggungjawaban</label>
        <select class="in" id="jenis_id" name="jenis_id" required>
            <option value="">Pilih jenis…</option>
            @foreach ($jenisList as $j)
                <option value="{{ $j->id }}" @selected((string) old('jenis_id') === (string) $j->id)>{{ $j->nama }}</option>
            @endforeach
        </select>
        @if (\App\Support\Peran::bolehKelolaMaster(auth()->user()->peran))
            <div class="hint">Jenis belum ada? <a href="{{ route('master.index') }}">Tambahkan di Jenis &amp; Dokumen</a>.</div>
        @endif
    </div>

    <div class="field">
        <label class="lbl" for="nomor">Nomor pengajuan</label>
        <input class="in" id="nomor" type="text" name="nomor" value="{{ old('nomor') }}" maxlength="100" required placeholder="Contoh: UP/003/2026">
        <div class="hint">Nomor diketik manual dan harus unik.</div>
    </div>

    <div class="field">
        <label class="lbl" for="uraian">Kegiatan / uraian</label>
        <textarea class="in" id="uraian" name="uraian" rows="4" maxlength="2000" required placeholder="Contoh: Pengadaan Belanja Souvenir pada Balai Harta Peninggalan Medan Tahun Anggaran 2026">{{ old('uraian') }}</textarea>
    </div>

    <div class="field">
        <label class="lbl" for="mak">MAK / Kode (otomatis dari RO/KRO paket)</label>
        <input class="in" id="mak" type="text" name="mak" value="{{ old('mak') }}" maxlength="100" placeholder="Contoh: 521211 – Belanja Bahan">
        <div class="hint">Terisi otomatis saat paket dipilih. Tercetak pada Lembar Verifikasi.</div>
    </div>

    <div class="field">
        <label class="lbl" for="nominal">Nominal realisasi (Rp, sesuai bukti pembayaran/kuitansi)</label>
        <input class="in" id="nominal" type="number" name="nominal" value="{{ old('nominal', 0) }}" min="0" step="1" required>
    </div>

    <div class="field">
        <label class="lbl" for="pelaksana">Pelaksana</label>
        <input class="in" id="pelaksana" type="text" name="pelaksana" value="{{ old('pelaksana') }}" maxlength="255" placeholder="Contoh: CV. GOLDEN PRODUCTION">
        <div class="hint">Opsional. Bila kosong, Lembar Verifikasi Excel menuliskan "TERLAMPIR".</div>
    </div>

    <div class="decide">
        <button class="btn btn-navy" type="submit">Buat Pengajuan</button>
        <a class="btn btn-outline" href="{{ route('pengajuan.index') }}">Batal</a>
    </div>
</form>
<script>
(function () {
    var paket = document.getElementById('paket_id');
    var uraian = document.getElementById('uraian');
    var mak = document.getElementById('mak');
    var info = document.getElementById('infoSisa');
    paket.addEventListener('change', function () {
        var o = paket.options[paket.selectedIndex];
        if (!o || !o.dataset.mak) { return; }
        mak.value = o.dataset.mak;
        if (uraian.value.trim() === '') { uraian.value = o.dataset.nama; }
        info.textContent = 'Sisa pagu paket: Rp ' + Number(o.dataset.sisa).toLocaleString('id-ID');
    });
})();
</script>
@endsection
