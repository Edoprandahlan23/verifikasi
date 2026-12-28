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

    <div class="revisi-filter-bar">
        <div class="revisi-filter-head">
            <label class="lbl" style="margin:0;">Filter RKAKL (Akun Belanja)</label>
            <div class="revisi-filter-meta">
                <span class="hint" id="cari-info" aria-live="polite"></span>
                <button type="button" class="btn btn-outline btn-sm" id="btnResetFilterRevisi">Reset Filter</button>
            </div>
        </div>
        <div class="revisi-filter-grid">
            <div class="revisi-filter-item">
                <label for="rf-program">Program</label>
                <select class="in" id="rf-program" aria-label="Filter Program"><option value="">Semua Program</option>@foreach ($opsiFilter['program'] ?? [] as $opt)<option value="{{ $opt->id }}">{{ $opt->kode }} - {{ $opt->nama }}</option>@endforeach</select>
            </div>
            <div class="revisi-filter-item">
                <label for="rf-kegiatan">Kegiatan</label>
                <select class="in" id="rf-kegiatan" aria-label="Filter Kegiatan"><option value="">Semua Kegiatan</option>@foreach ($opsiFilter['kegiatan'] ?? [] as $opt)<option value="{{ $opt->id }}" data-parent="{{ $opt->parent_id }}">{{ $opt->kode }} - {{ $opt->nama }}</option>@endforeach</select>
            </div>
            <div class="revisi-filter-item">
                <label for="rf-kro">KRO</label>
                <select class="in" id="rf-kro" aria-label="Filter KRO"><option value="">Semua KRO</option>@foreach ($opsiFilter['kro'] ?? [] as $opt)<option value="{{ $opt->id }}" data-parent="{{ $opt->parent_id }}">{{ $opt->kode }} - {{ $opt->nama }}</option>@endforeach</select>
            </div>
            <div class="revisi-filter-item">
                <label for="rf-ro">RO</label>
                <select class="in" id="rf-ro" aria-label="Filter RO"><option value="">Semua RO</option>@foreach ($opsiFilter['ro'] ?? [] as $opt)<option value="{{ $opt->id }}" data-parent="{{ $opt->parent_id }}">{{ $opt->kode }} - {{ $opt->nama }}</option>@endforeach</select>
            </div>
            <div class="revisi-filter-item">
                <label for="rf-komponen">Komponen</label>
                <select class="in" id="rf-komponen" aria-label="Filter Komponen"><option value="">Semua Komponen</option>@foreach ($opsiFilter['komponen'] ?? [] as $opt)<option value="{{ $opt->id }}" data-parent="{{ $opt->parent_id }}">{{ $opt->kode }} - {{ $opt->nama }}</option>@endforeach</select>
            </div>
        </div>
    </div>

    @if ($errors->has('item'))
        <div class="field-error" role="alert" style="margin-bottom:10px;">{{ $errors->first('item') }}</div>
    @endif

    @php
        $detilMap = [];
        foreach ($roList as $rItem) {
            $detilMap[$rItem->id] = $rItem->detils
                ->where('tipe', 'item')
                ->values()
                ->map(fn ($dt) => [
                    'id' => $dt->id,
                    'uraian' => $dt->uraian,
                    'jumlah' => (float) $dt->jumlah,
                    'blokir' => (float) ($dt->pagu_blokir ?? 0),
                    'volume' => $dt->volume !== null ? (float) $dt->volume : null,
                    'satuan' => $dt->satuan,
                ])->all();
        }
    @endphp

    <div class="table-wrap revisi-matrix-wrap">
        <div class="revisi-item-head revisi-matrix-head" aria-hidden="true">
            <span class="rm-akun">Akun Belanja &amp; Detail Akun</span>
            <span class="rm-group rm-semula">
                <small>SEMULA</small>
                <span><em>Jumlah</em><em>Blokir</em></span>
            </span>
            <span class="rm-group rm-menjadi">
                <small>MENJADI</small>
                <span><em>Jumlah</em><em>Blokir</em></span>
            </span>
            <span class="rm-group rm-selisih">
                <small>SELISIH</small>
                <span><em>Jumlah</em><em>Blokir</em></span>
            </span>
            <span class="rm-aksi"></span>
        </div>

        <div id="baris">
            @foreach ($baris as $i => $b)
                @php
                    $errRo = $errors->has("item.$i.ro_kro_id");
                    $errNom = $errors->has("item.$i.nominal_sesudah");
                @endphp
                <div class="revisi-item-grid revisi-matrix-row item">
                    <div class="revisi-field-wrap revisi-ro-wrap">
                        <label class="lbl-sm mob-only-lbl">Akun Belanja</label>
                        <div class="ro-combo">
                            <div class="ro-combo-control">
                                <input class="in ro-combo-input @if ($errRo) is-invalid @endif" type="text" autocomplete="off" placeholder="Ketik kode MAK / uraian atau pilih…" aria-label="Cari dan pilih Akun Belanja">
                                <button type="button" class="ro-combo-clear" aria-label="Hapus pilihan akun">&times;</button>
                            </div>
                            <div class="ro-combo-list" role="listbox" aria-label="Daftar Akun Belanja"></div>
                        </div>
                        <select class="in ro ro-native-hidden @if ($errRo) is-invalid @endif" @if ($errRo) data-server-invalid="1" @endif name="item[{{ $i }}][ro_kro_id]" required aria-label="Akun Belanja" tabindex="-1">
                            <option value="">Pilih Akun Belanja…</option>
                            @foreach ($roList as $ro)
                                @php
                                    $ancIds = $ro->rantaiInduk(false)->pluck('id')->implode(',');
                                @endphp
                                <option value="{{ $ro->id }}" data-pagu="{{ (float) $ro->pagu }}" data-blokir="{{ (float) ($ro->pagu_blokir ?? 0) }}" data-minimal="{{ (float) ($ro->pagu_minimal ?? 0) }}" data-ancestors="{{ $ancIds }}" @selected((string) ($b['ro_kro_id'] ?? '') === (string) $ro->id)>{{ $ro->kodeLengkap() }} · {{ $ro->nama }}</option>
                            @endforeach
                        </select>
                        <select class="in detil-select" name="item[{{ $i }}][ro_kro_detil_id]" style="margin-top:6px;display:none;" aria-label="Detail Akun Belanja">
                            <option value="">Semua detail (total akun)</option>
                        </select>
                        <div class="revisi-ro-preview"></div>
                        @if ($errRo) <div class="field-error">{{ $errors->first("item.$i.ro_kro_id") }}</div> @endif
                        <div class="field-error revisi-row-error" style="display:none;"></div>
                    </div>
                    <div class="revisi-field-wrap">
                        <label class="lbl-sm mob-only-lbl">Semula (Jumlah)</label>
                        <input class="in sebelum rm-num" type="text" readonly placeholder="0" tabindex="-1" aria-label="Pagu sebelum">
                    </div>
                    <div class="revisi-field-wrap">
                        <label class="lbl-sm mob-only-lbl">Semula (Blokir)</label>
                        <input class="in blokir-sebelum rm-num" type="text" readonly placeholder="0" tabindex="-1" aria-label="Blokir sebelum">
                    </div>
                    <div class="revisi-field-wrap">
                        <label class="lbl-sm mob-only-lbl">Menjadi (Jumlah)</label>
                        <input class="in rupiah-input sesudah rm-num @if ($errNom) is-invalid @endif" @if ($errNom) data-server-invalid="1" @endif type="text" inputmode="numeric" name="item[{{ $i }}][nominal_sesudah]" value="{{ isset($b['nominal_sesudah']) && $b['nominal_sesudah'] !== '' ? number_format((float) $b['nominal_sesudah'], 0, ',', '.') : '' }}" placeholder="0" required aria-label="Pagu sesudah">
                        @if ($errNom) <div class="field-error">{{ $errors->first("item.$i.nominal_sesudah") }}</div> @endif
                        <div class="hint revisi-min-info" style="display:none;"></div>
                    </div>
                    <div class="revisi-field-wrap">
                        <label class="lbl-sm mob-only-lbl">Menjadi (Blokir)</label>
                        <input class="in rupiah-input blokir-sesudah rm-num" type="text" inputmode="numeric" name="item[{{ $i }}][blokir_sesudah]" value="{{ isset($b['blokir_sesudah']) && $b['blokir_sesudah'] !== '' ? number_format((float) $b['blokir_sesudah'], 0, ',', '.') : '' }}" placeholder="0" aria-label="Blokir sesudah">
                    </div>
                    <div class="revisi-field-wrap rm-diff-cell">
                        <label class="lbl-sm mob-only-lbl">Selisih (Jumlah)</label>
                        <div class="hint revisi-diff rm-diff-val" style="display:block;font-weight:700;">0</div>
                    </div>
                    <div class="revisi-field-wrap rm-diff-cell">
                        <label class="lbl-sm mob-only-lbl">Selisih (Blokir)</label>
                        <div class="hint revisi-blokir-diff rm-diff-val" style="display:block;font-weight:700;">0</div>
                    </div>
                    <button type="button" class="btn btn-danger btn-sm hapus" @if (is_array($baris) && count($baris) <= 1) style="display:none" @endif>Hapus</button>
                </div>
            @endforeach
        </div>
    </div>

    <div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:8px;">
        <button type="button" class="btn btn-outline btn-sm" id="tambah">+ Tambah Akun / MAK</button>
        <button type="button" class="btn btn-navy btn-sm" onclick="document.getElementById('modalAkunBaru').style.display='flex';">Akun/ MAK Baru</button>
        <button type="button" class="btn btn-danger btn-sm" onclick="document.getElementById('modalHapusAkun').style.display='flex';">Hapus Akun/ MAK</button>
    </div>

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

<div id="modalAkunBaru" class="modal-backdrop rkakl-modal" role="dialog" aria-modal="true" style="display:none;">
    <div class="modal-dialog card" style="max-width:560px;width:100%;margin:0;">
        <div class="modal-head" style="padding:0 0 10px;display:flex;justify-content:space-between;align-items:center;">
            <h3 class="card-title" style="margin:0;">Tambah Akun / MAK Baru</h3>
            <button type="button" class="btn btn-outline btn-sm" onclick="document.getElementById('modalAkunBaru').style.display='none';">&times;</button>
        </div>
        <form method="POST" action="{{ route('revisi.akun-baru') }}">
            @csrf
            <div class="modal-body" style="padding:0 0 14px;">
                <div class="form-grid-2">
                    <div class="field">
                        <label class="lbl" for="ab-program">Program</label>
                        <select class="in" id="ab-program"><option value="">Semua Program</option>@foreach ($opsiFilter['program'] ?? [] as $opt)<option value="{{ $opt->id }}">{{ $opt->kode }} - {{ $opt->nama }}</option>@endforeach</select>
                    </div>
                    <div class="field">
                        <label class="lbl" for="ab-kegiatan">Kegiatan</label>
                        <select class="in" id="ab-kegiatan"><option value="">Semua Kegiatan</option>@foreach ($opsiFilter['kegiatan'] ?? [] as $opt)<option value="{{ $opt->id }}" data-parent="{{ $opt->parent_id }}">{{ $opt->kode }} - {{ $opt->nama }}</option>@endforeach</select>
                    </div>
                    <div class="field">
                        <label class="lbl" for="ab-kro">KRO</label>
                        <select class="in" id="ab-kro"><option value="">Semua KRO</option>@foreach ($opsiFilter['kro'] ?? [] as $opt)<option value="{{ $opt->id }}" data-parent="{{ $opt->parent_id }}">{{ $opt->kode }} - {{ $opt->nama }}</option>@endforeach</select>
                    </div>
                    <div class="field">
                        <label class="lbl" for="ab-ro">RO</label>
                        <select class="in" id="ab-ro"><option value="">Semua RO</option>@foreach ($opsiFilter['ro'] ?? [] as $opt)<option value="{{ $opt->id }}" data-parent="{{ $opt->parent_id }}">{{ $opt->kode }} - {{ $opt->nama }}</option>@endforeach</select>
                    </div>
                    <div class="field">
                        <label class="lbl" for="ab-komponen">Komponen</label>
                        <select class="in" id="ab-komponen"><option value="">Semua Komponen</option>@foreach ($opsiFilter['komponen'] ?? [] as $opt)<option value="{{ $opt->id }}" data-parent="{{ $opt->parent_id }}">{{ $opt->kode }} - {{ $opt->nama }}</option>@endforeach</select>
                    </div>
                    <div class="field">
                        <label class="lbl" for="ab-parent">Sub Komponen (Induk Akun)</label>
                        <select class="in" id="ab-parent" name="parent_id" required>
                            <option value="">Pilih Sub Komponen…</option>
                            @foreach ($opsiFilter['subkomponen'] ?? [] as $sub)
                                <option value="{{ $sub->id }}" data-parent="{{ $sub->parent_id }}">{{ $sub->kode }} - {{ $sub->nama }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field">
                        <label class="lbl" for="ab-kode">Kode Akun (BAS)</label>
                        <input class="in" id="ab-kode" name="kode" placeholder="Mis. 522141" maxlength="60" required>
                    </div>
                    <div class="field">
                        <label class="lbl" for="ab-nama">Nama Akun Belanja</label>
                        <input class="in" id="ab-nama" name="nama" placeholder="Mis. Belanja Sewa" maxlength="255" required>
                    </div>
                    <div class="field" style="grid-column:1 / -1;">
                        <label class="lbl" for="ab-uraian">Uraian Detail Akun Pertama</label>
                        <input class="in" id="ab-uraian" name="detil_uraian" placeholder="Mis. Sewa Kendaraan Insidentil Aceh [1 UNIT x 1 HARI x 2 KEG]" required>
                    </div>
                    <div class="field">
                        <label class="lbl" for="ab-vol">Jumlah</label>
                        <input class="in" id="ab-vol" type="number" step="0.01" min="0" name="detil_volume" value="1" required>
                    </div>
                    <div class="field">
                        <label class="lbl" for="ab-sat">Satuan</label>
                        <input class="in" id="ab-sat" name="detil_satuan" placeholder="UH / OK">
                    </div>
                    <div class="field" style="grid-column:1 / -1;">
                        <label class="lbl" for="ab-hrg">Harga Satuan (Rp)</label>
                        <input class="in rupiah-input" id="ab-hrg" type="text" inputmode="numeric" autocomplete="off" name="detil_harga" required placeholder="0">
                    </div>
                </div>
            </div>
            <div class="modal-foot" style="display:flex;gap:8px;justify-content:flex-end;padding:0;">
                <button type="button" class="btn btn-outline" onclick="document.getElementById('modalAkunBaru').style.display='none';">Batal</button>
                <button type="submit" class="btn btn-navy">Simpan ke RKAKL</button>
            </div>
        </form>
    </div>
</div>

<div id="modalHapusAkun" class="modal-backdrop rkakl-modal" role="dialog" aria-modal="true" style="display:none;">
    <div class="modal-dialog card" style="max-width:520px;width:100%;margin:0;">
        <div class="modal-head" style="padding:0 0 10px;display:flex;justify-content:space-between;align-items:center;">
            <h3 class="card-title" style="margin:0;">Hapus / Void Akun / MAK</h3>
            <button type="button" class="btn btn-outline btn-sm" onclick="document.getElementById('modalHapusAkun').style.display='none';">&times;</button>
        </div>
        <form method="POST" action="{{ route('revisi.hapus-akun') }}">
            @csrf
            <input type="hidden" name="nomor_revisi" value="{{ old('nomor_revisi', $nomorBerikut) }}">
            <input type="hidden" name="tanggal_pengesahan" value="{{ old('tanggal_pengesahan', now()->toDateString()) }}">
            <div class="modal-body" style="padding:0 0 14px;">
                <p class="muted" style="font-size:13px;margin:0 0 12px;">Akun/MAK yang dipilih akan masuk ke <b>Menu Void Akun/MAK</b> untuk diproses dan divalidasi oleh PPK.</p>
                <div class="form-grid-2" style="margin-bottom:8px;">
                    <div class="field">
                        <label class="lbl" for="ha-program">Program</label>
                        <select class="in" id="ha-program"><option value="">Semua Program</option>@foreach ($opsiFilter['program'] ?? [] as $opt)<option value="{{ $opt->id }}">{{ $opt->kode }} - {{ $opt->nama }}</option>@endforeach</select>
                    </div>
                    <div class="field">
                        <label class="lbl" for="ha-kegiatan">Kegiatan</label>
                        <select class="in" id="ha-kegiatan"><option value="">Semua Kegiatan</option>@foreach ($opsiFilter['kegiatan'] ?? [] as $opt)<option value="{{ $opt->id }}" data-parent="{{ $opt->parent_id }}">{{ $opt->kode }} - {{ $opt->nama }}</option>@endforeach</select>
                    </div>
                    <div class="field">
                        <label class="lbl" for="ha-kro">KRO</label>
                        <select class="in" id="ha-kro"><option value="">Semua KRO</option>@foreach ($opsiFilter['kro'] ?? [] as $opt)<option value="{{ $opt->id }}" data-parent="{{ $opt->parent_id }}">{{ $opt->kode }} - {{ $opt->nama }}</option>@endforeach</select>
                    </div>
                    <div class="field">
                        <label class="lbl" for="ha-ro">RO</label>
                        <select class="in" id="ha-ro"><option value="">Semua RO</option>@foreach ($opsiFilter['ro'] ?? [] as $opt)<option value="{{ $opt->id }}" data-parent="{{ $opt->parent_id }}">{{ $opt->kode }} - {{ $opt->nama }}</option>@endforeach</select>
                    </div>
                    <div class="field">
                        <label class="lbl" for="ha-komponen">Komponen</label>
                        <select class="in" id="ha-komponen"><option value="">Semua Komponen</option>@foreach ($opsiFilter['komponen'] ?? [] as $opt)<option value="{{ $opt->id }}" data-parent="{{ $opt->parent_id }}">{{ $opt->kode }} - {{ $opt->nama }}</option>@endforeach</select>
                    </div>
                    <div class="field">
                        <label class="lbl" for="ha-sub">Sub Komponen</label>
                        <select class="in" id="ha-sub"><option value="">Semua Sub Komponen</option>@foreach ($opsiFilter['subkomponen'] ?? [] as $opt)<option value="{{ $opt->id }}" data-parent="{{ $opt->parent_id }}">{{ $opt->kode }} - {{ $opt->nama }}</option>@endforeach</select>
                    </div>
                </div>
                <div class="field">
                    <label class="lbl" for="ha-akun">Pilih Akun Belanja</label>
                    <select class="in" id="ha-akun" name="ro_kro_id" required>
                        <option value="">Pilih Akun Belanja...</option>
                        @foreach ($roList as $ro)
                            @php $ancIdsHa = $ro->rantaiInduk(false)->pluck('id')->implode(','); @endphp
                            <option value="{{ $ro->id }}" data-ancestors="{{ $ancIdsHa }}">{{ $ro->kodeLengkap() }} · {{ $ro->nama }} (Sisa pagu: {{ $rupiah($ro->sisaPaguPaket()) }})</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="modal-foot" style="display:flex;gap:8px;justify-content:flex-end;padding:0;">
                <button type="button" class="btn btn-outline" onclick="document.getElementById('modalHapusAkun').style.display='none';">Batal</button>
                <button type="submit" class="btn btn-danger">Kirim ke Void Akun/MAK</button>
            </div>
        </form>
    </div>
</div>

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
        return {
            value: o.value,
            text: o.text,
            pagu: o.dataset.pagu,
            blokir: o.dataset.blokir,
            minimal: o.dataset.minimal,
            ancestors: o.getAttribute('data-ancestors') || '',
        };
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

    var rfChain = ['rf-program', 'rf-kegiatan', 'rf-kro', 'rf-ro', 'rf-komponen'].map(function (id) { return document.getElementById(id); });

    function getDeepestAncestor() {
        for (var i = rfChain.length - 1; i >= 0; i--) {
            if (rfChain[i] && rfChain[i].value) return rfChain[i].value;
        }
        return '';
    }

    function matchesAncestor(item, deepest) {
        if (!deepest) return true;
        return item.ancestors.split(',').indexOf(deepest) !== -1;
    }

    function getSelectedMap() {
        var map = {};
        wadah.querySelectorAll('.ro').forEach(function (sel) {
            if (sel.value !== '') map[sel.value] = true;
        });
        return map;
    }

    function renderComboList(baris) {
        var combo = baris.querySelector('.ro-combo');
        var input = baris.querySelector('.ro-combo-input');
        var listEl = baris.querySelector('.ro-combo-list');
        var sel = baris.querySelector('.ro');
        if (!combo || !input || !listEl || !sel) return;

        var deepest = getDeepestAncestor();
        var selectedMap = getSelectedMap();
        var currentVal = sel.value;
        var currentText = currentVal && sel.options[sel.selectedIndex] ? sel.options[sel.selectedIndex].textContent : '';
        var rawQuery = input.value.trim();
        var q = rawQuery === currentText ? '' : rawQuery.toLowerCase();

        var matches = masterOpts.filter(function (item) {
            if (item.value === '') return false;
            if (!matchesAncestor(item, deepest)) return false;
            if (q !== '' && item.text.toLowerCase().indexOf(q) === -1) return false;
            return true;
        });

        listEl.innerHTML = '';
        if (matches.length === 0) {
            var empty = document.createElement('div');
            empty.className = 'ro-combo-empty';
            empty.textContent = q ? 'Tidak ada Akun / MAK cocok dengan "' + rawQuery + '".' : 'Tidak ada Akun / MAK pada filter ini.';
            listEl.appendChild(empty);
            return;
        }

        matches.forEach(function (item) {
            var btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'ro-combo-opt';
            btn.setAttribute('role', 'option');
            btn.textContent = item.text;
            if (item.value === currentVal) btn.classList.add('is-selected');
            if (item.value !== '' && item.value !== currentVal && selectedMap[item.value]) {
                btn.disabled = true;
                btn.title = 'Sudah dipilih di baris lain';
            }
            btn.addEventListener('mousedown', function (ev) {
                ev.preventDefault();
                if (btn.disabled) return;
                sel.value = item.value;
                input.value = item.text;
                combo.classList.add('has-value');
                combo.classList.remove('is-open');
                sel.dispatchEvent(new Event('change', { bubbles: true }));
            });
            listEl.appendChild(btn);
        });
    }

    function syncComboDisplay(baris) {
        var combo = baris.querySelector('.ro-combo');
        var input = baris.querySelector('.ro-combo-input');
        var sel = baris.querySelector('.ro');
        if (!combo || !input || !sel) return;
        var opt = sel.options[sel.selectedIndex];
        if (sel.value !== '' && opt) {
            input.value = opt.textContent;
            combo.classList.add('has-value');
        } else {
            if (document.activeElement !== input) input.value = '';
            combo.classList.remove('has-value');
        }
    }

    function saring() {
        var deepest = getDeepestAncestor();
        var total = masterOpts.filter(function (item) {
            return item.value !== '' && matchesAncestor(item, deepest);
        }).length;
        if (cariInfo) {
            cariInfo.textContent = deepest
                ? total + ' Akun / MAK sesuai filter.'
                : total + ' Akun / MAK aktif tersedia.';
        }

        wadah.querySelectorAll('.item').forEach(function (baris) {
            syncComboDisplay(baris);
            var combo = baris.querySelector('.ro-combo');
            if (combo && combo.classList.contains('is-open')) renderComboList(baris);
        });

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
        var sel = baris.querySelector('.ro');
        var combo = baris.querySelector('.ro-combo');
        var input = baris.querySelector('.ro-combo-input');
        var clearBtn = baris.querySelector('.ro-combo-clear');

        sel.addEventListener('change', function () {
            segarkan(baris);
            saring();
        });
        if (combo && input) {
            input.addEventListener('focus', function () {
                wadah.querySelectorAll('.ro-combo.is-open').forEach(function (c) {
                    if (c !== combo) c.classList.remove('is-open');
                });
                combo.classList.add('is-open');
                renderComboList(baris);
            });
            input.addEventListener('input', function () {
                combo.classList.add('is-open');
                renderComboList(baris);
            });
            input.addEventListener('blur', function () {
                setTimeout(function () {
                    combo.classList.remove('is-open');
                    syncComboDisplay(baris);
                }, 120);
            });
            input.addEventListener('keydown', function (ev) {
                if (ev.key === 'Escape') {
                    combo.classList.remove('is-open');
                    syncComboDisplay(baris);
                    input.blur();
                }
            });
        }
        if (clearBtn) {
            clearBtn.addEventListener('click', function () {
                sel.value = '';
                input.value = '';
                combo.classList.remove('has-value');
                sel.dispatchEvent(new Event('change', { bubbles: true }));
                input.focus();
            });
        }
        baris.querySelector('.sesudah').addEventListener('input', hitungRingkasan);
        baris.querySelector('.hapus').addEventListener('click', function () {
            if (wadah.children.length <= 1) return;
            baris.remove();
            perbaruiTombolHapus();
            saring();
        });
        syncComboDisplay(baris);
        segarkan(baris);
    }

    wadah.querySelectorAll('.item').forEach(pasang);
    perbaruiTombolHapus();
    saring();

    document.getElementById('tambah').addEventListener('click', function () {
        var terakhir = wadah.lastElementChild;
        if (!terakhir) return;
        var salin = terakhir.cloneNode(true);
        var n = Date.now();
        while (document.querySelector('[name="item[' + n + '][ro_kro_id]"]')) n++;

        var selBaru = salin.querySelector('.ro');
        selBaru.name = 'item[' + n + '][ro_kro_id]';
        selBaru.value = '';
        var comboBaru = salin.querySelector('.ro-combo');
        var comboInBaru = salin.querySelector('.ro-combo-input');
        var comboListBaru = salin.querySelector('.ro-combo-list');
        if (comboBaru) comboBaru.classList.remove('is-open', 'has-value');
        if (comboInBaru) comboInBaru.value = '';
        if (comboListBaru) comboListBaru.innerHTML = '';
        var detBaru = salin.querySelector('.detil-select');
        if (detBaru) {
            detBaru.name = 'item[' + n + '][ro_kro_detil_id]';
            detBaru.innerHTML = '<option value="">Semua detail (total akun)</option>';
            detBaru.style.display = 'none';
        }
        var blSebBaru = salin.querySelector('.blokir-sebelum');
        if (blSebBaru) blSebBaru.value = '';
        var blSesBaru = salin.querySelector('.blokir-sesudah');
        if (blSesBaru) {
            blSesBaru.name = 'item[' + n + '][blokir_sesudah]';
            blSesBaru.value = '';
        }
        var blDiffBaru = salin.querySelector('.revisi-blokir-diff');
        if (blDiffBaru) blDiffBaru.textContent = '0';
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
        if (comboInBaru) comboInBaru.focus();
        else selBaru.focus();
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

    var detilMap = @json($detilMap);
    function bindCascade(ids, onDone) {
        var els = ids.map(function (id) { return document.getElementById(id); });
        function step(idx) {
            var parentVal = els[idx] ? els[idx].value : '';
            var next = els[idx + 1];
            if (!next) { if (onDone) onDone(); return; }
            Array.from(next.options).forEach(function (opt, i) {
                if (i === 0) return;
                var show = !parentVal || (opt.getAttribute('data-parent') || '') === parentVal;
                opt.hidden = !show;
                if (!show && opt.selected) next.value = '';
            });
            step(idx + 1);
        }
        els.forEach(function (el, idx) {
            if (!el) return;
            el.addEventListener('change', function () { step(idx); });
        });
        step(0);
    }

    function filterAkunByAncestors() {
        saring();
    }

    function populateDetil(row) {
        var roSel = row.querySelector('.ro');
        var detSel = row.querySelector('.detil-select');
        var sebIn = row.querySelector('.sebelum');
        var blSebIn = row.querySelector('.blokir-sebelum');
        var blSesIn = row.querySelector('.blokir-sesudah');
        if (!roSel || !detSel) return;
        var roOpt = roSel.options[roSel.selectedIndex];
        var list = roSel.value && detilMap[roSel.value] ? detilMap[roSel.value] : [];
        detSel.innerHTML = '<option value="">Semua detail (total akun)</option>';
        list.forEach(function (d) {
            var opt = document.createElement('option');
            opt.value = d.id;
            opt.dataset.jumlah = d.jumlah;
            opt.dataset.blokir = d.blokir;
            opt.textContent = d.uraian + ' (' + rupiah(d.jumlah) + ')';
            detSel.appendChild(opt);
        });
        detSel.style.display = list.length > 0 ? 'block' : 'none';
        if (blSebIn && roOpt && roOpt.value) {
            blSebIn.value = rupiah(Number(roOpt.dataset.blokir || 0));
            if (blSesIn && blSesIn.value === '') blSesIn.value = Math.round(Number(roOpt.dataset.blokir || 0)).toLocaleString('id-ID');
        }
    }

    wadah.addEventListener('change', function (e) {
        var row = e.target.closest('.item');
        if (!row) return;
        if (e.target.classList.contains('ro')) {
            populateDetil(row);
        } else if (e.target.classList.contains('detil-select')) {
            var opt = e.target.options[e.target.selectedIndex];
            var sebIn = row.querySelector('.sebelum');
            var blSebIn = row.querySelector('.blokir-sebelum');
            var roSel = row.querySelector('.ro');
            var roOpt = roSel.options[roSel.selectedIndex];
            if (e.target.value) {
                if (sebIn) sebIn.value = rupiah(Number(opt.dataset.jumlah || 0));
                if (blSebIn) blSebIn.value = rupiah(Number(opt.dataset.blokir || 0));
            } else if (roOpt && roOpt.value) {
                if (sebIn) sebIn.value = rupiah(Number(roOpt.dataset.pagu || 0));
                if (blSebIn) blSebIn.value = rupiah(Number(roOpt.dataset.blokir || 0));
            }
        }
    });

    wadah.addEventListener('input', function (e) {
        if (!e.target.classList.contains('blokir-sesudah')) return;
        var row = e.target.closest('.item');
        if (!row) return;
        var diffEl = row.querySelector('.revisi-blokir-diff');
        var blSeb = parseAngka((row.querySelector('.blokir-sebelum') || {}).value);
        var blSes = parseAngka(e.target.value);
        var d = blSes - blSeb;
        if (diffEl) {
            diffEl.style.display = 'block';
            diffEl.style.color = d >= 0 ? 'var(--ok)' : 'var(--err)';
            diffEl.textContent = 'Selisih blokir: ' + (d >= 0 ? '+' : '-') + rupiah(Math.abs(d));
        }
    });

    wadah.querySelectorAll('.item').forEach(populateDetil);

    bindCascade(['rf-program', 'rf-kegiatan', 'rf-kro', 'rf-ro', 'rf-komponen'], filterAkunByAncestors);
    bindCascade(['ab-program', 'ab-kegiatan', 'ab-kro', 'ab-ro', 'ab-komponen', 'ab-parent']);
    bindCascade(['ha-program', 'ha-kegiatan', 'ha-kro', 'ha-ro', 'ha-komponen', 'ha-sub'], function () {
        var deepest = '';
        ['ha-sub', 'ha-komponen', 'ha-ro', 'ha-kro', 'ha-kegiatan', 'ha-program'].some(function (id) {
            var el = document.getElementById(id);
            if (el && el.value) { deepest = el.value; return true; }
            return false;
        });
        var haAkun = document.getElementById('ha-akun');
        if (!haAkun) return;
        Array.from(haAkun.options).forEach(function (opt, idx) {
            if (idx === 0) return;
            var ancs = (opt.getAttribute('data-ancestors') || '').split(',');
            opt.hidden = Boolean(deepest && ancs.indexOf(deepest) === -1);
            if (opt.hidden && opt.selected) haAkun.value = '';
        });
    });

    var btnResetRf = document.getElementById('btnResetFilterRevisi');
    if (btnResetRf) {
        btnResetRf.addEventListener('click', function () {
            rfChain.forEach(function (el) { if (el) el.value = ''; });
            filterAkunByAncestors();
        });
    }
})();
</script>
@endsection
