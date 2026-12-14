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

<div class="stats" style="grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); margin-bottom:22px">
    <div class="stat">
        <small>Total Nilai Paket Pengadaan</small>
        <div class="num" style="font-size:30px">{{ $rupiah($totalPaket) }}</div>
        <div class="cap">Pagu seluruh paket</div>
    </div>
    <div class="stat gold">
        <small>Proses Realisasi</small>
        <div class="num" style="font-size:30px">{{ $rupiah($proses) }}</div>
        <div class="cap">Belum dibayar Bendahara</div>
    </div>
    <div class="stat green">
        <small>Total Realisasi Pengadaan</small>
        <div class="num" style="font-size:30px">{{ $rupiah($realisasi) }}</div>
        <div class="cap">Sudah diproses pembayaran Bendahara</div>
    </div>
</div>

<div id="modal-realisasi" style="display:{{ $errors->any() ? 'flex' : 'none' }}; position:fixed; inset:0; background:rgba(15,23,42,.55); backdrop-filter:blur(2px); z-index:999; align-items:center; justify-content:center; padding:20px;" onclick="if(event.target===this) this.style.display='none'">
<div class="card" style="width:100%; max-width:980px; max-height:92vh; overflow-y:auto; padding:0; box-shadow:0 20px 50px rgba(15,23,42,.28); margin:0;">
    <div style="display:flex; justify-content:space-between; align-items:center; padding:18px 24px; border-bottom:1px solid #e2e8f0;">
        <div>
            <div class="card-title" style="margin:0;">Input Realisasi Pengadaan</div>
            <p class="card-sub" style="margin:2px 0 0;">Pilih paket RUP dan lengkapi detail transaksi realisasi.</p>
        </div>
        <button type="button" onclick="document.getElementById('modal-realisasi').style.display='none'" style="background:#f1f5f9; border:none; width:34px; height:34px; border-radius:8px; font-size:1.3rem; line-height:1; cursor:pointer; color:#475569; display:inline-flex; align-items:center; justify-content:center;" title="Tutup">&times;</button>
    </div>
    <div style="display:grid; grid-template-columns: 1fr 290px; align-items:stretch;">
        <form method="POST" action="{{ route('pengajuan.store') }}" style="padding:22px 24px;">
            @csrf
            <div class="field">
                <label class="lbl" for="paket_id">Paket RUP</label>
                <select class="in" id="paket_id" name="paket_id" required>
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
            </div>

            <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px;">
                <div class="field">
                    <label class="lbl" for="jenis_id">Jenis Pertanggungjawaban</label>
                    <select class="in" id="jenis_id" name="jenis_id" required>
                        <option value="">-- Pilih Jenis --</option>
                        @foreach ($jenisList as $j)
                            <option value="{{ $j->id }}" @selected((string) old('jenis_id') === (string) $j->id)>{{ $j->nama }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label class="lbl" for="nomor">Nomor Pengajuan</label>
                    <input class="in" id="nomor" name="nomor" value="{{ old('nomor') }}" maxlength="80" required placeholder="Contoh: LS-100">
                </div>
            </div>

            <div class="field">
                <label class="lbl" for="uraian">Nama Transaksi</label>
                <input class="in" id="uraian" name="uraian" value="{{ old('uraian') }}" maxlength="255" required placeholder="Contoh: Pembayaran WiFi bulan Januari">
            </div>

            <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px;">
                <div class="field">
                    <label class="lbl" for="nominal">Nominal Realisasi (Rp)</label>
                    <input class="in rupiah-input" id="nominal" type="text" inputmode="numeric" name="nominal" value="{{ old('nominal') ? number_format((float) old('nominal'), 0, ',', '.') : '' }}" required placeholder="Contoh: 1.500.000">
                </div>
                <div class="field">
                    <label class="lbl" for="pelaksana">Pelaksana / Penyedia</label>
                    <input class="in" id="pelaksana" name="pelaksana" list="penyedia-datalist" value="{{ old('pelaksana') }}" maxlength="150" placeholder="Cari dari Master Penyedia…">
                    <datalist id="penyedia-datalist">
                        @foreach ($penyediaList as $pen)
                            <option value="{{ $pen->nama }}"></option>
                        @endforeach
                    </datalist>
                </div>
            </div>

            <input type="hidden" id="mak_input" name="mak" value="{{ old('mak') }}">
            <button class="btn btn-navy" type="submit">Simpan &amp; Buat Lembar Verifikasi</button>
        </form>
        <div style="background:#f8fafc; border-left:1px solid #e2e8f0; padding:22px 24px; display:flex; flex-direction:column; justify-content:space-between;">
            <div>
                <div class="card-title" style="margin:0 0 4px;">Sisa Pagu / Anggaran</div>
                <p class="card-sub" style="margin:0 0 18px;">Otomatis terhitung saat paket RUP dipilih</p>
                <div style="display:flex; flex-direction:column; gap:14px;">
                    <div>
                        <div class="muted" style="font-size:.85rem;">Total Pagu Paket</div>
                        <div id="info-pagu" style="font-size:1.25rem; font-weight:700; color:#0f172a;">Rp 0</div>
                    </div>
                    <div>
                        <div class="muted" style="font-size:.85rem;">Sudah Direalisasikan</div>
                        <div id="info-terpakai" style="font-size:1.1rem; font-weight:600; color:#334155;">Rp 0</div>
                    </div>
                    <hr style="border:none; border-top:1px solid #cbd5e1; margin:2px 0;">
                    <div>
                        <div class="muted" style="font-size:.85rem;">Sisa Pagu Tersedia</div>
                        <div id="info-sisa" style="font-size:1.55rem; font-weight:700; color:#0f766e;">Rp 0</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
</div>

<div class="card">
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
    }
    sel.addEventListener('change', updatePagu);
    updatePagu();
})();
</script>
@endsection
