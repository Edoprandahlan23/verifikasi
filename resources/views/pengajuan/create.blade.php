@extends('layouts.app')

@section('title', 'Pengajuan Baru')

@section('content')
<div class="page-head">
    <div>
        <h2 class="h2">Pengajuan Baru</h2>
        <p class="muted">Realisasi dicatat dari paket pengadaan. Daftar dokumen dibuat otomatis sesuai jenis yang dipilih.</p>
    </div>
    <a class="btn btn-outline" href="{{ route('pengajuan.index') }}">&larr; Kembali</a>
</div>

@if ($paketList->isEmpty())
    <div class="note-box">Belum ada paket pengadaan yang bisa direalisasikan. <a href="{{ route('paket.create') }}"><b>Catat paket dulu</b></a>.</div>
@endif

<div class="rkakl-detail-grid pengajuan-create-grid" style="align-items: start;">
    <form class="card" method="POST" action="{{ route('pengajuan.store') }}">
        @csrf
        <h3 class="card-title">Data Pengajuan Pertanggungjawaban</h3>

        @if (($transaksiTersedia ?? collect())->isNotEmpty())
            <div class="field" style="border:1px solid var(--border);border-radius:10px;padding:12px;background:var(--bg-subtle);margin-bottom:14px;">
                <label class="lbl" style="margin-bottom:6px;">Pilih Transaksi (Multi-Select untuk digabung, mis. GUP)</label>
                <div class="hint" style="margin-bottom:8px;">Menampilkan transaksi dari Realisasi Pengadaan yang sebelumnya dijawab <b>TIDAK</b> memerlukan Lembar Verifikasi.</div>
                <div class="table-wrap" style="max-height:220px;overflow-y:auto;background:var(--bg-surface);border:1px solid var(--border);border-radius:8px;">
                    <table class="tbl" style="margin:0;">
                        <thead><tr><th style="width:40px;"></th><th>Nomor</th><th>Nama Transaksi</th><th>MAK</th><th class="r">Nominal</th></tr></thead>
                        <tbody>
                            @foreach ($transaksiTersedia as $tx)
                                <tr>
                                    <td>
                                        <input type="checkbox" class="chk-trx" name="realisasi_ids[]" value="{{ $tx->id }}"
                                            data-nominal="{{ (float) $tx->nominal }}"
                                            data-mak="{{ $tx->paket?->roKro?->kode ?? '' }}"
                                            data-penyedia="{{ $tx->penyedia?->nama ?? '' }}">
                                    </td>
                                    <td class="nomor">{{ $tx->nomor_transaksi }}</td>
                                    <td>{{ $tx->nama_transaksi }}</td>
                                    <td>{{ $tx->paket?->roKro?->kode ?? '-' }}</td>
                                    <td class="r" style="font-variant-numeric:tabular-nums;">Rp {{ number_format((float) $tx->nominal, 0, ',', '.') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

        <div class="form-grid-2">
            <div class="field">
                <label class="lbl" for="paket_id">Paket Pengadaan (atau otomatis dari transaksi terpilih)</label>
                <select class="in @error('paket_id') is-invalid @enderror" id="paket_id" name="paket_id">
                    <option value="">Pilih paket…</option>
                    @foreach ($paketList as $pk)
                        @php
                            $batas = $pk->nilai_kontrak !== null && (float) $pk->nilai_kontrak > 0
                                ? min($pk->totalPagu(), (float) $pk->nilai_kontrak)
                                : $pk->totalPagu();
                            $sisa = max(0, $batas - (float) $pk->terpakai);
                        @endphp
                        <option
                            value="{{ $pk->id }}"
                            data-nama="{{ $pk->nama }}"
                            data-rup="{{ $pk->kode_rup }}"
                            data-jalur="{{ $pk->jalur_pembayaran ?? 'UP/GU' }}"
                            data-penyedia="{{ $pk->nama_penyedia ?? '' }}"
                            data-mak="{{ $pk->roKro->teksMak() }}"
                            data-pagu="{{ $pk->totalPagu() }}"
                            data-sisa="{{ $sisa }}"
                            @selected((string) old('paket_id') === (string) $pk->id)
                        >{{ $pk->nama }} &middot; {{ $pk->roKro->kode }}</option>
                    @endforeach
                </select>
                @error('paket_id') <div class="field-error">{{ $message }}</div> @enderror
            </div>

            <div class="field">
                <label class="lbl" for="jenis_id">Jenis Pertanggungjawaban</label>
                <select class="in @error('jenis_id') is-invalid @enderror" id="jenis_id" name="jenis_id" required>
                    <option value="">Pilih jenis…</option>
                    @foreach ($jenisList as $j)
                        <option value="{{ $j->id }}" @selected((string) old('jenis_id') === (string) $j->id)>{{ $j->nama }}</option>
                    @endforeach
                </select>
                @error('jenis_id') <div class="field-error">{{ $message }}</div> @enderror
                @if (\App\Support\Peran::bolehKelolaMaster(auth()->user()->peran))
                    <div class="hint">Jenis belum ada? <a href="{{ route('master.index') }}">Tambahkan di Jenis &amp; Dokumen</a>.</div>
                @endif
            </div>

            <div class="field">
                <label class="lbl" for="nomor">Nomor Pengajuan</label>
                <input class="in @error('nomor') is-invalid @enderror" id="nomor" type="text" name="nomor" value="{{ old('nomor') }}" maxlength="100" required placeholder="Contoh: VER-2026-008">
                @error('nomor') <div class="field-error">{{ $message }}</div> @enderror
                <div class="hint">Nomor diketik manual dan harus unik.</div>
            </div>

            <div class="field">
                <label class="lbl" for="nominal">Nominal Realisasi (Rp)</label>
                <input class="in rupiah-input @error('nominal') is-invalid @enderror" id="nominal" type="text" inputmode="numeric" name="nominal" value="{{ old('nominal') !== null ? number_format((float) old('nominal'), 0, ',', '.') : '' }}" required placeholder="Contoh: 1.500.000">
                @error('nominal') <div class="field-error">{{ $message }}</div> @enderror
                <div class="hint" id="infoSisa">Sesuai bukti pembayaran / kuitansi. Tidak boleh melebihi sisa pagu paket.</div>
            </div>
        </div>

        <div class="field">
            <label class="lbl" for="uraian">Kegiatan / Uraian</label>
            <textarea class="in @error('uraian') is-invalid @enderror" id="uraian" name="uraian" rows="3" maxlength="2000" required placeholder="Contoh: Pengadaan Belanja Bahan pada Balai Harta Peninggalan Medan Tahun Anggaran 2026">{{ old('uraian') }}</textarea>
            @error('uraian') <div class="field-error">{{ $message }}</div> @enderror
        </div>

        <div class="form-grid-2">
            <div class="field">
                <label class="lbl" for="mak">MAK / Kode (Otomatis dari Paket)</label>
                <input class="in @error('mak') is-invalid @enderror" id="mak" type="text" name="mak" value="{{ old('mak') }}" maxlength="100" placeholder="Contoh: 521211 – Belanja Bahan">
                @error('mak') <div class="field-error">{{ $message }}</div> @enderror
                <div class="hint">Terisi otomatis saat paket dipilih.</div>
            </div>

            <div class="field">
                <label class="lbl" for="pelaksana">Pelaksana / Penyedia</label>
                <input class="in @error('pelaksana') is-invalid @enderror" id="pelaksana" type="text" name="pelaksana" value="{{ old('pelaksana') }}" maxlength="255" placeholder="Contoh: CV Medan Karya Sejahtera">
                @error('pelaksana') <div class="field-error">{{ $message }}</div> @enderror
                <div class="hint">Terisi otomatis dari penyedia paket (opsional).</div>
            </div>
        </div>

        <div class="decide decide-sticky">
            <button class="btn btn-navy" type="submit" id="btnSubmitPengajuan">Buat Pengajuan</button>
            <a class="btn btn-outline" href="{{ route('pengajuan.index') }}">Batal</a>
        </div>
    </form>
    <script>
    (function () {
        const chks = document.querySelectorAll('.chk-trx');
        if (!chks.length) return;
        const nomIn = document.getElementById('nominal');
        const makIn = document.getElementById('mak');
        const pelIn = document.getElementById('pelaksana');
        const pakSel = document.getElementById('paket_id');
        function syncTrx() {
            let sum = 0, count = 0;
            const maks = new Set(), pels = new Set();
            chks.forEach(function (c) {
                if (c.checked) {
                    count++;
                    sum += Number(c.dataset.nominal || 0);
                    if (c.dataset.mak) maks.add(c.dataset.mak);
                    if (c.dataset.penyedia) pels.add(c.dataset.penyedia);
                }
            });
            if (count > 0) {
                nomIn.value = Math.round(sum).toLocaleString('id-ID');
                nomIn.readOnly = true;
                makIn.value = Array.from(maks).join(', ');
                pelIn.value = Array.from(pels).join(', ');
                if (pakSel) pakSel.required = false;
            } else {
                nomIn.readOnly = false;
                if (pakSel) pakSel.required = true;
            }
        }
        chks.forEach(function (c) { c.addEventListener('change', syncTrx); });
    })();
    </script>

    <aside class="card" id="paketSummaryCard" data-reveal>
        <h3 class="card-title">Ringkasan Paket Terpilih</h3>
        <p class="card-sub" id="sumEmpty">Pilih <b>Paket Pengadaan</b> untuk melihat detail pagu, jalur pembayaran, dan sisa anggaran secara otomatis.</p>

        <div id="sumDetail" style="display:none;">
            <div style="display:grid; gap:12px; margin-top:4px;">
                <div style="padding:12px 14px; border-radius:10px; background:var(--bg-subtle); border:1px solid var(--border);">
                    <div class="muted" style="font-size:11.5px; margin-bottom:2px;">Sisa Pagu Tersedia</div>
                    <div id="sumSisa" style="font-size:20px; font-weight:800; color:#151a3d;">Rp 0</div>
                    <div class="muted" style="font-size:11.5px; margin-top:4px;">Dari total pagu paket: <b id="sumPagu">Rp 0</b></div>
                </div>

                <div style="display:flex; justify-content:space-between; gap:10px; padding-bottom:8px; border-bottom:1px solid var(--border);">
                    <span class="muted" style="font-size:12.5px;">Kode RUP</span>
                    <strong id="sumRup" style="font-size:12.5px; text-align:right;">-</strong>
                </div>
                <div style="display:flex; justify-content:space-between; gap:10px; padding-bottom:8px; border-bottom:1px solid var(--border);">
                    <span class="muted" style="font-size:12.5px;">Jalur Bayar</span>
                    <span id="sumJalur" class="kpi-pct kpi-pct-info" style="margin-right:0;">-</span>
                </div>
                <div style="display:flex; justify-content:space-between; gap:10px; padding-bottom:8px; border-bottom:1px solid var(--border);">
                    <span class="muted" style="font-size:12.5px;">Kode MAK</span>
                    <strong id="sumMak" style="font-size:12.5px; text-align:right;">-</strong>
                </div>
                <div style="display:flex; justify-content:space-between; gap:10px;">
                    <span class="muted" style="font-size:12.5px;">Penyedia</span>
                    <strong id="sumPenyedia" style="font-size:12.5px; text-align:right;">-</strong>
                </div>
            </div>
        </div>
    </aside>
</div>

<script>
(function () {
    var paket = document.getElementById('paket_id');
    var uraian = document.getElementById('uraian');
    var mak = document.getElementById('mak');
    var pelaksana = document.getElementById('pelaksana');
    var nominal = document.getElementById('nominal');
    var info = document.getElementById('infoSisa');
    var sumEmpty = document.getElementById('sumEmpty');
    var sumDetail = document.getElementById('sumDetail');
    var sumSisa = document.getElementById('sumSisa');
    var sumPagu = document.getElementById('sumPagu');
    var sumRup = document.getElementById('sumRup');
    var sumJalur = document.getElementById('sumJalur');
    var sumMak = document.getElementById('sumMak');
    var sumPenyedia = document.getElementById('sumPenyedia');
    var currentSisa = null;

    function fmtRp(n) {
        return 'Rp ' + Number(n || 0).toLocaleString('id-ID');
    }

    function parseNominal(v) {
        var digits = String(v || '').replace(/[^0-9]/g, '');
        return digits ? Number(digits) : 0;
    }

    function validateNominal() {
        if (currentSisa === null) return;
        var val = parseNominal(nominal.value);
        if (val > currentSisa) {
            info.innerHTML = '<span style="color:#b91c1c;font-weight:600;">Melebihi sisa pagu paket (' + fmtRp(currentSisa) + ')!</span>';
            sumSisa.style.color = '#b91c1c';
        } else if (val > 0) {
            info.innerHTML = '<span style="color:#047857;font-weight:600;">Aman. Sisa setelah pengajuan: ' + fmtRp(currentSisa - val) + '</span>';
            sumSisa.style.color = '#047857';
        } else {
            info.textContent = 'Sisa pagu paket: ' + fmtRp(currentSisa);
            sumSisa.style.color = '#151a3d';
        }
    }

    function syncPaket(isInit) {
        var o = paket.options[paket.selectedIndex];
        if (!o || !o.dataset.mak) {
            currentSisa = null;
            sumEmpty.style.display = 'block';
            sumDetail.style.display = 'none';
            info.textContent = 'Sesuai bukti pembayaran / kuitansi. Tidak boleh melebihi sisa pagu paket.';
            return;
        }
        currentSisa = Number(o.dataset.sisa || 0);
        if (!isInit || mak.value.trim() === '') mak.value = o.dataset.mak;
        if (!isInit && uraian.value.trim() === '') uraian.value = o.dataset.nama;
        if (o.dataset.penyedia && (!isInit || pelaksana.value.trim() === '')) {
            pelaksana.value = o.dataset.penyedia;
        }

        sumEmpty.style.display = 'none';
        sumDetail.style.display = 'block';
        sumSisa.textContent = fmtRp(currentSisa);
        sumPagu.textContent = fmtRp(o.dataset.pagu);
        sumRup.textContent = o.dataset.rup || '-';
        sumJalur.textContent = o.dataset.jalur || 'UP/GU';
        sumMak.textContent = o.dataset.mak || '-';
        sumPenyedia.textContent = o.dataset.penyedia || 'Terlampir';

        validateNominal();
    }

    paket.addEventListener('change', function () { syncPaket(false); });
    nominal.addEventListener('input', validateNominal);
    if (paket.value) syncPaket(true);
})();
</script>
@endsection
