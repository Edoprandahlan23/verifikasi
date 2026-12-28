@extends('layouts.app')

@section('title', 'Cetak BAST, BAHP, BAP')

@section('content')
@php
    $rupiah = fn ($n) => 'Rp '.number_format((float) $n, 0, ',', '.');
    $activeStatus = (string) request('status', '');
    $tabList = [
        ['', 'Semua', $statusCounts['semua'] ?? 0, ''],
        ['proses', 'Dalam Proses', $statusCounts['proses'] ?? 0, 'info'],
        ['dikembalikan', 'Dikembalikan', $statusCounts['dikembalikan'] ?? 0, 'warn'],
        ['selesai', 'Selesai', $statusCounts['selesai'] ?? 0, 'ok'],
    ];
@endphp

<div class="page-head">
    <div>
        <h2 class="h2">Cetak BAST, BAHP, BAP</h2>
        <p class="muted">Unduh BAHP, BAST, dan BAP / Kuitansi (.docx). Default menampilkan transaksi yang memerlukan dokumen BAST/BAHP/BAP.</p>
    </div>
    @if ($bolehCetak)
        <div class="page-actions">
            <button type="button" class="btn btn-navy" id="btnTambahLsBast">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                <span>Tambah BAST/BAHP/BAP</span>
            </button>
        </div>
    @endif
</div>

<div class="filter-tabs" role="tablist" aria-label="Filter status transaksi">
    @foreach ($tabList as [$val, $label, $cnt, $tone])
        @php
            $params = array_filter([
                'q' => request('q'),
                'status' => $val !== '' ? $val : null,
                'scope' => ($scope ?? 'perlu_bast') === 'semua' ? 'semua' : null,
            ], fn ($v) => $v !== null && $v !== '');
            $isActive = $activeStatus === $val;
        @endphp
        <a href="{{ route('administrasi.index', $params) }}"
           class="filter-tab{{ $isActive ? ' active' : '' }}{{ $tone ? ' tone-'.$tone : '' }}"
           role="tab"
           aria-selected="{{ $isActive ? 'true' : 'false' }}">
            <span>{{ $label }}</span>
            <span class="filter-tab-count">{{ $cnt }}</span>
        </a>
    @endforeach
</div>

<form class="card filters-inline admin-search" method="GET" action="{{ route('administrasi.index') }}">
    @if (request('status'))
        <input type="hidden" name="status" value="{{ request('status') }}">
    @endif
    @if (($scope ?? 'perlu_bast') === 'semua')
        <input type="hidden" name="scope" value="semua">
    @endif
    <input class="in filter-search" type="search" enterkeyhint="search" name="q" value="{{ request('q') }}"
           placeholder="Cari nomor, uraian, paket, atau penyedia" aria-label="Cari transaksi">
    <button class="btn btn-navy" type="submit">Cari</button>
    @if (($scope ?? 'perlu_bast') === 'semua')
        <a class="btn btn-outline" href="{{ route('administrasi.index', array_filter(['status' => request('status'), 'q' => request('q')])) }}">Hanya Perlu BAST</a>
    @else
        <a class="btn btn-outline" href="{{ route('administrasi.index', array_filter(['status' => request('status'), 'q' => request('q'), 'scope' => 'semua'])) }}">Lihat Semua</a>
    @endif
    @if (request('q'))
        <a class="btn btn-outline" href="{{ route('administrasi.index', array_filter(['status' => request('status'), 'scope' => ($scope ?? 'perlu_bast') === 'semua' ? 'semua' : null])) }}">Reset</a>
    @endif
</form>

<div class="card" data-reveal>
    <div class="card-head">
        <div>
            <div class="card-title">Transaksi Pengadaan</div>
            <div class="card-sub" style="margin:0;">Pilih transaksi, lalu klik Cetak Dokumen untuk memilih jenis dokumen.</div>
        </div>
        <span class="badge">{{ $transaksi->total() }} transaksi</span>
    </div>
    <div class="table-wrap">
        <table class="tbl">
            <thead>
                <tr>
                    <th>Transaksi</th>
                    <th>Status</th>
                    <th>Penyedia / Pelaksana</th>
                    <th class="r">Nominal</th>
                    @if ($bolehCetak)
                        <th class="r">Aksi</th>
                    @endif
                </tr>
            </thead>
            <tbody>
                @forelse ($transaksi as $p)
                    @php
                        $penyediaNama = $p->paket?->penyedia?->nama
                            ?: ($p->paket?->nama_penyedia ?: ($p->pelaksana ?: '-'));
                        $paketLabel = $p->paket
                            ? trim(($p->paket->kode_rup ?? '').' — '.$p->paket->nama, ' —')
                            : '-';
                        $terakhir = $p->dokumenAdministrasiTerakhir;
                    @endphp
                    <tr>
                        <td class="cell-primary">
                            <div class="admin-tr-head">
                                <span class="nomor">{{ $p->nomor }}</span>
                                <span class="admin-tr-uraian">{{ $p->uraian }}</span>
                                @if ($p->paket)
                                    <span class="table-sub">{{ $p->paket->kode_rup }} — {{ $p->paket->nama }}</span>
                                @endif
                                @if ($p->realisasiTransaksi->isNotEmpty())
                                    <span class="table-sub">Transaksi: {{ $p->realisasiTransaksi->pluck('nomor_transaksi')->implode(', ') }}</span>
                                @endif
                            </div>
                        </td>
                        <td>@include('pengajuan._status', ['s' => $p->status, 'p' => $p])</td>
                        <td>{{ $penyediaNama }}</td>
                        <td class="r cell-amount">{{ $rupiah($p->nominal) }}</td>
                        @if ($bolehCetak)
                            <td class="r cell-actions" data-label="">
                                <button
                                    type="button"
                                    class="btn btn-navy admin-open admin-print-btn"
                                    data-jenis="BAST"
                                    data-action="{{ route('administrasi.cetak', $p) }}"
                                    data-pengajuan-id="{{ $p->id }}"
                                    data-nomor="{{ $p->nomor }}"
                                    data-uraian="{{ $p->uraian }}"
                                    data-paket="{{ $paketLabel }}"
                                    data-penyedia="{{ $penyediaNama }}"
                                    data-nominal="{{ $rupiah($p->nominal) }}"
                                    data-status="{{ $p->status }}"
                                    data-status-teks="{{ $p->posisiTeks() }}"
                                    data-sps="SPS-{{ $p->id }}/{{ date('Y') }}"
                                    data-nomor-bast="{{ $p->nomor_bast ?: ($p->paket?->nomor_bast ?? '') }}"
                                    data-tanggal-bast="{{ $p->tanggal_bast?->format('Y-m-d') ?: ($p->paket?->tanggal_bast ? \Carbon\Carbon::parse($p->paket->tanggal_bast)->format('Y-m-d') : '') }}"
                                    aria-label="Cetak dokumen administrasi untuk {{ $p->nomor }}"
                                >
                                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                                    <span>Cetak Dokumen</span>
                                </button>
                                <div class="admin-last" title="{{ $terakhir ? $terakhir->nomor_dokumen.' · '.$terakhir->nomor_sps : 'Belum ada dokumen dicetak' }}">
                                    @if ($terakhir)
                                        Terakhir: {{ $terakhir->jenis_dokumen }} · {{ $terakhir->created_at?->format('d/m/Y') }}
                                    @else
                                        Belum dicetak
                                    @endif
                                </div>
                            </td>
                        @endif
                    </tr>
                @empty
                    <tr><td colspan="{{ $bolehCetak ? 5 : 4 }}" class="empty">Belum ada transaksi yang sesuai.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($transaksi->hasPages())
        <div class="pager">
            @if ($transaksi->previousPageUrl())
                <a href="{{ $transaksi->previousPageUrl() }}">‹ Sebelumnya</a>
            @else
                <span class="off">‹ Sebelumnya</span>
            @endif

            <span>Halaman {{ $transaksi->currentPage() }} dari {{ $transaksi->lastPage() }} &middot; {{ $transaksi->total() }} transaksi</span>

            @if ($transaksi->nextPageUrl())
                <a href="{{ $transaksi->nextPageUrl() }}">Berikutnya ›</a>
            @else
                <span class="off">Berikutnya ›</span>
            @endif
        </div>
    @endif
</div>

<details class="card admin-history" data-reveal>
    <summary class="sec-head admin-history-summary">
        <span class="admin-history-title">
            <span class="card-title">Riwayat Cetak Dokumen</span>
            <span class="muted admin-history-sub">{{ $riwayat->count() }} dokumen terakhir yang dicetak beserta nomor dan pencetaknya.</span>
        </span>
        <span class="admin-history-chev" aria-hidden="true">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"/></svg>
        </span>
    </summary>
    <div class="table-wrap">
        <table class="tbl">
            <thead>
                <tr>
                    <th>Waktu Cetak</th>
                    <th>Dokumen</th>
                    <th>Pengajuan</th>
                    <th>Tanggal Dokumen</th>
                    <th>Dicetak Oleh</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($riwayat as $r)
                    <tr>
                        <td>{{ $r->created_at?->format('d/m/Y H:i') ?? '-' }}</td>
                        <td>
                            <strong>{{ $r->jenis_dokumen }}</strong> {{ $r->nomor_dokumen }}
                            <span class="table-sub">{{ $r->labelJenis() }} · SPS {{ $r->nomor_sps }}</span>
                        </td>
                        <td class="nomor">{{ $r->pengajuan?->nomor ?? '-' }}</td>
                        <td>{{ $r->tanggal?->format('d/m/Y') ?? '-' }}</td>
                        <td>{{ $r->pencetak?->name ?? '-' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="empty">Belum ada dokumen yang dicetak.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</details>

@if ($bolehCetak)
@php
    $jenisList = [
        'BAHP' => ['Berita Acara Hasil Pekerjaan', 'Mencatat hasil pemeriksaan pekerjaan (BAHP).'],
        'BAST' => ['Berita Acara Serah Terima', 'Mencatat penyerahan barang/jasa; nomor & tanggal BAST tersimpan ke transaksi.'],
        'BAP' => ['Berita Acara Pembayaran / Kuitansi', 'Hanya setelah transaksi selesai dan SPP, SPM, SP2D lengkap.'],
    ];
@endphp
<div id="adminModal" class="modal-backdrop" style="display:none;" role="dialog" aria-modal="true" aria-labelledby="adminModalTitle">
    <div class="card modal-dialog admin-modal" tabindex="-1">
        <div class="modal-handle" aria-hidden="true"></div>
        <div class="modal-head">
            <div class="admin-modal-heading">
                <div class="card-title" id="adminModalTitle" style="margin:0;">Cetak Dokumen Administrasi</div>
                <div class="muted" id="adminModalSub">—</div>
            </div>
            <button type="button" class="modal-close" id="adminModalClose" aria-label="Tutup">&times;</button>
        </div>
        <div class="modal-body">
            <div class="admin-summary">
                <div class="admin-summary-top">
                    <span class="admin-summary-nomor" id="infoNomor">-</span>
                    <span class="badge" id="infoStatus" hidden></span>
                </div>
                <div class="admin-summary-uraian" id="infoUraian">-</div>
                <div class="admin-summary-meta">
                    <div><span>Paket</span><span id="infoPaket">-</span></div>
                    <div><span>Penyedia / Pelaksana</span><span id="infoPenyedia">-</span></div>
                    <div><span>Nominal</span><strong id="infoNominal">-</strong></div>
                </div>
            </div>
            <div class="note-box admin-warn" id="adminWarn" hidden>
                <strong>Perhatian:</strong> <span id="adminWarnText"></span>
                BAHP/BAST tetap dapat diunduh dengan penanda belum final; BAP/Kuitansi hanya dapat dicetak setelah transaksi selesai.
            </div>
            <form method="POST" id="adminForm" action="{{ route('administrasi.cetak', ['pengajuan' => '__ID__']) }}">
                @csrf
                <input type="hidden" name="pengajuan_id" id="adminPengajuanId" value="{{ old('pengajuan_id') }}">
                <fieldset class="admin-type-fieldset">
                    <legend class="lbl">Jenis Dokumen</legend>
                    <div class="admin-type-grid @error('jenis_dokumen') is-invalid @enderror">
                        @foreach ($jenisList as $jenis => [$judul, $ket])
                            <label class="admin-type-option">
                                <input type="radio" name="jenis_dokumen" value="{{ $jenis }}" @checked(old('jenis_dokumen', 'BAST') === $jenis) required>
                                <span class="admin-type-body">
                                    <span class="admin-type-code">{{ $jenis }}</span>
                                    <span class="admin-type-name">{{ $judul }}</span>
                                    <span class="admin-type-desc">{{ $ket }}</span>
                                </span>
                            </label>
                        @endforeach
                    </div>
                    @error('jenis_dokumen')
                        <div class="admin-field-error">{{ $message }}</div>
                    @enderror
                </fieldset>
                <div class="admin-modal-grid">
                    <div class="field field-full">
                        <label class="lbl" for="adminNomorDokumen">Nomor Dokumen</label>
                        <input class="in @error('nomor_dokumen') is-invalid @enderror" id="adminNomorDokumen" name="nomor_dokumen" type="text" maxlength="100" required placeholder="Contoh: BAST-001/2026" value="{{ old('nomor_dokumen') }}">
                        <span class="admin-field-hint" id="adminNomorHint">Nomor dokumen BAST (terpisah dari Nomor SPS).</span>
                        @error('nomor_dokumen')
                            <div class="admin-field-error">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="field">
                        <label class="lbl" for="adminTanggal">Tanggal Dokumen</label>
                        <input class="in @error('tanggal') is-invalid @enderror" id="adminTanggal" name="tanggal" type="date" required value="{{ old('tanggal', date('Y-m-d')) }}">
                        <span class="admin-field-hint">Boleh tanggal mundur (backdate).</span>
                        @error('tanggal')
                            <div class="admin-field-error">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="field">
                        <label class="lbl" for="adminSps">Nomor SPS</label>
                        <input class="in @error('nomor_sps') is-invalid @enderror" id="adminSps" name="nomor_sps" type="text" maxlength="100" required value="{{ old('nomor_sps') }}">
                        <span class="admin-field-hint">Nomor SPS sesuai transaksi.</span>
                        @error('nomor_sps')
                            <div class="admin-field-error">{{ $message }}</div>
                        @enderror
                    </div>
                </div>
                <div class="modal-foot">
                    <button type="button" class="btn btn-outline" id="adminCancel">Batal</button>
                    <button type="submit" class="btn btn-navy admin-print-btn" id="adminSubmit">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                        <span>Unduh Word (.docx)</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
(function () {
    const modal = document.getElementById('adminModal');
    if (!modal) return;

    const dialog = modal.querySelector('.admin-modal');
    const form = document.getElementById('adminForm');
    const nomorDok = document.getElementById('adminNomorDokumen');
    const nomorHint = document.getElementById('adminNomorHint');
    const tanggal = document.getElementById('adminTanggal');
    const sps = document.getElementById('adminSps');
    const pengajuanId = document.getElementById('adminPengajuanId');
    const warn = document.getElementById('adminWarn');
    const warnText = document.getElementById('adminWarnText');
    const subtitle = document.getElementById('adminModalSub');
    const infoStatus = document.getElementById('infoStatus');
    const today = @json(date('Y-m-d'));

    const validJenis = ['BAHP', 'BAST', 'BAP'];
    const statusLabels = { draft: 'Draft', proses: 'Dalam Proses', dikembalikan: 'Dikembalikan', selesai: 'Selesai' };
    const bolehBast = @json($bolehBast);
    let defaults = { BAHP: '', BAST: '', BAP: '' };
    let defaultsTanggal = { BAHP: today, BAST: today, BAP: today };
    let activeBtn = null;

    function radioFor(j) {
        return form.querySelector('input[name="jenis_dokumen"][value="' + j + '"]');
    }

    function setJenisMeta(j) {
        nomorDok.placeholder = 'Contoh: ' + j + '-001/2026';
        const readonly = j === 'BAST' && !bolehBast;
        nomorDok.readOnly = readonly;
        tanggal.readOnly = readonly;

        if (j === 'BAST') {
            nomorHint.textContent = bolehBast
                ? 'Terisi dari data BAST transaksi — akan disimpan ke data transaksi.'
                : 'Nomor dan tanggal BAST hanya dapat diubah oleh Staf PPK/PPK.';
        } else {
            nomorHint.textContent = 'Nomor dokumen ' + j + ' (terpisah dari Nomor SPS).';
        }
    }

    function applyJenis(j, prefill) {
        setJenisMeta(j);
        if (j === 'BAST' && !bolehBast) {
            const autoBast = defaults.BAST || '';
            const autoTglBast = defaultsTanggal.BAST || today;
            form.dataset.lastAuto = autoBast;
            form.dataset.lastAutoTanggal = autoTglBast;
            nomorDok.value = autoBast;
            tanggal.value = autoTglBast;
            return;
        }
        if (prefill || !nomorDok.value || nomorDok.value === (form.dataset.lastAuto || '')) {
            const auto = defaults[j] || '';
            form.dataset.lastAuto = auto;
            nomorDok.value = auto;
        }
        const autoTgl = defaultsTanggal[j] || today;
        if (prefill || !tanggal.value || tanggal.value === (form.dataset.lastAutoTanggal || '')) {
            tanggal.value = autoTgl;
        }
        form.dataset.lastAutoTanggal = autoTgl;
    }

    function fillInfo(btn) {
        const status = btn.dataset.status || '';
        document.getElementById('infoNomor').textContent = btn.dataset.nomor || '-';
        document.getElementById('infoUraian').textContent = btn.dataset.uraian || '-';
        document.getElementById('infoNominal').textContent = btn.dataset.nominal || '-';
        document.getElementById('infoPaket').textContent = btn.dataset.paket || '-';
        document.getElementById('infoPenyedia').textContent = btn.dataset.penyedia || '-';
        subtitle.textContent = 'Transaksi ' + (btn.dataset.nomor || '-');

        infoStatus.className = 'badge ' + status;
        infoStatus.textContent = statusLabels[status] || status || '-';
        infoStatus.hidden = false;

        if (status !== 'selesai') {
            warn.hidden = false;
            warnText.textContent = (btn.dataset.statusTeks || 'Transaksi belum selesai') + '. BAHP/BAST akan ditandai belum final.';
        } else {
            warn.hidden = true;
            warnText.textContent = '';
        }
    }

    function openModal(btn, old) {
        activeBtn = btn;
        form.setAttribute('action', btn.dataset.action);
        pengajuanId.value = btn.dataset.pengajuanId;
        fillInfo(btn);

        defaults = {
            BAHP: '',
            BAST: btn.dataset.nomorBast || '',
            BAP: '',
        };
        defaultsTanggal = {
            BAHP: today,
            BAST: btn.dataset.tanggalBast || today,
            BAP: today,
        };

        if (old) {
            const j = validJenis.includes(old.jenis) ? old.jenis : 'BAST';
            const radio = radioFor(j);
            if (radio) radio.checked = true;
            setJenisMeta(j);
            form.dataset.lastAuto = defaults[j] || '';
            form.dataset.lastAutoTanggal = '';
            nomorDok.value = old.nomor_dokumen || '';
            tanggal.value = old.tanggal || today;
            sps.value = old.nomor_sps || btn.dataset.sps || '';
        } else {
            const radio = radioFor('BAST');
            if (radio) radio.checked = true;
            tanggal.value = today;
            sps.value = btn.dataset.sps || '';
            applyJenis('BAST', true);
        }

        modal.style.display = 'flex';
        document.body.classList.add('modal-open');
        if (dialog) dialog.focus();
    }

    function closeModal() {
        const trigger = activeBtn;
        modal.style.display = 'none';
        document.body.classList.remove('modal-open');
        activeBtn = null;
        if (trigger && typeof trigger.focus === 'function') trigger.focus();
    }

    document.querySelectorAll('.admin-open').forEach(function (btn) {
        btn.addEventListener('click', function () { openModal(btn); });
    });

    form.querySelectorAll('input[name="jenis_dokumen"]').forEach(function (radio) {
        radio.addEventListener('change', function () {
            if (radio.checked) applyJenis(radio.value, false);
        });
    });

    document.getElementById('adminCancel').addEventListener('click', closeModal);
    document.getElementById('adminModalClose').addEventListener('click', closeModal);
    modal.addEventListener('click', function (e) {
        if (e.target === modal) closeModal();
    });

    document.addEventListener('keydown', function (e) {
        if (modal.style.display !== 'flex') return;

        if (e.key === 'Escape') {
            closeModal();
            return;
        }

        if (e.key === 'Tab') {
            const focusables = Array.from(modal.querySelectorAll(
                'a[href], button:not([disabled]), input:not([disabled]):not([type="hidden"]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])'
            )).filter(function (el) { return el.offsetParent !== null || el.type === 'radio'; });
            if (!focusables.length) return;
            const first = focusables[0];
            const last = focusables[focusables.length - 1];
            if (e.shiftKey && (document.activeElement === first || document.activeElement === dialog)) {
                e.preventDefault();
                last.focus();
            } else if (!e.shiftKey && document.activeElement === last) {
                e.preventDefault();
                first.focus();
            }
        }
    });

    form.addEventListener('submit', function () {
        setTimeout(function () {
            closeModal();
            const submit = document.getElementById('adminSubmit');
            if (submit) submit.classList.remove('is-loading');
        }, 500);
    });

    @if ($errors->any() && old('pengajuan_id'))
        (function () {
            const id = @json((string) old('pengajuan_id'));
            const btn = document.querySelector('.admin-open[data-pengajuan-id="' + id + '"]');
            if (btn) {
                openModal(btn, {
                    jenis: @json(old('jenis_dokumen')),
                    nomor_dokumen: @json(old('nomor_dokumen')),
                    tanggal: @json(old('tanggal')),
                    nomor_sps: @json(old('nomor_sps')),
                });
            }
        })();
    @endif
})();
</script>

<div id="tambahLsBastModal" class="modal-backdrop" style="display:none;" role="dialog" aria-modal="true" aria-labelledby="tambahLsBastTitle">
    <div class="card modal-dialog admin-modal" tabindex="-1">
        <div class="modal-handle" aria-hidden="true"></div>
        <div class="modal-head">
            <div class="admin-modal-heading">
                <div class="card-title" id="tambahLsBastTitle" style="margin:0;">Tambah BAST/BAHP/BAP (LSK / LSNK)</div>
                <div class="muted">Khusus transaksi LS Kontraktual &amp; LS Non Kontraktual yang sebelumnya dijawab TIDAK.</div>
            </div>
            <button type="button" class="modal-close" id="tambahLsBastClose" aria-label="Tutup">&times;</button>
        </div>
        <div class="modal-body">
            @if (($kandidatLsBast ?? collect())->isEmpty())
                <div class="empty" style="padding:20px 12px;">
                    Tidak ada transaksi LS Kontraktual atau LS Non Kontraktual yang berstatus TIDAK memerlukan BAST/BAHP/BAP.
                </div>
                <div class="modal-foot">
                    <button type="button" class="btn btn-outline" id="tambahLsBastCancel">Tutup</button>
                </div>
            @else
                <form method="POST" action="{{ route('administrasi.tambah-bast') }}">
                    @csrf
                    <div class="field">
                        <label class="lbl" for="pilihLsBast">Pilih Transaksi LS Kontraktual / LS Non Kontraktual</label>
                        <select class="in @error('realisasi_id') is-invalid @enderror" id="pilihLsBast" name="realisasi_id" required>
                            <option value="">— Pilih Transaksi —</option>
                            @foreach ($kandidatLsBast as $rt)
                                <option value="{{ $rt->id }}" @selected((string) old('realisasi_id') === (string) $rt->id)>
                                    {{ $rt->nomor_transaksi }} — {{ $rt->nama_transaksi }} ({{ $rt->jenis?->nama }} · {{ $rupiah($rt->nominal) }})@if (!$rt->pengajuan_id) [Belum ada Lembar Verifikasi]@endif
                                </option>
                            @endforeach
                        </select>
                        @error('realisasi_id')
                            <div class="admin-field-error">{{ $message }}</div>
                        @enderror
                        <span class="admin-field-hint">Setelah ditambahkan, transaksi akan aktif di menu Cetak BAST, BAHP, BAP.</span>
                    </div>
                    <div class="modal-foot">
                        <button type="button" class="btn btn-outline" id="tambahLsBastCancel">Batal</button>
                        <button type="submit" class="btn btn-navy">Tambahkan ke Daftar Cetak</button>
                    </div>
                </form>
            @endif
        </div>
    </div>
</div>
<script>
(function () {
    const btn = document.getElementById('btnTambahLsBast');
    const modal = document.getElementById('tambahLsBastModal');
    if (!btn || !modal) return;
    const close = () => { modal.style.display = 'none'; document.body.classList.remove('modal-open'); };
    const open = () => { modal.style.display = 'flex'; document.body.classList.add('modal-open'); };
    btn.addEventListener('click', open);
    const x = document.getElementById('tambahLsBastClose');
    const c = document.getElementById('tambahLsBastCancel');
    if (x) x.addEventListener('click', close);
    if (c) c.addEventListener('click', close);
    modal.addEventListener('click', (e) => { if (e.target === modal) close(); });
    @if ($errors->has('realisasi_id'))
        open();
    @endif
})();
</script>
@endif
@endsection
