@extends('layouts.app')

@section('title', $paket ? 'Revisi Paket' : 'Tambah Paket')

@section('content')
@php
    $rupiah = fn ($n) => 'Rp '.number_format((float) $n, 0, ',', '.');
    $pilih = old('ro_kro_id', $paket->ro_kro_id ?? '');
    $v = fn ($k) => old($k, $paket->$k ?? '');
@endphp
<div class="page-head">
    <div>
        <h2 class="h2">{{ $paket ? 'Revisi Paket Pengadaan' : 'Tambah Paket Pengadaan' }}</h2>
        <p class="muted">Pilih RO/KRO, lalu isi data sesuai RUP yang diumumkan pada SPSE.</p>
    </div>
    <a class="btn btn-outline" href="{{ route('paket.index') }}">&larr; Kembali</a>
</div>

<form class="card" method="POST" action="{{ $paket ? route('paket.update', $paket) : route('paket.store') }}">
    @csrf
    @if ($paket) @method('PUT') @endif

    <div class="field">
        <label class="lbl" for="ro_kro_id">Akun / MAK Belanja Pengadaan (52xxxx / 53xxxx)</label>
        <select class="in @error('ro_kro_id') is-invalid @enderror" id="ro_kro_id" name="ro_kro_id" required>
            <option value="">Pilih Akun / MAK…</option>
            @foreach ($roList as $ro)
                @php $sisaRo = $ro->sisaPaguPaket($paket?->id); @endphp
                <option value="{{ $ro->id }}" data-pagu="{{ (float) $ro->pagu }}" data-sisa="{{ $sisaRo }}" @selected((string) $pilih === (string) $ro->id)>{{ $ro->kodeLengkap() }} · {{ $ro->nama }} (Sisa: {{ $rupiah($sisaRo) }}){{ $ro->aktif() ? '' : ' ('.$ro->statusLabel().')' }}</option>
            @endforeach
        </select>
        @error('ro_kro_id') <div class="field-error">{{ $message }}</div> @enderror
        <div class="hint">Menampilkan Akun Belanja Barang (52xxxx) &amp; Modal (53xxxx) aktif yang masih memiliki sisa pagu. Satu Akun dapat dipecah menjadi beberapa paket pengadaan. Belum ada? <a href="{{ route('rkakl.index') }}">Tambah di Manajemen RKAKL</a>.</div>
    </div>

    <div class="form-grid-2">
        <div class="field">
            <label class="lbl" for="pagu">Sisa Pagu Akun / MAK Tersedia</label>
            <input class="in" id="pagu" type="text" readonly tabindex="-1" value="{{ $paket && $paket->roKro ? $rupiah($paket->roKro->sisaPaguPaket($paket->id)) : '' }}">
        </div>
        <div class="field">
            <label class="lbl" for="pagu_paket">Pagu Paket Ini (Rp)</label>
            @php $pp = old('pagu_paket', $paket ? (float) $paket->totalPagu() : ''); @endphp
            <input class="in rupiah-input @error('pagu_paket') is-invalid @enderror" id="pagu_paket" type="text" inputmode="numeric" name="pagu_paket" value="{{ $pp !== '' ? number_format((float) $pp, 0, ',', '.') : '' }}" placeholder="Otomatis mengikuti sisa pagu Akun">
            @error('pagu_paket') <div class="field-error">{{ $message }}</div> @enderror
        </div>
    </div>

    <div class="form-grid-2">
        <div class="field">
            <label class="lbl" for="kode_rup">Kode RUP</label>
            <input class="in @error('kode_rup') is-invalid @enderror" id="kode_rup" name="kode_rup" value="{{ $v('kode_rup') }}" maxlength="50" required>
            @error('kode_rup') <div class="field-error">{{ $message }}</div> @enderror
        </div>
        <div class="field">
            <label class="lbl" for="nama">Nama paket</label>
            <input class="in @error('nama') is-invalid @enderror" id="nama" name="nama" value="{{ $v('nama') }}" maxlength="255" required placeholder="Contoh: Pengadaan Belanja Perlengkapan Komputer">
            @error('nama') <div class="field-error">{{ $message }}</div> @enderror
        </div>
    </div>

    <div class="form-grid-2">
        <div class="field">
            <label class="lbl" for="metode_pemilihan">Rencana Metode Pemilihan</label>
            @php $mp = old('metode_pemilihan', $paket->metode_pemilihan ?? ''); @endphp
            <select class="in @error('metode_pemilihan') is-invalid @enderror" id="metode_pemilihan" name="metode_pemilihan" required>
                <option value="">Pilih Metode Pemilihan…</option>
                @foreach (['E-Purchasing', 'Pengadaan Langsung', 'Penunjukan Langsung', 'Seleksi', 'Tender', 'Tender Cepat'] as $opt)
                    <option value="{{ $opt }}" @selected($mp === $opt)>{{ $opt }}</option>
                @endforeach
            </select>
            @error('metode_pemilihan') <div class="field-error">{{ $message }}</div> @enderror
        </div>
        <div class="field">
            <label class="lbl" for="jenis_pengadaan">Jenis Pengadaan</label>
            @php $jp = old('jenis_pengadaan', $paket->jenis_pengadaan ?? ''); @endphp
            <select class="in @error('jenis_pengadaan') is-invalid @enderror" id="jenis_pengadaan" name="jenis_pengadaan" required>
                <option value="">Pilih Daftar Jenis Pengadaan…</option>
                @foreach (['Barang', 'Jasa Konsultansi', 'Jasa Lainnya', 'Pekerjaan Konstruksi'] as $opt)
                    <option value="{{ $opt }}" @selected($jp === $opt)>{{ $opt }}</option>
                @endforeach
            </select>
            @error('jenis_pengadaan') <div class="field-error">{{ $message }}</div> @enderror
        </div>
    </div>

    <div class="form-grid-2">
        <div class="field">
            <label class="lbl" for="jalur_pembayaran">Jalur Pembayaran</label>
            @php $jalur = old('jalur_pembayaran', $paket->jalur_pembayaran ?? 'LS'); @endphp
            <select class="in @error('jalur_pembayaran') is-invalid @enderror" id="jalur_pembayaran" name="jalur_pembayaran" required>
                <option value="LS" @selected($jalur === 'LS')>LS — Langsung ke Penyedia</option>
                <option value="UP/GU" @selected($jalur === 'UP/GU')>UP/GU — Melalui Bendahara</option>
            </select>
            @error('jalur_pembayaran') <div class="field-error">{{ $message }}</div> @enderror
        </div>
        <div class="field">
            <label class="lbl">Pelaksanaan Kontrak</label>
            <div class="form-grid-2">
                <div>
                    <label class="lbl-sm" for="bulan_awal">Awal</label>
                    <input class="in" id="bulan_awal" type="month" required>
                </div>
                <div>
                    <label class="lbl-sm" for="bulan_akhir">Akhir</label>
                    <input class="in" id="bulan_akhir" type="month" required>
                </div>
            </div>
            <input type="hidden" id="waktu_pelaksanaan" name="waktu_pelaksanaan" value="{{ $v('waktu_pelaksanaan') }}">
            @error('waktu_pelaksanaan') <div class="field-error">{{ $message }}</div> @enderror
        </div>
    </div>
    <script>
    (function () {
        const bulanNama = ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
        const awal = document.getElementById('bulan_awal');
        const akhir = document.getElementById('bulan_akhir');
        const target = document.getElementById('waktu_pelaksanaan');
        const fmt = (ym) => {
            if (!ym || !ym.includes('-')) return '';
            const [y, m] = ym.split('-');
            return (bulanNama[parseInt(m, 10) - 1] || '') + ' ' + y;
        };
        const parseBulan = (teks) => {
            const m = String(teks || '').trim().match(/^([A-Za-z]+)\s+(\d{4})$/);
            if (!m) return '';
            const idx = bulanNama.findIndex(b => b.toLowerCase() === m[1].toLowerCase());
            return idx >= 0 ? m[2] + '-' + String(idx + 1).padStart(2, '0') : '';
        };
        if (target.value) {
            const bagian = target.value.split(/\s*[–-]\s*/);
            const ymAwal = parseBulan(bagian[0]);
            const ymAkhir = parseBulan(bagian[1] || bagian[0]);
            if (ymAwal) awal.value = ymAwal;
            if (ymAkhir) akhir.value = ymAkhir;
        }
        const sync = () => {
            if (awal.value && akhir.value) {
                target.value = fmt(awal.value) + ' – ' + fmt(akhir.value);
            }
        };
        awal.addEventListener('change', sync);
        akhir.addEventListener('change', sync);
        awal.closest('form').addEventListener('submit', sync);
    })();
    </script>

    <hr class="section-divider">
    <h3 class="section-title">Dokumen Kontrak &amp; Pencairan <span class="section-title-sub">Opsional — diisi Staf PPK</span></h3>

    <div class="form-grid-2">
        <div class="field">
            <label class="lbl" for="penyedia_id">Pilih dari Master Penyedia</label>
            @php $pid = old('penyedia_id', $paket->penyedia_id ?? ''); @endphp
            <select class="in" id="penyedia_id" name="penyedia_id">
                <option value="">-- Pilih Penyedia (opsional) --</option>
                @foreach ($penyediaList as $pen)
                    <option value="{{ $pen->id }}" @selected((string) $pid === (string) $pen->id)>{{ $pen->nama }}{{ $pen->is_pkp ? ' (PKP)' : '' }}</option>
                @endforeach
            </select>
        </div>
        <div class="field">
            <label class="lbl" for="nama_penyedia">Nama penyedia / rekanan (manual)</label>
            <input class="in" id="nama_penyedia" name="nama_penyedia" value="{{ $v('nama_penyedia') }}" maxlength="255" placeholder="Otomatis terisi jika memilih Master Penyedia">
        </div>
    </div>

    <div class="form-grid-2">
        <div class="field">
            <label class="lbl" for="nomor_kontrak">Nomor Kontrak / SPK</label>
            <input class="in" id="nomor_kontrak" name="nomor_kontrak" value="{{ $v('nomor_kontrak') }}" maxlength="100">
        </div>
        <div class="field">
            <label class="lbl" for="tanggal_kontrak">Tanggal Kontrak / SPK</label>
            <input class="in @error('tanggal_kontrak') is-invalid @enderror" id="tanggal_kontrak" type="date" name="tanggal_kontrak" value="{{ $v('tanggal_kontrak') }}">
            @error('tanggal_kontrak') <div class="field-error">{{ $message }}</div> @enderror
        </div>

        <div class="field">
            <label class="lbl" for="nomor_bast">Nomor BAST</label>
            <input class="in" id="nomor_bast" name="nomor_bast" value="{{ $v('nomor_bast') }}" maxlength="100">
        </div>
        <div class="field">
            <label class="lbl" for="tanggal_bast">Tanggal BAST</label>
            <input class="in @error('tanggal_bast') is-invalid @enderror" id="tanggal_bast" type="date" name="tanggal_bast" value="{{ $v('tanggal_bast') }}">
            @error('tanggal_bast') <div class="field-error">{{ $message }}</div> @enderror
        </div>

        <div class="field">
            <label class="lbl" for="nomor_spp">Nomor SPP</label>
            <input class="in" id="nomor_spp" name="nomor_spp" value="{{ $v('nomor_spp') }}" maxlength="100">
        </div>
        <div class="field">
            <label class="lbl" for="tanggal_spp">Tanggal SPP</label>
            <input class="in @error('tanggal_spp') is-invalid @enderror" id="tanggal_spp" type="date" name="tanggal_spp" value="{{ $v('tanggal_spp') }}">
            @error('tanggal_spp') <div class="field-error">{{ $message }}</div> @enderror
        </div>

        <div class="field">
            <label class="lbl" for="nomor_spm">Nomor SPM</label>
            <input class="in" id="nomor_spm" name="nomor_spm" value="{{ $v('nomor_spm') }}" maxlength="100">
        </div>
        <div class="field">
            <label class="lbl" for="tanggal_spm">Tanggal SPM</label>
            <input class="in @error('tanggal_spm') is-invalid @enderror" id="tanggal_spm" type="date" name="tanggal_spm" value="{{ $v('tanggal_spm') }}">
            @error('tanggal_spm') <div class="field-error">{{ $message }}</div> @enderror
        </div>

        <div class="field">
            <label class="lbl" for="nomor_sp2d">Nomor SP2D</label>
            <input class="in" id="nomor_sp2d" name="nomor_sp2d" value="{{ $v('nomor_sp2d') }}" maxlength="100">
        </div>
        <div class="field">
            <label class="lbl" for="tanggal_sp2d">Tanggal SP2D</label>
            <input class="in @error('tanggal_sp2d') is-invalid @enderror" id="tanggal_sp2d" type="date" name="tanggal_sp2d" value="{{ $v('tanggal_sp2d') }}">
            @error('tanggal_sp2d') <div class="field-error">{{ $message }}</div> @enderror
        </div>
    </div>

    <div class="decide">
        <button class="btn btn-navy" type="submit">Simpan &amp; Proses</button>
        <a class="btn btn-outline" href="{{ route('paket.index') }}">Batal</a>
    </div>
</form>

<script>
(function () {
    var sel = document.getElementById('ro_kro_id'), pagu = document.getElementById('pagu'), paguPaket = document.getElementById('pagu_paket');
    var initialized = false;
    function segarkan() {
        var o = sel.options[sel.selectedIndex];
        var sisa = o && o.dataset.sisa !== undefined ? Number(o.dataset.sisa) : null;
        pagu.value = sisa !== null ? 'Rp ' + sisa.toLocaleString('id-ID') : '';
        if (sisa !== null && (initialized || !paguPaket.value.trim())) {
            paguPaket.value = sisa.toLocaleString('id-ID');
        }
        initialized = true;
    }
    sel.addEventListener('change', segarkan);
    segarkan();
})();
</script>
@endsection
