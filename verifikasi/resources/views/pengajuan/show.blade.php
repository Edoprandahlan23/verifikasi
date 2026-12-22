@extends('layouts.app')

@section('title', 'Detail Pengajuan')

@section('content')
@php
    use App\Support\Peran;

    $user = auth()->user();
    $giliran = $pengajuan->giliran($user);
    $selesai = $pengajuan->status === 'selesai';
    $tahap = (int) $pengajuan->tahap;
    $unggah = Peran::bolehUnggah($user->peran);
    $rupiah = fn ($n) => 'Rp '.number_format((float) $n, 0, ',', '.');
    $labelTahap = fn ($t) => $t >= 5 ? 'Selesai' : Peran::labelTahap((int) $t);

    $hasilBadge = ['belum' => 'Belum', 'ada' => 'Ada', 'tidak_ada' => 'Tidak ada', 'na' => 'Tidak berlaku'];
    $hasilPilih = ['belum' => 'Belum diperiksa', 'ada' => 'Ada', 'tidak_ada' => 'Tidak ada', 'na' => 'Tidak berlaku'];
    $labelPeran = ['staf_ppk' => 'Staf PPK', 'ppk' => 'PPK', 'bendahara' => 'Bendahara (BPP)', 'ppspm' => 'PPSPM'];

    if ($tahap === 1) {
        $labelSetuju = 'Kirim ke '.Peran::labelTahap(2);
    } elseif ($tahap < 4) {
        $labelSetuju = 'Setujui & teruskan ke '.Peran::labelTahap($tahap + 1);
    } else {
        $labelSetuju = 'Setujui & selesaikan';
    }
@endphp

<div class="page-head">
    <div>
        <h2 class="h2">{{ $pengajuan->nomor }}</h2>
        <p class="muted">{{ $pengajuan->jenis->nama ?? '-' }}</p>
    </div>
    <a class="btn btn-outline" href="{{ route('pengajuan.index') }}">← Kembali ke daftar</a>
</div>

{{-- Ringkasan --}}
<div class="card" data-reveal>
    <div class="sec-head">
        <div class="card-title" style="margin:0">Ringkasan</div>
        @include('pengajuan._status', ['s' => $pengajuan->status])
    </div>
    <p style="margin:6px 0 0">{{ $pengajuan->uraian }}</p>

    <div class="meta">
        <div><small>Nominal</small><b>{{ $rupiah($pengajuan->nominal) }}</b></div>
        <div><small>MAK / Kode</small><b>{{ $pengajuan->mak ?: '-' }}</b></div>
        <div><small>Pelaksana</small><b>{{ $pengajuan->pelaksana ?: '-' }}</b></div>
        @if ($pengajuan->paket)
            <div><small>Paket Pengadaan</small><b>{{ $pengajuan->paket->nama }}</b></div>
        @endif
        <div><small>Posisi saat ini</small><b>{{ $selesai ? 'Selesai' : Peran::labelTahap($tahap) }}</b></div>
        <div><small>Dibuat oleh</small><b>{{ $pengajuan->pembuat->name ?? '-' }}</b></div>
        <div><small>Tanggal dibuat</small><b>{{ $pengajuan->created_at?->locale('id')->translatedFormat('d F Y, H:i') }}</b></div>
    </div>
</div>

{{-- Tahapan --}}
<div class="card" data-reveal>
    <div class="card-title">Tahapan Verifikasi</div>
    <div class="steps">
        @foreach ([1, 2, 3, 4] as $t)
            @php
                $kelas = ($selesai || $t < $tahap) ? 'done' : ($t === $tahap ? 'now' : '');
            @endphp
            <div class="step {{ $kelas }}">
                <div class="dot">{{ $kelas === 'done' ? '✓' : $t }}</div>
                <span>{{ Peran::labelTahap($t) }}</span>
            </div>
        @endforeach
    </div>
</div>

{{-- Unduh --}}
@if (count($lembar) > 0)
    <div class="card" data-reveal>
        <div class="card-title">Unduh Lembar Verifikasi</div>
        <p class="card-sub">Format cetak Word dan Excel, terisi sesuai hasil verifikasi saat ini.</p>
        <div class="dl">
            <a class="btn btn-navy" href="{{ route('pengajuan.unduh.xlsx', $pengajuan) }}">⬇ Excel (PPK + PPSPM)</a>
            @foreach ($lembar as $set => $_)
                <a class="btn btn-outline" href="{{ route('pengajuan.unduh.docx', [$pengajuan, $set]) }}">⬇ Word · {{ Peran::LABEL_SET[$set] }}</a>
            @endforeach
        </div>
    </div>
@endif

{{-- Satu form untuk semua: centang/silang, unggah, catatan, lalu keputusan --}}
@if ($giliran)
    <form method="POST" action="{{ route('pengajuan.proses', $pengajuan) }}" enctype="multipart/form-data" id="formProses">
        @csrf

        <div class="note-box">
            @if ($unggah)
                Giliran Anda. Pilih hasil tiap dokumen dan unggah buktinya (PDF/JPG/PNG, maks. 5 MB), lalu kirim.
            @else
                Giliran Anda. Beri centang ✓ bila dokumen diterima, atau silang ✗ bila ditolak. Anda tidak mengunggah berkas.
            @endif
        </div>
@endif

@foreach ($lembar as $set => $dokumen)
    @php
        [$up, $ap] = Peran::PASANGAN[$set];
        $editUp = $giliran && $user->peran === $up;
        $editAp = $giliran && $user->peran === $ap;
        $diterima = $dokumen->filter(fn ($d) => optional($d['rows']->get($ap))->hasil === 'ada')->count();
        $terbuka = match (true) {
            in_array($user->peran, ['staf_ppk', 'ppk'], true) => $set === 'ppk',
            in_array($user->peran, ['bendahara', 'ppspm'], true) => $set === 'ppspm',
            default => true,
        };
    @endphp

    <style>
        details.card > summary::-webkit-details-marker { display: none; }
        details.card .chev { transition: transform .2s ease; flex-shrink: 0; }
        details.card[open] > summary .chev { transform: rotate(180deg); }
    </style>

    <details class="card" {{ $terbuka ? 'open' : '' }}>
        <summary class="sec-head" style="cursor:pointer; user-select:none; list-style:none;">
            <div>
                <div class="card-title" style="margin:0; display:flex; align-items:center; gap:8px;">
                    {{ Peran::LABEL_SET[$set] }}
                    <svg class="chev" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"/></svg>
                </div>
                <div class="peran-flow">{{ $labelPeran[$up] }} mengunggah bukti → {{ $labelPeran[$ap] }} memberi centang / silang</div>
            </div>
            <span class="prog">{{ $diterima }} dari {{ $dokumen->count() }} dokumen diterima {{ $labelPeran[$ap] }}</span>
        </summary>

        <div class="table-wrap">
            <table class="tbl tbl-checklist">
                <thead>
                    <tr>
                        <th style="width:56px">No</th>
                        <th>Kelengkapan Dokumen</th>
                        <th style="min-width:{{ $editUp ? '240px' : '180px' }}">{{ $labelPeran[$up] }}</th>
                        <th class="c" style="width:{{ $editAp ? '120px' : '90px' }}">{{ $labelPeran[$ap] }}</th>
                        <th style="min-width:190px">Keterangan</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($dokumen as $d)
                        @php
                            $rU = $d['rows']->get($up);
                            $rA = $d['rows']->get($ap);
                            $t = $d['template'];
                            $rEdit = $editUp ? $rU : ($editAp ? $rA : null);
                            $rLain = $editUp ? $rA : ($editAp ? $rU : null);
                        @endphp
                        <tr>
                            <td class="cell-num">{{ $loop->iteration }}</td>
                            <td class="cell-doc-title" data-num="{{ $loop->iteration }}">
                                {{ $t->dokumen->nama ?? '-' }}
                                @if (! $t->wajib)
                                    <span class="badge na">opsional</span>
                                @endif
                            </td>

                            {{-- Pengunggah: Staf PPK / Bendahara --}}
                            <td class="cell-stack">
                                @if (! $rU)
                                    -
                                @elseif ($editUp || ($giliran && $user->peran === 'bendahara' && $set === 'ppk' && empty($rU->file_path)))
                                    <input id="file-{{ $rU->id }}" type="file" name="file[{{ $rU->id }}]" accept=".pdf,.jpg,.jpeg,.png" style="display:none" onchange="tampilkanFileDipilih(this, {{ $rU->id }})">
                                    @if ($rU->file_path)
                                        <div style="display:flex; align-items:center; gap:6px; flex-wrap:wrap;">
                                            <span class="badge ada" id="status-file-{{ $rU->id }}">Terunggah</span>
                                            <a class="btn btn-outline btn-sm" href="{{ route('pengajuan.bukti', [$pengajuan, $rU]) }}" target="_blank" rel="noopener">Lihat</a>
                                            <label for="file-{{ $rU->id }}" class="btn btn-outline btn-sm" style="cursor:pointer; margin:0;">Ganti</label>
                                        </div>
                                    @else
                                        <div id="wrap-file-{{ $rU->id }}" data-belum-nama="{{ $t->dokumen->nama ?? '-' }}" style="display:flex; align-items:center; gap:6px; flex-wrap:wrap;">
                                            <span class="badge ada" id="status-file-{{ $rU->id }}" style="display:none;"></span>
                                            <label for="file-{{ $rU->id }}" class="btn btn-outline btn-sm" id="lbl-file-{{ $rU->id }}" style="cursor:pointer; margin:0;">⬆ Unggah Bukti</label>
                                        </div>
                                    @endif
                                @else
                                    <span class="badge {{ $rU->hasil }}">{{ $hasilBadge[$rU->hasil] ?? $rU->hasil }}</span>
                                    @if ($rU->file_path)
                                        <div><a class="file-link" href="{{ route('pengajuan.bukti', [$pengajuan, $rU]) }}" target="_blank" rel="noopener">Lihat bukti</a></div>
                                    @endif
                                @endif
                            </td>

                            {{-- Penyetuju: PPK / PPSPM, centang atau silang --}}
                            <td class="c cell-tick">
                                @if (! $rA)
                                    -
                                @elseif ($editAp)
                                    <span class="tick tick-mobile-full">
                                        <input type="radio" id="ok{{ $rA->id }}" name="hasil[{{ $rA->id }}]" value="ada" @checked(old('hasil.'.$rA->id, $rA->hasil) === 'ada')>
                                        <label for="ok{{ $rA->id }}" class="t-ok" title="Diterima"><span>✓</span><em class="tick-txt">Terima</em></label>
                                        <input type="radio" id="no{{ $rA->id }}" name="hasil[{{ $rA->id }}]" value="tidak_ada" @checked(old('hasil.'.$rA->id, $rA->hasil) === 'tidak_ada')>
                                        <label for="no{{ $rA->id }}" class="t-no" title="Ditolak / dikembalikan"><span>✗</span><em class="tick-txt">Tolak</em></label>
                                    </span>
                                @elseif ($rA->hasil === 'ada')
                                    <span class="mark ok" title="Diterima">✓</span>
                                @elseif ($rA->hasil === 'tidak_ada')
                                    <span class="mark no" title="Ditolak">✗</span>
                                @else
                                    <span class="mark none" title="Belum diperiksa">–</span>
                                @endif
                            </td>

                            {{-- Keterangan --}}
                            <td class="cell-stack">
                                @if ($rEdit)
                                    <input class="in sm" type="text" name="catatan[{{ $rEdit->id }}]" value="{{ old('catatan.'.$rEdit->id, $rEdit->catatan) }}" maxlength="500" placeholder="Catatan (opsional)">
                                    @if ($rLain && $rLain->catatan)
                                        <span class="sub-note"><b>{{ $labelPeran[$rLain->peran] ?? $rLain->peran }}:</b> {{ $rLain->catatan }}</span>
                                    @endif
                                @else
                                    @php $adaCatatan = false; @endphp
                                    @foreach ([$rU, $rA] as $r)
                                        @if ($r && $r->catatan)
                                            @php $adaCatatan = true; @endphp
                                            <span class="sub-note" style="margin-top:0"><b>{{ $labelPeran[$r->peran] ?? $r->peran }}:</b> {{ $r->catatan }}</span>
                                        @endif
                                    @endforeach
                                    @unless ($adaCatatan)
                                        -
                                    @endunless
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </details>
@endforeach

{{-- Keputusan (di dalam form yang sama) --}}
@if ($giliran)
        <div class="card" data-reveal>
            <div class="card-title">Keputusan {{ Peran::label($user->peran) }}</div>
            <p class="card-sub">
                Centang, silang, bukti, dan catatan di atas ikut tersimpan saat Anda mengambil keputusan.
                @if ($tahap > 1)
                    Pilih <b>Kembalikan</b> bila ada dokumen yang ditolak (alasan wajib diisi).
                @endif
            </p>

            @if ($tahap > 1)
                <div class="field">
                    <label class="lbl" for="alasan">Alasan / catatan</label>
                    <textarea class="in @error('alasan') is-invalid @enderror" id="alasan" name="alasan" rows="3" maxlength="1000" placeholder="Wajib diisi bila dikembalikan" aria-describedby="alasanError">{{ old('alasan') }}</textarea>
                    @error('alasan') <div class="field-error" id="alasanError">{{ $message }}</div> @enderror
                </div>
            @endif

            @php
                $ppspmBolehSetuju = $user->peran !== 'ppspm'
                    || $pengajuan->checklist()->whereIn('peran', ['staf_ppk', 'bendahara'])->whereNull('file_path')->doesntExist();
            @endphp

            <div class="decide" style="margin-top:0">
                @if (Peran::bolehUnggah($user->peran))
                    <button class="btn btn-outline" type="submit" formaction="{{ route('pengajuan.checklist', $pengajuan) }}">Simpan saja</button>
                @endif
                @if ($ppspmBolehSetuju)
                    <button class="btn btn-gold" type="submit" name="keputusan" value="setuju" id="btnSetuju" onclick="return konfirmasiDokumenKosong(event);">{{ $labelSetuju }}</button>
                @endif
                @if ($tahap > 1)
                    <button class="btn btn-danger" type="submit" name="keputusan" value="tolak" id="btnTolak">Kembalikan ke {{ Peran::labelTahap($tahap - 1) }}</button>
                @endif
            </div>
        </div>

        {{-- Sticky Action Bar Verifikasi (Desktop & Mobile) --}}
        <div class="sticky-action-bar" id="stickyActionBar">
            <div class="sticky-action-inner">
                <div class="sticky-action-meta">
                    <b>{{ $pengajuan->nomor }}</b>
                    <span id="stickyProgressText">Giliran {{ Peran::label($user->peran) }}</span>
                    <span class="sticky-dirty" id="dirtyIndicator" hidden>Belum disimpan</span>
                </div>
                <div class="sticky-action-btns">
                    <button class="btn btn-outline btn-sm" type="submit" formaction="{{ route('pengajuan.checklist', $pengajuan) }}">Simpan</button>
                    @if ($tahap > 1)
                        <button class="btn btn-danger btn-sm" type="button" id="stickyBtnTolak">Kembalikan</button>
                    @endif
                    @if ($ppspmBolehSetuju)
                        <button class="btn btn-gold btn-sm" type="button" id="stickyBtnSetuju">{{ $labelSetuju }}</button>
                    @endif
                </div>
            </div>
        </div>
    </form>
@elseif ($selesai)
    <div class="flash ok">Pengajuan ini sudah selesai diverifikasi.</div>
    @if (Peran::bolehLihatPengajuan($user->peran))
        <div class="card card-muted">
            <div class="card-title">Penyelesaian Administrasi</div>
            <p class="card-sub">Catat nomor dan tanggal Kontrak, BAST, SPP, SPM, dan SP2D untuk transaksi ini melalui menu Penyelesaian.</p>
            <div class="dl">
                <a class="btn btn-navy" href="{{ route('penyelesaian.index', ['q' => $pengajuan->nomor]) }}">Buka Penyelesaian</a>
            </div>
        </div>
    @endif
@else
    <div class="card card-muted">
        <div class="card-sub">Sekarang giliran <b>{{ Peran::labelTahap($tahap) }}</b>. Anda tidak dapat mengambil keputusan pada tahap ini.</div>
    </div>
@endif

{{-- Riwayat (Collapsible) --}}
<details class="card">
    <summary class="card-title" style="cursor:pointer; user-select:none; list-style:none; display:flex; align-items:center; gap:8px;">
        Riwayat Verifikasi
        <svg class="chev" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"/></svg>
    </summary>
    <p class="card-sub" style="margin-top:8px;">Catatan permanen setiap keputusan (tidak dapat diubah).</p>

    <div class="table-wrap">
        <table class="tbl">
            <thead>
                <tr>
                    <th>Waktu</th>
                    <th>Perpindahan</th>
                    <th>Peran</th>
                    <th>Keputusan</th>
                    <th>Alasan</th>
                    <th>Oleh</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($pengajuan->riwayat as $r)
                    <tr>
                        <td style="white-space:nowrap">{{ $r->created_at?->format('d/m/Y H:i') }}</td>
                        <td>{{ $labelTahap($r->dari_tahap) }} → {{ $labelTahap($r->ke_tahap) }}</td>
                        <td>{{ Peran::label($r->peran) }}</td>
                        <td><span class="badge {{ $r->keputusan }}">{{ $r->keputusan === 'setuju' ? 'Disetujui' : 'Dikembalikan' }}</span></td>
                        <td>{{ $r->alasan ?: '-' }}</td>
                        <td>{{ $r->pelaku->name ?? '-' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="empty">Belum ada riwayat.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</details>
@endsection

<div id="modal-konfirmasi-kosong" class="modal-backdrop" style="display:none;" onclick="if(event.target===this) this.style.display='none'">
    <div class="card modal-dialog modal-dialog-sm">
        <div class="modal-handle" aria-hidden="true"></div>
        <div class="modal-head">
            <div class="card-title" style="margin:0;">Konfirmasi Dokumen Belum Lengkap</div>
            <button type="button" class="modal-close" onclick="document.getElementById('modal-konfirmasi-kosong').style.display='none'" aria-label="Tutup">&times;</button>
        </div>
        <div class="modal-body">
            <p class="muted" style="margin:0 0 12px;">Dokumen berikut masih belum diunggah. Apakah Anda yakin ingin meneruskan?</p>
            <ul id="list-dokumen-kosong" style="margin:0 0 16px; padding-left:20px; max-height:200px; overflow-y:auto; color:#0f172a; font-size:.92rem; line-height:1.6;"></ul>
            <div class="modal-foot">
                <button type="button" class="btn btn-outline" onclick="document.getElementById('modal-konfirmasi-kosong').style.display='none'">Batal</button>
                <button type="button" class="btn btn-gold" id="btnKonfirmasiLanjut">Ya, Teruskan</button>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
    function tampilkanFileDipilih(input, id) {
        if (!input.files || !input.files[0]) return;
        var nama = input.files[0].name;
        var badge = document.getElementById('status-file-' + id);
        var wrap = document.getElementById('wrap-file-' + id);
        var lbl = document.getElementById('lbl-file-' + id);
        if (badge) {
            badge.textContent = '✓ ' + (nama.length > 22 ? nama.slice(0, 20) + '…' : nama);
            badge.style.display = 'inline-flex';
        }
        if (wrap) wrap.removeAttribute('data-belum-nama');
        if (lbl) lbl.textContent = 'Ganti';
    }

    var lanjutSubmit = false;
    function konfirmasiDokumenKosong(e) {
        if (lanjutSubmit) return true;
        var items = document.querySelectorAll('[data-belum-nama]');
        var list = document.getElementById('list-dokumen-kosong');
        if (items.length > 0 && list) {
            e.preventDefault();
            list.innerHTML = '';
            items.forEach(function (el) {
                var li = document.createElement('li');
                li.textContent = el.getAttribute('data-belum-nama');
                list.appendChild(li);
            });
            document.getElementById('modal-konfirmasi-kosong').style.display = 'flex';
            return false;
        }
        return true;
    }

    var btnKonfirmasiLanjut = document.getElementById('btnKonfirmasiLanjut');
    if (btnKonfirmasiLanjut) {
        btnKonfirmasiLanjut.addEventListener('click', function () {
            lanjutSubmit = true;
            document.getElementById('modal-konfirmasi-kosong').style.display = 'none';
            document.getElementById('btnSetuju').click();
        });
    }

    var btnTolak = document.getElementById('btnTolak');
    if (btnTolak) {
        btnTolak.addEventListener('click', function (e) {
            var a = document.getElementById('alasan');
            if (!a.value.trim()) {
                e.preventDefault();
                if (window.ifpasToast) {
                    window.ifpasToast('Alasan pengembalian wajib diisi terlebih dahulu.', 'err');
                }
                a.scrollIntoView({ behavior: 'smooth', block: 'center' });
                setTimeout(function () { a.focus(); }, 250);
            }
        });
    }

    // Sticky Action Bar wiring & live checklist counter
    (function () {
        var stickySetuju = document.getElementById('stickyBtnSetuju');
        var stickyTolak = document.getElementById('stickyBtnTolak');
        var realSetuju = document.getElementById('btnSetuju');
        var realTolak = document.getElementById('btnTolak');
        var progEl = document.getElementById('stickyProgressText');

        if (stickySetuju && realSetuju) {
            stickySetuju.addEventListener('click', function () { realSetuju.click(); });
        }
        if (stickyTolak && realTolak) {
            stickyTolak.addEventListener('click', function () { realTolak.click(); });
        }

        function updateStickyProg() {
            if (!progEl) return;
            var radios = document.querySelectorAll('.tick input[type="radio"]');
            if (!radios.length) return;
            var names = new Set();
            var okCount = 0;
            var noCount = 0;
            radios.forEach(function (r) {
                names.add(r.name);
                if (r.checked && r.value === 'ada') okCount++;
                if (r.checked && r.value === 'tidak_ada') noCount++;
            });
            var total = names.size;
            progEl.textContent = okCount + '/' + total + ' diterima' + (noCount > 0 ? ' · ' + noCount + ' ditolak' : '');
        }
        document.addEventListener('change', function (e) {
            if (e.target && e.target.matches('.tick input[type="radio"]')) updateStickyProg();
        });
        updateStickyProg();
    })();

    // Proteksi perubahan belum disimpan pada form verifikasi
    (function () {
        var form = document.getElementById('formProses');
        if (!form) return;
        var dirty = false;
        var submitting = false;
        var ind = document.getElementById('dirtyIndicator');

        function tandaiBerubah() {
            if (submitting || dirty) return;
            dirty = true;
            form.setAttribute('data-dirty', '1');
            if (ind) ind.hidden = false;
        }

        form.addEventListener('input', tandaiBerubah);
        form.addEventListener('change', tandaiBerubah);
        form.addEventListener('submit', function () {
            submitting = true;
            dirty = false;
            form.removeAttribute('data-dirty');
            if (ind) ind.hidden = true;
        });

        window.addEventListener('beforeunload', function (e) {
            if (dirty && !submitting) {
                e.preventDefault();
                e.returnValue = '';
                return '';
            }
        });
    })();
</script>
@endpush
