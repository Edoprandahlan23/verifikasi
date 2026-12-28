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

    <div class="field" style="border:1px solid var(--border);border-radius:10px;padding:12px;background:var(--bg-subtle);">
        <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap;margin-bottom:8px;">
            <label class="lbl" style="margin:0;">Anggaran (Detail Akun Belanja)</label>
            <span style="font-size:13px;">Total Pagu Dipilih: <b id="totalDetilPagu">{{ $rupiah($paket ? $paket->totalPagu() : 0) }}</b></span>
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
                            @php $checked = in_array((int) $dt->id, $selectedDetils, true); @endphp
                            <tr>
                                <td class="nomor">{{ $dt->roKro?->kode ?? '-' }}</td>
                                <td>{{ $dt->uraian }}</td>
                                <td class="r" style="font-variant-numeric:tabular-nums;">{{ $rupiah($dt->jumlah) }}</td>
                                <td class="r">
                                    <label style="cursor:pointer;display:inline-flex;align-items:center;gap:4px;">
                                        <input type="checkbox" class="chk-detil" name="detil_ids[]" value="{{ $dt->id }}" data-jumlah="{{ (float) $dt->jumlah }}" data-ro="{{ $dt->ro_kro_id }}" @checked($checked)>
                                        <span class="badge {{ $checked ? 'selesai' : '' }}">+</span>
                                    </label>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        <div class="form-grid-2">
            <div>
                <label class="lbl-sm" for="ro_kro_id">Akun / MAK Utama (otomatis dari detail, atau pilih langsung)</label>
                <select class="in @error('ro_kro_id') is-invalid @enderror" id="ro_kro_id" name="ro_kro_id">
                    <option value="">Otomatis dari Detail Anggaran…</option>
                    @foreach ($roList as $ro)
                        @php $sisaRo = $ro->sisaPaguPaket($paket?->id); @endphp
                        <option value="{{ $ro->id }}" data-sisa="{{ $sisaRo }}" @selected((string) $pilih === (string) $ro->id)>{{ $ro->kodeLengkap() }} · {{ $ro->nama }} (Sisa: {{ $rupiah($sisaRo) }})</option>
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
    const paguIn = document.getElementById('pagu_paket');
    const roSel = document.getElementById('ro_kro_id');
    function syncDetil() {
        let sum = 0;
        let firstRo = '';
        chks.forEach(function (c) {
            if (c.checked) {
                sum += Number(c.dataset.jumlah || 0);
                if (!firstRo && c.dataset.ro) firstRo = c.dataset.ro;
            }
        });
        if (sum > 0) {
            totalEl.textContent = 'Rp ' + Math.round(sum).toLocaleString('id-ID');
            paguIn.value = Math.round(sum).toLocaleString('id-ID');
            if (firstRo && roSel && !roSel.value) roSel.value = firstRo;
        }
    }
    chks.forEach(function (c) { c.addEventListener('change', syncDetil); });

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
