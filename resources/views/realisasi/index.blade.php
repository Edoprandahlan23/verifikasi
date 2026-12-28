@extends('layouts.app')

@section('title', 'Realisasi Pengadaan')

@section('content')
@php
    $rupiah = fn ($n) => 'Rp '.number_format((float) $n, 0, ',', '.');
    $dokMap = [];
    foreach ($realisasiRows as $r) {
        $dokMap[$r->id] = [
            'id' => $r->id,
            'nomor' => $r->nomor_transaksi,
            'tanggal' => $r->tanggal_transaksi?->format('d/m/Y') ?? '-',
            'jenis' => $r->jenis?->nama ?? '-',
            'paket' => $r->paket?->nama ?? '-',
            'mak' => $r->paket?->roKro?->kode ?? '-',
            'nama' => $r->nama_transaksi,
            'uraian' => $r->uraian ?: '',
            'nominal_raw' => (float) $r->nominal,
            'nominal' => $rupiah($r->nominal),
            'penyedia' => $r->penyedia?->nama ?? '-',
            'nomor_bukti' => $r->nomor_bukti ?: '',
            'tanggal_bukti' => $r->tanggal_bukti?->format('Y-m-d') ?? '',
            'nota_url' => route('realisasi.nota', $r),
            'update_url' => route('realisasi.update', $r),
            'verif_url' => $r->pengajuan_id ? route('pengajuan.show', $r->pengajuan_id) : null,
            'status' => $r->statusLabel(),
        ];
    }
@endphp

<div class="page-head">
    <div>
        <h2 class="h2">Realisasi Pengadaan</h2>
        <p class="muted">Pencatatan transaksi realisasi pengadaan, penomoran otomatis per jenis, dan cetak Nota Pembayaran PDF.</p>
    </div>
    <button type="button" class="btn btn-gold" onclick="document.getElementById('modal-realisasi').style.display='flex'">+ Tambah Realisasi</button>
</div>

@if (session('nota_url'))
    <div class="note-box" style="display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;">
        <span>Realisasi berhasil disimpan. Nota Pembayaran siap dicetak.</span>
        <a class="btn btn-navy btn-sm" href="{{ session('nota_url') }}" target="_blank">Buka Nota Pembayaran (PDF)</a>
    </div>
@endif

<div class="stats">
    <div class="stat">
        <small>Total Nilai Paket Pengadaan</small>
        <div class="num">{{ $rupiah($totalPaket) }}</div>
        <div class="cap">Pagu seluruh paket</div>
    </div>
    <div class="stat">
        <small>Proses Realisasi</small>
        <div class="num">{{ $rupiah($proses) }}</div>
        <div class="cap">Belum dibayar Bendahara</div>
    </div>
    <div class="stat">
        <small>Total Realisasi Pengadaan</small>
        <div class="num">{{ $rupiah($realisasi) }}</div>
        <div class="cap">Sudah diproses pembayaran Bendahara</div>
    </div>
</div>

<div class="card" data-reveal>
    <div class="table-wrap">
        <table class="tbl">
            <thead>
                <tr>
                    <th>Nomor Transaksi</th>
                    <th>Tanggal Transaksi</th>
                    <th>Jenis Transaksi</th>
                    <th>Nama Transaksi</th>
                    <th>Akun/MAK</th>
                    <th class="r">Nominal</th>
                    <th>Status</th>
                    <th class="c">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($realisasiRows as $r)
                    <tr>
                        <td class="nomor">{{ $r->nomor_transaksi }}</td>
                        <td>{{ $r->tanggal_transaksi?->format('d/m/Y') }}</td>
                        <td>{{ $r->jenis?->nama ?? '-' }}</td>
                        <td>{{ $r->nama_transaksi }}</td>
                        <td>{{ $r->paket?->roKro?->kode ?? '-' }}</td>
                        <td class="r" style="font-variant-numeric:tabular-nums;font-weight:600;">{{ $rupiah($r->nominal) }}</td>
                        <td><span class="badge {{ $r->statusLabel() === 'Selesai' ? 'selesai' : ($r->statusLabel() === 'Dikembalikan' ? 'dikembalikan' : 'proses') }}">{{ $r->statusLabel() }}</span></td>
                        <td class="c">
                            <div class="row-actions">
                                @if ($r->pengajuan_id)
                                    <a class="btn btn-outline btn-sm" href="{{ route('pengajuan.show', $r->pengajuan_id) }}">Detail</a>
                                @endif
                                <button type="button" class="btn btn-navy btn-sm" onclick="bukaModalDok({{ $r->id }})">Dok</button>
                                @if ($r->bolehDihapus())
                                    <form method="POST" action="{{ route('realisasi.destroy', $r) }}" data-confirm="Hapus realisasi {{ $r->nomor_transaksi }}? Nomor urut akan dapat dipakai lagi." style="display:inline;margin:0;">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                @endforelse

                @foreach ($transaksi as $p)
                    <tr>
                        <td class="nomor">{{ $p->nomor }}</td>
                        <td>{{ $p->created_at?->format('d/m/Y') }}</td>
                        <td>{{ $p->jenis?->nama ?? '-' }}</td>
                        <td>{{ \Illuminate\Support\Str::limit($p->uraian, 50) }}</td>
                        <td>{{ $p->paket?->roKro?->kode ?? '-' }}</td>
                        <td class="r" style="font-variant-numeric:tabular-nums;font-weight:600;">{{ $rupiah($p->nominal) }}</td>
                        <td><span class="badge {{ $p->status === 'selesai' ? 'selesai' : ($p->status === 'dikembalikan' ? 'dikembalikan' : 'proses') }}">{{ $p->posisiTeks() }}</span></td>
                        <td class="c">
                            <div class="row-actions">
                                <a class="btn btn-outline btn-sm" href="{{ route('pengajuan.show', $p) }}">Detail</a>
                                <a class="btn btn-navy btn-sm" href="{{ route('realisasi.nota_pengajuan', $p) }}" target="_blank">Nota PDF</a>
                            </div>
                        </td>
                    </tr>
                @endforeach

                @if ($realisasiRows->isEmpty() && $transaksi->isEmpty())
                    <tr><td colspan="8" class="empty">Belum ada transaksi realisasi pengadaan.</td></tr>
                @endif
            </tbody>
        </table>
    </div>
</div>

{{-- Modal Tambah Realisasi --}}
<div id="modal-realisasi" class="modal-backdrop" style="display:{{ $errors->any() ? 'flex' : 'none' }};" onclick="if(event.target===this) this.style.display='none'">
    <div class="card modal-dialog" style="max-width:760px;">
        <div class="modal-handle"></div>
        <div class="modal-head">
            <div>
                <h3 class="card-title">Tambah Realisasi Pengadaan</h3>
                <p class="muted" style="font-size:12.5px;margin:2px 0 0;">Pilih Jenis Pertanggungjawaban terlebih dahulu untuk membentuk Nomor Transaksi otomatis.</p>
            </div>
            <button type="button" class="modal-close" aria-label="Tutup" onclick="document.getElementById('modal-realisasi').style.display='none'">&times;</button>
        </div>

        <form method="POST" action="{{ route('realisasi.store') }}" id="formRealisasi" class="modal-body">
            @csrf
            <div class="form-grid-2">
                <div class="field">
                    <label class="lbl" for="r-jenis">Jenis Pertanggungjawaban</label>
                    <select class="in" id="r-jenis" name="jenis_id" required>
                        <option value="">-- Pilih Jenis --</option>
                        @foreach ($jenisList as $j)
                            <option value="{{ $j->id }}" data-nomor="{{ $j->nomor_berikut }}" data-aturan="{{ $j->aturan_filter_auto }}">{{ $j->nama }} ({{ $j->prefix_auto }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label class="lbl" for="r-nomor">Nomor Transaksi (Otomatis)</label>
                    <input class="in" id="r-nomor" type="text" readonly placeholder="Pilih jenis dahulu..." style="font-weight:700;">
                </div>
            </div>

            <div class="field">
                <label class="lbl" for="r-paket-cari">Cari Paket / RUP (keyword)</label>
                <input class="in" id="r-paket-cari" type="text" placeholder="Ketik kode RUP / nama paket..." style="margin-bottom:6px;">
                <select class="in" id="r-paket" name="paket_id" required>
                    <option value="">-- Pilih Paket / RUP --</option>
                    @foreach ($paketList as $pk)
                        <option value="{{ $pk['id'] }}" data-sisa="{{ $pk['sisa'] }}" data-dikecualikan="{{ $pk['dikecualikan'] ? '1' : '0' }}" data-kode-akun="{{ $pk['kode_akun'] }}" data-text="{{ mb_strtolower($pk['kode_rup'].' '.$pk['nama'].' '.$pk['mak']) }}">
                            {{ $pk['kode_rup'] }} — {{ $pk['nama'] }} (Sisa: {{ $rupiah($pk['sisa']) }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="form-grid-2">
                <div class="field">
                    <label class="lbl" for="r-tanggal">Tanggal Transaksi</label>
                    <input class="in" id="r-tanggal" type="date" name="tanggal_transaksi" value="{{ now()->toDateString() }}" required>
                </div>
                <div class="field">
                    <label class="lbl" for="r-penyedia">Pelaksana / Penyedia</label>
                    <select class="in" id="r-penyedia" name="penyedia_id">
                        <option value="">-- Pilih Penyedia (opsional) --</option>
                        @foreach ($penyediaList as $py)
                            <option value="{{ $py->id }}">{{ $py->nama }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="field">
                <label class="lbl" for="r-nama">Nama Transaksi</label>
                <input class="in" id="r-nama" name="nama_transaksi" maxlength="255" required placeholder="Mis. Pembelian perlengkapan gedung / Pemeliharaan ruang kerja">
            </div>

            <div class="field">
                <label class="lbl" for="r-uraian">Uraian / Deskripsi Transaksi</label>
                <textarea class="in" id="r-uraian" name="uraian" rows="2" maxlength="2000"></textarea>
            </div>

            <div class="field" style="border:1px solid var(--border);border-radius:10px;padding:12px;background:var(--bg-subtle);">
                <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap;margin-bottom:8px;">
                    <label style="display:inline-flex;align-items:center;gap:6px;font-weight:600;font-size:13px;cursor:pointer;">
                        <input type="checkbox" id="r-pakai-hps" name="pakai_hps" value="1">
                        Hitung Rincian HPS
                    </label>
                    <select class="in" id="r-mode-ppn" name="mode_ppn" style="width:auto;min-width:170px;">
                        <option value="include">Sudah Include PPN</option>
                        <option value="tambah_11">+ PPN 11%</option>
                        <option value="none">Tanpa PPN</option>
                    </select>
                </div>
                <div id="r-rincian-wrap" style="margin-bottom:8px;">
                    <div id="r-rincian-rows">
                        <div class="form-grid-2" style="grid-template-columns:1.6fr 70px 75px 120px;gap:6px;margin-bottom:6px;">
                            <input class="in" name="rincian[0][keterangan]" placeholder="Keterangan / Item">
                            <input class="in r-qty" type="number" step="0.01" min="0" name="rincian[0][jumlah]" value="1" placeholder="Jml">
                            <input class="in" name="rincian[0][satuan]" placeholder="Satuan">
                            <input class="in r-tot" type="text" inputmode="numeric" autocomplete="off" name="rincian[0][total]" placeholder="Total (Rp)">
                        </div>
                    </div>
                    <button type="button" class="btn btn-outline btn-sm" id="btnTambahRincian">+ Baris Rincian</button>
                </div>
                <div class="field" style="margin:0;">
                    <label class="lbl" for="r-nominal">Nominal Realisasi (Rp)</label>
                    <input class="in" id="r-nominal" type="text" inputmode="numeric" autocomplete="off" name="nominal" required placeholder="0" style="font-weight:700;">
                    <div class="hint" id="r-ppn-info"></div>
                </div>
            </div>

            <div class="form-grid-2">
                <div class="field">
                    <label class="lbl" for="r-nomor-bukti">Nomor Bukti / Dokumen</label>
                    <input class="in" id="r-nomor-bukti" name="nomor_bukti" maxlength="120" placeholder="Mis. 12/GAP/III/2027">
                </div>
                <div class="field">
                    <label class="lbl" for="r-tgl-bukti">Tanggal Bukti / Dokumen</label>
                    <input class="in" id="r-tgl-bukti" type="date" name="tanggal_bukti">
                </div>
            </div>

            <div class="field" style="border:1px solid var(--border);border-radius:10px;padding:12px;background:#fff8eb;">
                <div style="margin-bottom:8px;">
                    <div style="font-weight:600;font-size:13px;margin-bottom:4px;">1. Apakah transaksi ini memerlukan Lembar verifikasi?</div>
                    <label style="margin-right:16px;cursor:pointer;"><input type="radio" name="perlu_lembar_verifikasi" value="1" class="r-tanya" required> YA</label>
                    <label style="cursor:pointer;"><input type="radio" name="perlu_lembar_verifikasi" value="0" class="r-tanya" required> TIDAK</label>
                </div>
                <div>
                    <div style="font-weight:600;font-size:13px;margin-bottom:4px;">2. Apakah transaksi ini memerlukan dokumen BAHP/BAST/BAP/Kwitansi?</div>
                    <label style="margin-right:16px;cursor:pointer;"><input type="radio" name="perlu_dokumen_bast" value="1" class="r-tanya" required> YA</label>
                    <label style="cursor:pointer;"><input type="radio" name="perlu_dokumen_bast" value="0" class="r-tanya" required> TIDAK</label>
                </div>
            </div>

            <div class="modal-foot" style="padding-top:12px;border-top:1px solid var(--border);margin-top:4px;">
                <button type="button" class="btn btn-outline" onclick="document.getElementById('modal-realisasi').style.display='none'">Batal</button>
                <button type="submit" class="btn btn-navy" id="btnSimpanNota" disabled>Simpan dan Buat Nota</button>
            </div>
        </form>
    </div>
</div>

{{-- Modal Dok (Detail + Edit + Nota PDF) --}}
<div id="modalDokRealisasi" class="modal-backdrop rkakl-modal" role="dialog" aria-modal="true" style="display:none;">
    <div class="modal-dialog card" style="max-width:540px;width:100%;margin:0;">
        <div class="modal-head" style="padding:0 0 10px;display:flex;justify-content:space-between;align-items:center;">
            <h3 class="card-title" style="margin:0;">Dokumen Realisasi</h3>
            <button type="button" class="btn btn-outline btn-sm" onclick="document.getElementById('modalDokRealisasi').style.display='none';">&times;</button>
        </div>
        <div id="dokInfoBox" style="font-size:13px;margin-bottom:12px;"></div>
        <form method="POST" id="formEditDok" action="">
            @csrf @method('PUT')
            <div class="field">
                <label class="lbl" for="ed-nama">Nama Transaksi</label>
                <input class="in" id="ed-nama" name="nama_transaksi" required>
            </div>
            <div class="field">
                <label class="lbl" for="ed-nominal">Nominal (Rp)</label>
                <input class="in rupiah-input" id="ed-nominal" type="text" inputmode="numeric" autocomplete="off" name="nominal" required>
            </div>
            <div class="form-grid-2">
                <div class="field">
                    <label class="lbl" for="ed-bukti">Nomor Bukti</label>
                    <input class="in" id="ed-bukti" name="nomor_bukti">
                </div>
                <div class="field">
                    <label class="lbl" for="ed-tgl-bukti">Tanggal Bukti</label>
                    <input class="in" id="ed-tgl-bukti" type="date" name="tanggal_bukti">
                </div>
            </div>
            <div class="modal-foot" style="display:flex;gap:8px;justify-content:flex-end;flex-wrap:wrap;padding:0;">
                <a id="dokNotaBtn" class="btn btn-gold" href="#" target="_blank">Nota (PDF)</a>
                <button type="submit" class="btn btn-navy">Edit / Simpan</button>
                <button type="button" class="btn btn-outline" onclick="document.getElementById('modalDokRealisasi').style.display='none';">Tutup</button>
            </div>
        </form>
    </div>
</div>

<script>
var dokMap = @json($dokMap);
function bukaModalDok(id) {
    var d = dokMap[id];
    if (!d) return;
    document.getElementById('dokInfoBox').innerHTML =
        '<b>' + d.nomor + '</b> &middot; ' + d.jenis + ' (' + d.status + ')<br>'
        + '<span class="muted">Paket: ' + d.paket + ' | MAK: ' + d.mak + ' | Penyedia: ' + d.penyedia + '</span>';
    document.getElementById('formEditDok').action = d.update_url;
    document.getElementById('ed-nama').value = d.nama;
    document.getElementById('ed-nominal').value = d.nominal_raw ? Math.round(Number(d.nominal_raw)).toLocaleString('id-ID') : '';
    document.getElementById('ed-bukti').value = d.nomor_bukti;
    document.getElementById('ed-tgl-bukti').value = d.tanggal_bukti;
    document.getElementById('dokNotaBtn').href = d.nota_url;
    document.getElementById('modalDokRealisasi').style.display = 'flex';
}
(function () {
    const jSel = document.getElementById('r-jenis');
    const nIn = document.getElementById('r-nomor');
    const pCari = document.getElementById('r-paket-cari');
    const pSel = document.getElementById('r-paket');
    const btnSimpan = document.getElementById('btnSimpanNota');
    const hpsChk = document.getElementById('r-pakai-hps');
    const ppnSel = document.getElementById('r-mode-ppn');
    const nomIn = document.getElementById('r-nominal');
    const ppnInfo = document.getElementById('r-ppn-info');
    const rowsWrap = document.getElementById('r-rincian-rows');
    let rowIdx = 1;

    function filterPaket() {
        const kw = (pCari.value || '').toLowerCase().trim();
        const optJ = jSel.options[jSel.selectedIndex];
        const aturan = optJ ? (optJ.dataset.aturan || 'semua') : 'semua';
        Array.from(pSel.options).forEach(function (o, idx) {
            if (idx === 0) return;
            let ok = !kw || (o.dataset.text || '').indexOf(kw) !== -1;
            const kode = String(o.dataset.kodeAkun || '');
            if (ok && aturan === 'dikecualikan') ok = o.dataset.dikecualikan === '1';
            else if (ok && aturan === 'perjadin') ok = kode.indexOf('524111') === 0 || kode.indexOf('52411') === 0;
            else if (ok && aturan === 'transport_lokal') ok = kode.indexOf('524113') === 0;
            o.hidden = !ok;
        });
    }
    jSel.addEventListener('change', function () {
        const opt = jSel.options[jSel.selectedIndex];
        nIn.value = opt ? (opt.dataset.nomor || '') : '';
        filterPaket();
    });
    pCari.addEventListener('input', filterPaket);

    function parseRibuan(val) {
        const d = String(val || '').replace(/\D/g, '');
        return d ? Number(d) : 0;
    }
    function formatRibuan(n) {
        return n > 0 ? Math.round(n).toLocaleString('id-ID') : '';
    }
    function terapkanFormatInput(el) {
        const d = String(el.value || '').replace(/\D/g, '');
        el.value = d ? Number(d).toLocaleString('id-ID') : '';
    }

    function hitungTotal() {
        let sub = 0;
        rowsWrap.querySelectorAll('.r-tot').forEach(function (el) { sub += parseRibuan(el.value); });
        if (sub > 0) {
            const tambahPpn = hpsChk.checked && ppnSel.value === 'tambah_11';
            const ppn = tambahPpn ? Math.round(sub * 0.11) : 0;
            nomIn.value = formatRibuan(sub + ppn);
            ppnInfo.textContent = tambahPpn ? ('Subtotal: Rp ' + sub.toLocaleString('id-ID') + ' + PPN 11%: Rp ' + ppn.toLocaleString('id-ID')) : '';
        } else {
            ppnInfo.textContent = '';
        }
    }
    rowsWrap.addEventListener('input', function (e) {
        if (e.target && e.target.classList.contains('r-tot')) {
            terapkanFormatInput(e.target);
        }
        hitungTotal();
    });
    nomIn.addEventListener('input', function () {
        terapkanFormatInput(nomIn);
    });
    hpsChk.addEventListener('change', hitungTotal);
    ppnSel.addEventListener('change', hitungTotal);

    document.getElementById('formRealisasi').addEventListener('submit', function () {
        rowsWrap.querySelectorAll('.r-tot').forEach(function (el) {
            const n = parseRibuan(el.value);
            el.value = el.value.trim() === '' ? '' : String(n);
        });
        nomIn.value = String(parseRibuan(nomIn.value));
    });

    document.getElementById('btnTambahRincian').addEventListener('click', function () {
        const div = document.createElement('div');
        div.className = 'form-grid-2';
        div.style.cssText = 'grid-template-columns:1.6fr 70px 75px 120px;gap:6px;margin-bottom:6px;';
        div.innerHTML = '<input class="in" name="rincian[' + rowIdx + '][keterangan]" placeholder="Keterangan / Item">'
            + '<input class="in r-qty" type="number" step="0.01" min="0" name="rincian[' + rowIdx + '][jumlah]" value="1" placeholder="Jml">'
            + '<input class="in" name="rincian[' + rowIdx + '][satuan]" placeholder="Satuan">'
            + '<input class="in r-tot" type="text" inputmode="numeric" autocomplete="off" name="rincian[' + rowIdx + '][total]" placeholder="Total (Rp)">';
        rowsWrap.appendChild(div);
        rowIdx++;
    });

    function cekPertanyaan() {
        const q1 = document.querySelector('input[name="perlu_lembar_verifikasi"]:checked');
        const q2 = document.querySelector('input[name="perlu_dokumen_bast"]:checked');
        btnSimpan.disabled = !(q1 && q2);
    }
    document.querySelectorAll('.r-tanya').forEach(function (r) { r.addEventListener('change', cekPertanyaan); });
})();
</script>
@endsection
