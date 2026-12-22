@extends('layouts.app')

@section('title', 'Penyelesaian Pengadaan')

@section('content')
@php
    $rupiah = fn ($n) => 'Rp '.number_format((float) $n, 0, ',', '.');
    $kolomNomor = [
        'nomor_kontrak' => ['No. Kontrak', 'tanggal_kontrak'],
        'nomor_bast' => ['No. BAST', 'tanggal_bast'],
        'nomor_spp' => ['No. SPP', 'tanggal_spp'],
        'nomor_spm' => ['No. SPM', 'tanggal_spm'],
        'nomor_sp2d' => ['No. SP2D', 'tanggal_sp2d'],
    ];
@endphp
<div class="page-head">
    <div>
        <h2 class="h2">Penyelesaian Pengadaan</h2>
        <p class="muted">Pencatatan nomor dan tanggal administratif (Kontrak, BAST, SPP, SPM, SP2D) untuk transaksi yang telah lolos validasi akhir PPSPM. Semua isian opsional; setiap peran hanya dapat mengubah field sesuai kewenangannya.</p>
    </div>
</div>

<form class="card filters-inline admin-search" method="GET" action="{{ route('penyelesaian.index') }}">
    <input class="in filter-search" type="search" enterkeyhint="search" name="q" value="{{ request('q') }}"
           placeholder="Cari nomor, uraian, paket, penyedia, atau nomor administrasi" aria-label="Cari transaksi">
    <button class="btn btn-navy" type="submit">Cari</button>
    @if (request('q'))
        <a class="btn btn-outline" href="{{ route('penyelesaian.index') }}">Reset</a>
    @endif
</form>

<div class="card" data-reveal>
    <div class="card-head">
        <div>
            <div class="card-title">Transaksi Selesai</div>
            <div class="card-sub" style="margin:0;">Hanya transaksi yang telah divalidasi akhir PPSPM yang tampil di sini.</div>
        </div>
        <span class="badge">{{ $transaksi->total() }} transaksi</span>
    </div>
    <div class="table-wrap">
        <table class="tbl">
            <thead>
                <tr>
                    <th>Transaksi</th>
                    <th>Penyedia / Pelaksana</th>
                    <th class="r">Nominal</th>
                    <th>Administrasi</th>
                    <th class="r">Aksi</th>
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
                    @endphp
                    <tr id="trx-{{ $p->id }}">
                        <td class="cell-primary">
                            <div class="admin-tr-head">
                                <span class="nomor">{{ $p->nomor }}</span>
                                <span class="admin-tr-uraian">{{ $p->uraian }}</span>
                                @if ($p->paket)
                                    <span class="table-sub">{{ $paketLabel }}</span>
                                @endif
                            </div>
                        </td>
                        <td>{{ $penyediaNama }}</td>
                        <td class="r cell-amount">{{ $rupiah($p->nominal) }}</td>
                        <td class="cell-stack">
                            <div class="penyelesaian-ringkas">
                                @foreach ($kolomNomor as $field => [$label, $tglField])
                                    <div class="penyelesaian-item">
                                        <span class="penyelesaian-item-label">{{ $label }}</span>
                                        <span class="penyelesaian-item-value{{ $p->$field ? '' : ' is-empty' }}">{{ $p->$field ?: '—' }}</span>
                                        @if ($p->$tglField)
                                            <span class="penyelesaian-item-date">{{ $p->$tglField->format('d/m/Y') }}</span>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                            @if ($p->penyelesaian_diperbarui_pada)
                                <div class="penyelesaian-meta">
                                    Diperbarui {{ $p->penyelesaian_diperbarui_pada->format('d/m/Y H:i') }}
                                    @if ($p->penyelesaianOleh)
                                        oleh {{ $p->penyelesaianOleh->name }}
                                    @endif
                                </div>
                            @endif
                        </td>
                        <td class="r cell-actions" data-label="">
                            <a class="btn btn-outline btn-sm" href="{{ route('penyelesaian.riwayat', $p) }}">Riwayat</a>
                            @if ($p->penyelesaian_final_pada)
                                <span class="badge">Terkunci</span>
                            @elseif ($bolehUbah)
                                <button
                                    type="button"
                                    class="btn btn-navy btn-sm penyelesaian-open"
                                    data-action="{{ route('penyelesaian.simpan', $p) }}"
                                    data-pengajuan-id="{{ $p->id }}"
                                    data-nomor="{{ $p->nomor }}"
                                    data-uraian="{{ $p->uraian }}"
                                    data-paket="{{ $paketLabel }}"
                                    data-penyedia="{{ $penyediaNama }}"
                                    data-nominal="{{ $rupiah($p->nominal) }}"
                                    data-nomor-kontrak="{{ $p->nomor_kontrak }}"
                                    data-tanggal-kontrak="{{ $p->tanggal_kontrak?->format('Y-m-d') }}"
                                    data-nomor-bast="{{ $p->nomor_bast }}"
                                    data-tanggal-bast="{{ $p->tanggal_bast?->format('Y-m-d') }}"
                                    data-nomor-spp="{{ $p->nomor_spp }}"
                                    data-tanggal-spp="{{ $p->tanggal_spp?->format('Y-m-d') }}"
                                    data-nomor-spm="{{ $p->nomor_spm }}"
                                    data-tanggal-spm="{{ $p->tanggal_spm?->format('Y-m-d') }}"
                                    data-nomor-sp2d="{{ $p->nomor_sp2d }}"
                                    data-tanggal-sp2d="{{ $p->tanggal_sp2d?->format('Y-m-d') }}"
                                    aria-label="{{ $p->penyelesaian_diperbarui_pada ? 'Ubah' : 'Catat' }} administrasi untuk {{ $p->nomor }}"
                                >
                                    {{ $p->penyelesaian_diperbarui_pada ? 'Ubah Administrasi' : 'Catat Administrasi' }}
                                </button>
                            @endif
                            @if (! $p->penyelesaian_final_pada && auth()->user()->peran === 'ppspm' && $p->penyelesaian_diperbarui_pada)
                                <form method="POST" action="{{ route('penyelesaian.finalisasi', $p) }}" data-confirm="Finalisasi data penyelesaian {{ $p->nomor }}? Setelah dikunci, data tidak dapat diubah.">
                                    @csrf
                                    <button class="btn btn-danger btn-sm" type="submit">Finalisasi</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="empty">
                            {{ request('q') ? 'Belum ada transaksi yang sesuai.' : 'Belum ada transaksi yang selesai divalidasi PPSPM.' }}
                        </td>
                    </tr>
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

@if ($bolehUbah)
@php
    $formFields = [
        ['nomor_kontrak', 'tanggal_kontrak', 'Nomor Kontrak / SPK', 'Tanggal Kontrak', 'Contoh: SPK-001/2026'],
        ['nomor_bast', 'tanggal_bast', 'Nomor BAST', 'Tanggal BAST', 'Contoh: BAST-001/2026'],
        ['nomor_spp', 'tanggal_spp', 'Nomor SPP', 'Tanggal SPP', 'Contoh: SPP-001/2026'],
        ['nomor_spm', 'tanggal_spm', 'Nomor SPM', 'Tanggal SPM', 'Contoh: SPM-001/2026'],
        ['nomor_sp2d', 'tanggal_sp2d', 'Nomor SP2D', 'Tanggal SP2D', 'Contoh: SP2D-001/2026'],
    ];
    $fieldPenyelesaian = collect($formFields)->flatten()->filter(fn ($v) => str_starts_with($v, 'nomor_') || str_starts_with($v, 'tanggal_'))->values()->all();
@endphp
<div id="penyelesaianModal" class="modal-backdrop" style="display:none;" role="dialog" aria-modal="true" aria-labelledby="penyelesaianModalTitle">
    <div class="card modal-dialog admin-modal" tabindex="-1">
        <div class="modal-handle" aria-hidden="true"></div>
        <div class="modal-head">
            <div class="admin-modal-heading">
                <div class="card-title" id="penyelesaianModalTitle" style="margin:0;">Pencatatan Administrasi</div>
                <div class="muted" id="penyelesaianModalSub">—</div>
            </div>
            <button type="button" class="modal-close" id="penyelesaianModalClose" aria-label="Tutup">&times;</button>
        </div>
        <div class="modal-body">
            <div class="admin-summary">
                <div class="admin-summary-top">
                    <span class="admin-summary-nomor" id="pysNomor">-</span>
                </div>
                <div class="admin-summary-uraian" id="pysUraian">-</div>
                <div class="admin-summary-meta">
                    <div><span>Paket</span><span id="pysPaket">-</span></div>
                    <div><span>Penyedia / Pelaksana</span><span id="pysPenyedia">-</span></div>
                    <div><span>Nominal</span><strong id="pysNominal">-</strong></div>
                </div>
            </div>
            @if ($labelAkses !== '')
                <div class="note-box" style="margin-bottom:12px;">
                    Anda ({{ \App\Support\Peran::label(auth()->user()->peran) }}) dapat mengubah field:
                    <strong>{{ $labelAkses }}</strong>. Field lain hanya dapat diubah oleh peran yang berwenang.
                </div>
            @endif
            <form method="POST" id="penyelesaianForm" action="{{ route('penyelesaian.simpan', ['pengajuan' => '__ID__']) }}">
                @csrf
                <input type="hidden" name="pengajuan_id" id="pysPengajuanId" value="{{ old('pengajuan_id') }}">
                <div class="admin-modal-grid">
                    @foreach ($formFields as [$fNomor, $fTanggal, $lNomor, $lTanggal, $placeholder])
                        @php
                            $bisaNomor = $fieldBoleh[$fNomor] ?? false;
                            $bisaTanggal = $fieldBoleh[$fTanggal] ?? false;
                        @endphp
                        <div class="field">
                            <label class="lbl" for="pys_{{ $fNomor }}">{{ $lNomor }}</label>
                            <input class="in @error($fNomor) is-invalid @enderror" id="pys_{{ $fNomor }}" name="{{ $fNomor }}" type="text" maxlength="100" placeholder="{{ $placeholder }}" value="{{ old($fNomor) }}" @disabled(! $bisaNomor) @if(! $bisaNomor) title="Hanya dapat diubah oleh peran yang berwenang" @endif>
                            @error($fNomor) <div class="admin-field-error">{{ $message }}</div> @enderror
                        </div>
                        <div class="field">
                            <label class="lbl" for="pys_{{ $fTanggal }}">{{ $lTanggal }}</label>
                            <input class="in @error($fTanggal) is-invalid @enderror" id="pys_{{ $fTanggal }}" name="{{ $fTanggal }}" type="date" value="{{ old($fTanggal) }}" @disabled(! $bisaTanggal) @if(! $bisaTanggal) title="Hanya dapat diubah oleh peran yang berwenang" @endif>
                            @error($fTanggal) <div class="admin-field-error">{{ $message }}</div> @enderror
                        </div>
                    @endforeach
                </div>
                <div class="modal-foot">
                    <button type="button" class="btn btn-outline" id="penyelesaianCancel">Batal</button>
                    <button type="submit" class="btn btn-navy" id="penyelesaianSubmit">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
(function () {
    const modal = document.getElementById('penyelesaianModal');
    if (!modal) return;

    const dialog = modal.querySelector('.admin-modal');
    const form = document.getElementById('penyelesaianForm');
    const pengajuanId = document.getElementById('pysPengajuanId');
    const fields = @json($fieldPenyelesaian);
    let activeBtn = null;

    function fieldEl(name) {
        return form.querySelector('[name="' + name + '"]');
    }

    function fillInfo(btn) {
        document.getElementById('pysNomor').textContent = btn.dataset.nomor || '-';
        document.getElementById('pysUraian').textContent = btn.dataset.uraian || '-';
        document.getElementById('pysPaket').textContent = btn.dataset.paket || '-';
        document.getElementById('pysPenyedia').textContent = btn.dataset.penyedia || '-';
        document.getElementById('pysNominal').textContent = btn.dataset.nominal || '-';
        document.getElementById('penyelesaianModalSub').textContent = 'Transaksi ' + (btn.dataset.nomor || '-');
    }

    function setFieldValue(name, value) {
        const el = fieldEl(name);
        if (el) el.value = value || '';
    }

    function openModal(btn, old) {
        activeBtn = btn;
        form.setAttribute('action', btn.dataset.action);
        pengajuanId.value = btn.dataset.pengajuanId;
        fillInfo(btn);
        fields.forEach(function (f) {
            const el = fieldEl(f);
            const camel = f.replace(/_([a-z])/g, function (m, c) { return c.toUpperCase(); });
            if (old && el && !el.disabled && Object.prototype.hasOwnProperty.call(old, f)) {
                setFieldValue(f, old[f]);
            } else {
                setFieldValue(f, btn.dataset[camel] || '');
            }
        });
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

    document.querySelectorAll('.penyelesaian-open').forEach(function (btn) {
        btn.addEventListener('click', function () { openModal(btn); });
    });

    document.getElementById('penyelesaianCancel').addEventListener('click', closeModal);
    document.getElementById('penyelesaianModalClose').addEventListener('click', closeModal);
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
            )).filter(function (el) { return el.offsetParent !== null; });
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
        const submit = document.getElementById('penyelesaianSubmit');
        if (submit) {
            submit.disabled = true;
            submit.textContent = 'Menyimpan…';
        }
    });

    @if ($errors->any() && old('pengajuan_id'))
        (function () {
            const id = @json((string) old('pengajuan_id'));
            const btn = document.querySelector('.penyelesaian-open[data-pengajuan-id="' + id + '"]');
            if (btn) {
                openModal(btn, @json(collect($fieldPenyelesaian)->mapWithKeys(fn ($f) => [$f => old($f)])->all()));
            }
        })();
    @endif
})();
</script>
@endif
@endsection
