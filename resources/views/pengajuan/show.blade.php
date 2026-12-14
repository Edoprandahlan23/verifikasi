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
<div class="card">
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
<div class="card">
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
    <div class="card">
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
    @endphp

    <div class="card">
        <div class="sec-head">
            <div>
                <div class="card-title" style="margin:0">{{ Peran::LABEL_SET[$set] }}</div>
                <div class="peran-flow">{{ $labelPeran[$up] }} mengunggah bukti → {{ $labelPeran[$ap] }} memberi centang / silang</div>
            </div>
            <span class="prog">{{ $diterima }} dari {{ $dokumen->count() }} dokumen diterima {{ $labelPeran[$ap] }}</span>
        </div>

        <div class="table-wrap">
            <table class="tbl">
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
                            <td>{{ $loop->iteration }}</td>
                            <td>
                                {{ $t->dokumen->nama ?? '-' }}
                                @if (! $t->wajib)
                                    <span class="badge na">opsional</span>
                                @endif
                            </td>

                            {{-- Pengunggah: Staf PPK / Bendahara --}}
                            <td>
                                @if (! $rU)
                                    -
                                @elseif ($editUp)
                                    <input class="in sm" type="file" name="file[{{ $rU->id }}]" accept=".pdf,.jpg,.jpeg,.png" style="padding-top:6px">
                                    @if ($rU->file_path)
                                        <a class="file-link" href="{{ asset('storage/'.$rU->file_path) }}" target="_blank" rel="noopener">Lihat bukti tersimpan</a>
                                    @endif
                                @else
                                    <span class="badge {{ $rU->hasil }}">{{ $hasilBadge[$rU->hasil] ?? $rU->hasil }}</span>
                                    @if ($rU->file_path)
                                        <div><a class="file-link" href="{{ asset('storage/'.$rU->file_path) }}" target="_blank" rel="noopener">Lihat bukti</a></div>
                                    @endif
                                @endif
                            </td>

                            {{-- Penyetuju: PPK / PPSPM, centang atau silang --}}
                            <td class="c">
                                @if (! $rA)
                                    -
                                @elseif ($editAp)
                                    <span class="tick">
                                        <input type="radio" id="ok{{ $rA->id }}" name="hasil[{{ $rA->id }}]" value="ada" @checked(old('hasil.'.$rA->id, $rA->hasil) === 'ada')>
                                        <label for="ok{{ $rA->id }}" class="t-ok" title="Diterima">✓</label>
                                        <input type="radio" id="no{{ $rA->id }}" name="hasil[{{ $rA->id }}]" value="tidak_ada" @checked(old('hasil.'.$rA->id, $rA->hasil) === 'tidak_ada')>
                                        <label for="no{{ $rA->id }}" class="t-no" title="Ditolak / dikembalikan">✗</label>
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
                            <td>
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
    </div>
@endforeach

{{-- Keputusan (di dalam form yang sama) --}}
@if ($giliran)
        <div class="card">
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
                    <textarea class="in" id="alasan" name="alasan" rows="3" maxlength="1000" placeholder="Wajib diisi bila dikembalikan">{{ old('alasan') }}</textarea>
                </div>
            @endif

            <div class="decide" style="margin-top:0">
                <button class="btn btn-outline" type="submit" formaction="{{ route('pengajuan.checklist', $pengajuan) }}">Simpan saja</button>
                <button class="btn btn-gold" type="submit" name="keputusan" value="setuju">{{ $labelSetuju }}</button>
                @if ($tahap > 1)
                    <button class="btn btn-danger" type="submit" name="keputusan" value="tolak" id="btnTolak">Kembalikan ke {{ Peran::labelTahap($tahap - 1) }}</button>
                @endif
            </div>
        </div>
    </form>
@elseif ($selesai)
    <div class="flash ok">Pengajuan ini sudah selesai diverifikasi.</div>
@else
    <div class="card" style="background:#f8f9fe">
        <div class="card-sub" style="margin:0">Sekarang giliran <b>{{ Peran::labelTahap($tahap) }}</b>. Anda tidak dapat mengambil keputusan pada tahap ini.</div>
    </div>
@endif

{{-- Riwayat --}}
<div class="card">
    <div class="card-title">Riwayat Verifikasi</div>
    <p class="card-sub">Catatan permanen setiap keputusan (tidak dapat diubah).</p>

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
</div>
@endsection

@push('scripts')
<script>
    var btnTolak = document.getElementById('btnTolak');
    if (btnTolak) {
        btnTolak.addEventListener('click', function (e) {
            var a = document.getElementById('alasan');
            if (!a.value.trim()) {
                e.preventDefault();
                alert('Alasan pengembalian wajib diisi.');
                a.focus();
            }
        });
    }
</script>
@endpush
