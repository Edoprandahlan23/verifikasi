@extends('layouts.app')

@section('title', 'Realisasi Pengadaan')

@section('content')
@php $rupiah = fn ($n) => 'Rp '.number_format((float) $n, 0, ',', '.'); @endphp
<div class="page-head">
    <div>
        <h2 class="h2">Realisasi Pengadaan</h2>
        <p class="muted">Setiap realisasi otomatis menjadi pengajuan pada Lembar Verifikasi dan mengikuti tahapannya.</p>
    </div>
    <button type="button" class="btn btn-gold" onclick="document.getElementById('modal-realisasi').style.display='flex'">+ Tambah Realisasi Pengadaan</button>
</div>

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

<div id="modal-realisasi" class="modal-backdrop" style="display:{{ $errors->any() ? 'flex' : 'none' }};" onclick="if(event.target===this) this.style.display='none'">
<div class="card modal-dialog modal-dialog-lg">
    <div class="modal-handle" aria-hidden="true"></div>
    <div class="modal-head">
        <div>
            <div class="card-title" style="margin:0;">Input Realisasi Pengadaan</div>
            <p class="card-sub" style="margin:2px 0 0;">Pilih paket RUP dan lengkapi detail transaksi realisasi.</p>
        </div>
        <button type="button" class="modal-close" onclick="document.getElementById('modal-realisasi').style.display='none'" title="Tutup" aria-label="Tutup">&times;</button>
    </div>
    <div class="modal-split">
        <form method="POST" action="{{ route('pengajuan.store') }}" class="modal-split-main">
            @csrf
            @include('partials.form-errors', ['modal' => true])
            <div class="field">
                <label class="lbl" for="paket_id">Paket RUP</label>
                <select class="in @error('paket_id') is-invalid @enderror" id="paket_id" name="paket_id" required>
                    <option value="">-- Pilih Paket RUP --</option>
                    @foreach ($paketList as $pk)
                        <option value="{{ $pk['id'] }}"
                            data-pagu="{{ $pk['pagu'] }}"
                            data-terpakai="{{ $pk['terpakai'] }}"
                            data-sisa="{{ $pk['sisa'] }}"
                            data-mak="{{ $pk['mak'] }}"
                            @selected((string) old('paket_id') === (string) $pk['id'])>
                            {{ $pk['kode_rup'] }} — {{ $pk['nama'] }} ({{ $pk['mak'] }})
                        </option>
                    @endforeach
                </select>
                @error('paket_id') <div class="field-error">{{ $message }}</div> @enderror
            </div>

            <div class="form-grid-2">
                <div class="field">
                    <label class="lbl" for="jenis_id">Jenis Pertanggungjawaban</label>
                    <select class="in @error('jenis_id') is-invalid @enderror" id="jenis_id" name="jenis_id" required>
                        <option value="">-- Pilih Jenis --</option>
                        @foreach ($jenisList as $j)
                            <option value="{{ $j->id }}" @selected((string) old('jenis_id') === (string) $j->id)>{{ $j->nama }}</option>
                        @endforeach
                    </select>
                    @error('jenis_id') <div class="field-error">{{ $message }}</div> @enderror
                </div>
                <div class="field">
                    <label class="lbl" for="nomor">Nomor Pengajuan</label>
                    <input class="in @error('nomor') is-invalid @enderror" id="nomor" name="nomor" value="{{ old('nomor') }}" maxlength="80" required placeholder="Contoh: LS-100">
                    @error('nomor') <div class="field-error">{{ $message }}</div> @enderror
                </div>
            </div>

            <div class="field">
                <label class="lbl" for="uraian">Nama Transaksi</label>
                <input class="in @error('uraian') is-invalid @enderror" id="uraian" name="uraian" value="{{ old('uraian') }}" maxlength="255" required placeholder="Contoh: Pembayaran WiFi bulan Januari">
                @error('uraian') <div class="field-error">{{ $message }}</div> @enderror
            </div>

            <details class="hps-box">
                <summary class="hps-summary">
                    + Hitung Rincian HPS (<span id="hps-format-label">Pilih Paket RUP</span>)
                </summary>
                <div class="hps-body">
                    <div id="hps-rows" class="hps-rows"></div>
                    <div class="hps-controls">
                        <div class="hps-controls-group">
                            <button type="button" class="btn btn-outline btn-sm" id="btn-hps-add">+ Baris</button>
                            <select class="in sm" id="hps-ppn">
                                <option value="include">Sudah Include PPN</option>
                                <option value="exclude">+ PPN 11%</option>
                            </select>
                        </div>
                        <div class="hps-controls-group">
                            <span class="hps-total">Total HPS: <b id="hps-total">Rp 0</b></span>
                            <button type="button" class="btn btn-navy btn-sm" id="btn-hps-pakai">Pakai ke Nominal</button>
                        </div>
                    </div>
                </div>
            </details>

            <div class="form-grid-2">
                <div class="field">
                    <label class="lbl" for="nominal">Nominal Realisasi (Rp)</label>
                    <input class="in rupiah-input @error('nominal') is-invalid @enderror" id="nominal" type="text" inputmode="numeric" name="nominal" value="{{ old('nominal') ? number_format((float) old('nominal'), 0, ',', '.') : '' }}" required placeholder="Contoh: 1.500.000">
                    @error('nominal') <div class="field-error">{{ $message }}</div> @enderror
                </div>
                <div class="field">
                    <label class="lbl" for="pelaksana">Pelaksana / Penyedia</label>
                    <input class="in @error('pelaksana') is-invalid @enderror" id="pelaksana" name="pelaksana" list="penyedia-datalist" value="{{ old('pelaksana') }}" maxlength="150" placeholder="Cari dari Master Penyedia…">
                    @error('pelaksana') <div class="field-error">{{ $message }}</div> @enderror
                    <datalist id="penyedia-datalist">
                        @foreach ($penyediaList as $pen)
                            <option value="{{ $pen->nama }}"></option>
                        @endforeach
                    </datalist>
                </div>
            </div>

            <input type="hidden" id="mak_input" name="mak" value="{{ old('mak') }}">
            <button class="btn btn-navy btn-block" type="submit">Simpan &amp; Buat Lembar Verifikasi</button>
        </form>
        <div class="modal-split-aside">
            <div>
                <div class="card-title">Sisa Pagu / Anggaran</div>
                <p class="card-sub">Otomatis terhitung saat paket RUP dipilih</p>
                <div class="pagu-summary">
                    <div>
                        <div class="pagu-summary-label">Total Pagu Paket</div>
                        <div class="pagu-summary-val" id="info-pagu">Rp 0</div>
                    </div>
                    <div>
                        <div class="pagu-summary-label">Sudah Direalisasikan</div>
                        <div class="pagu-summary-val is-muted" id="info-terpakai">Rp 0</div>
                    </div>
                    <hr class="pagu-summary-divider">
                    <div>
                        <div class="pagu-summary-label">Sisa Pagu Tersedia</div>
                        <div class="pagu-summary-val is-ok" id="info-sisa">Rp 0</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
</div>

<div class="card" data-reveal>
    <div class="table-wrap">
        <table class="tbl">
            <thead><tr><th>Nomor</th><th>Nama Transaksi</th><th>Paket / RO-KRO</th><th class="r">Nominal</th><th>Informasi Proses</th><th></th></tr></thead>
            <tbody>
                @forelse ($transaksi as $p)
                    <tr>
                        <td class="nomor">{{ $p->nomor }}</td>
                        <td>{{ $p->uraian }}</td>
                        <td>{{ $p->paket->nama ?? '-' }}<br><span class="muted">{{ $p->paket->roKro->kode ?? '' }}</span></td>
                        <td class="r">{{ $rupiah($p->nominal) }}</td>
                        <td>{{ $p->posisiTeks() }}</td>
                        <td class="r"><a class="btn btn-navy btn-sm" href="{{ route('pengajuan.show', $p) }}">Detail</a></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="empty">Belum ada realisasi.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<script>
(function () {
    const sel = document.getElementById('paket_id');
    const fmt = (n) => 'Rp ' + Number(n || 0).toLocaleString('id-ID');
    function updatePagu() {
        const opt = sel.options[sel.selectedIndex];
        if (!opt || !opt.value) {
            document.getElementById('info-pagu').textContent = 'Rp 0';
            document.getElementById('info-terpakai').textContent = 'Rp 0';
            document.getElementById('info-sisa').textContent = 'Rp 0';
            document.getElementById('mak_input').value = '';
            return;
        }
        document.getElementById('info-pagu').textContent = fmt(opt.dataset.pagu);
        document.getElementById('info-terpakai').textContent = fmt(opt.dataset.terpakai);
        document.getElementById('info-sisa').textContent = fmt(opt.dataset.sisa);
        document.getElementById('mak_input').value = opt.dataset.mak || '';
        updateHpsFormat(opt.dataset.mak || '');
    }

    const hpsLabel = document.getElementById('hps-format-label');
    const hpsRows = document.getElementById('hps-rows');
    const hpsPpn = document.getElementById('hps-ppn');
    const hpsTotalEl = document.getElementById('hps-total');
    let hpsTotalVal = 0;

    function updateHpsFormat(mak) {
        if (!mak) { hpsLabel.textContent = 'Pilih Paket RUP'; return; }
        if (mak.startsWith('521213') || mak.startsWith('524')) {
            hpsLabel.textContent = 'Format Honor / Perjadin (Org × Kgt × Tarif SBM)';
            hpsPpn.value = 'include';
        } else if (mak.startsWith('53')) {
            hpsLabel.textContent = 'Format Belanja Modal (Vol × Harga Satuan + PPN)';
        } else {
            hpsLabel.textContent = 'Format Belanja Barang (Vol × Satuan × Harga + PPN)';
        }
    }

    function calcHps() {
        let sub = 0;
        hpsRows.querySelectorAll('.hps-row').forEach(r => {
            const v = parseFloat(r.querySelector('.hps-vol').value || 0);
            const h = parseFloat((r.querySelector('.hps-hrg').value || '').replace(/\D/g, '') || 0);
            sub += v * h;
        });
        hpsTotalVal = Math.round(hpsPpn.value === 'exclude' ? sub * 1.11 : sub);
        hpsTotalEl.textContent = fmt(hpsTotalVal);
    }

    function addHpsRow() {
        const div = document.createElement('div');
        div.className = 'hps-row';
        div.innerHTML = '<input class="in sm hps-uraian" placeholder="Uraian item">'
            + '<input class="in sm hps-vol" type="number" min="1" value="1" placeholder="Vol">'
            + '<input class="in sm hps-sat" placeholder="Satuan" value="Pkt">'
            + '<input class="in sm rupiah-input hps-hrg" type="text" inputmode="numeric" placeholder="Harga (Rp)">'
            + '<button type="button" class="btn btn-outline btn-sm hps-del" onclick="this.parentElement.remove();" aria-label="Hapus baris">&times;</button>';
        div.querySelectorAll('input').forEach(i => i.addEventListener('input', calcHps));
        div.querySelector('button').addEventListener('click', () => setTimeout(calcHps, 10));
        hpsRows.appendChild(div);
    }

    document.getElementById('btn-hps-add').addEventListener('click', addHpsRow);
    hpsPpn.addEventListener('change', calcHps);
    document.getElementById('btn-hps-pakai').addEventListener('click', function () {
        if (hpsTotalVal > 0) {
            const nom = document.getElementById('nominal');
            nom.value = String(hpsTotalVal).replace(/\B(?=(\d{3})+(?!\d))/g, '.');
        }
    });
    addHpsRow();
    sel.addEventListener('change', updatePagu);
    updatePagu();
})();
</script>
@endsection
