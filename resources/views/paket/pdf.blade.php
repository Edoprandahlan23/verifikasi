<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Detail RUP - {{ $paket->kode_rup }}</title>
    <style>
        body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 12px; color: #000000; margin: 20px; }
        h1 { font-size: 16px; margin: 0 0 4px; text-transform: uppercase; border-bottom: 1.5px solid #000000; padding-bottom: 6px; }
        .sub { font-size: 11px; color: #333333; margin: 6px 0 14px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        th, td { border: 1px solid #000000; padding: 6px 8px; text-align: left; vertical-align: top; }
        th { background: #f2f2f2; width: 32%; font-weight: bold; }
        .r { text-align: right; }
        .sec { font-size: 12px; font-weight: bold; margin: 12px 0 6px; }
    </style>
</head>
<body>
@php $rupiah = fn ($n) => 'Rp '.number_format((float) $n, 0, ',', '.'); @endphp
    <h1>Detail Paket Pengadaan (RUP)</h1>
    <div class="sub">{{ $satker }} &middot; Dicetak {{ now()->locale('id')->translatedFormat('d F Y H:i') }}</div>

    <table>
        <tr><th>Tanggal Penyusunan Paket</th><td>{{ $paket->created_at?->locale('id')->translatedFormat('d F Y H:i') ?? '-' }}</td></tr>
        <tr><th>Kode RUP</th><td>{{ $paket->kode_rup }}</td></tr>
        <tr><th>Nama Paket</th><td><b>{{ $paket->nama }}</b></td></tr>
        <tr><th>Satuan Kerja</th><td>{{ $satker }}</td></tr>
        <tr><th>Akun / MAK</th><td>{{ $paket->roKro?->kodeLengkap() }} &middot; {{ $paket->roKro?->nama }}</td></tr>
        <tr><th>Pagu Paket</th><td><b>{{ $rupiah($paket->totalPagu()) }}</b></td></tr>
        <tr><th>Jenis Pengadaan</th><td>{{ $paket->jenis_pengadaan }}</td></tr>
        <tr><th>Pengadaan Dikecualikan</th><td>{{ $paket->dikecualikan ? 'Ya' : 'Tidak' }}</td></tr>
        <tr><th>Metode Pengadaan</th><td>{{ $paket->dikecualikan ? 'Dikecualikan' : $paket->metode_pemilihan }}</td></tr>
        <tr><th>Waktu Pelaksanaan</th><td>{{ $paket->waktu_pelaksanaan }}</td></tr>
        <tr><th>Nilai Realisasi Tahun Berjalan</th><td><b>{{ $rupiah($paket->nilaiRealisasi()) }}</b></td></tr>
    </table>

    @if ($paket->detils->isNotEmpty())
        <div class="sec">Rincian Anggaran / Detail Akun Belanja</div>
        <table>
            <thead>
                <tr>
                    <th style="width:14%;">Kode</th>
                    <th>Uraian Detail Akun Belanja</th>
                    <th class="r" style="width:22%;">Jumlah Pagu</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($paket->detils as $dt)
                    <tr>
                        <td>{{ $dt->roKro?->kode ?? '-' }}</td>
                        <td>{{ $dt->uraian }}</td>
                        <td class="r">{{ $rupiah($dt->pivot->pagu_alokasi ?? $dt->jumlah) }}</td>
                    </tr>
                @endforeach
                <tr>
                    <td colspan="2" class="r"><b>TOTAL</b></td>
                    <td class="r"><b>{{ $rupiah($paket->totalPagu()) }}</b></td>
                </tr>
            </tbody>
        </table>
    @endif

    <div class="sec">History Paket</div>
    <table>
        <thead>
            <tr>
                <th style="width:20%;">Waktu</th>
                <th style="width:22%;">Oleh</th>
                <th>Perubahan</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($paket->logs as $log)
                <tr>
                    <td>{{ $log->created_at?->format('d/m/Y H:i') }}</td>
                    <td>{{ $log->user?->name ?? 'Sistem' }}</td>
                    <td>{{ $log->ringkasan }}</td>
                </tr>
            @empty
                <tr><td colspan="3">Belum ada riwayat perubahan.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
