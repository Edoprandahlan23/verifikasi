<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Nota Pembayaran - {{ $trx->nomor_transaksi }}</title>
    <style>
        body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 11.5px; color: #000000; margin: 22px; }
        .box { border: 2px solid #000000; padding: 14px 16px; }
        h1 { text-align: center; font-size: 15px; margin: 0 0 12px; letter-spacing: 0.04em; border-bottom: 1.5px solid #000000; padding-bottom: 6px; }
        .meta { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        .meta td { padding: 3px 4px; vertical-align: top; }
        .meta .lbl { width: 20%; white-space: nowrap; }
        .meta .sep { width: 2%; }
        .meta .val { width: 35%; }
        .meta .lbl2 { width: 19%; white-space: nowrap; }
        .meta .val2 { width: 22%; white-space: nowrap; }
        .meta-bawah .lbl { width: 28%; white-space: nowrap; }
        .tbl { width: 100%; border-collapse: collapse; margin: 8px 0 10px; }
        .tbl th, .tbl td { border: 1px solid #000000; padding: 5px 6px; vertical-align: top; }
        .tbl th { background: #ffffff; text-align: center; font-weight: bold; }
        .r { text-align: right; }
        .c { text-align: center; }
        .terbilang { text-align: center; font-style: italic; font-weight: bold; }
    </style>
</head>
<body>
@php
    $fmt = fn ($n) => number_format((float) $n, 0, ',', '.');
    $rows = is_array($trx->rincian_json) && $trx->rincian_json !== []
        ? $trx->rincian_json
        : [['keterangan' => $trx->nama_transaksi, 'jumlah' => 1, 'satuan' => 'keg', 'total' => (float) $trx->nominal, 'catatan' => '']];
    $subtotal = (float) collect($rows)->sum(fn ($r) => (float) ($r['total'] ?? 0));
    if ($subtotal <= 0) {
        $subtotal = (float) $trx->nominal;
    }
    $pakaiPpn = $trx->pakai_hps && $trx->mode_ppn === 'tambah_11';
    $ppn = $pakaiPpn ? round($subtotal * 0.11, 0) : 0;
    $grandTotal = $pakaiPpn ? ($subtotal + $ppn) : (float) $trx->nominal;
@endphp
<div class="box">
    <h1>NOTA PEMBAYARAN</h1>

    <table class="meta">
        <tr>
            <td class="lbl">Jenis transaksi</td><td class="sep">:</td><td class="val">{{ $trx->jenis?->nama ?? '-' }}</td>
            <td class="lbl2">Nomor Transaksi</td><td class="sep">:</td><td class="val2"><b>{{ $trx->nomor_transaksi }}</b></td>
        </tr>
        <tr>
            <td class="lbl">Nama Paket / RUP</td><td class="sep">:</td><td class="val">{{ $trx->paket?->nama ?? '-' }}</td>
            <td class="lbl2">Tanggal Transaksi</td><td class="sep">:</td><td class="val2">{{ $trx->tanggal_transaksi?->locale('id')->translatedFormat('d F Y') ?? '-' }}</td>
        </tr>
        <tr>
            <td class="lbl">Akun / MAK</td><td class="sep">:</td><td colspan="4">{{ $trx->paket?->roKro?->kode ?? '-' }} {{ $trx->paket?->roKro?->nama ?? '' }}</td>
        </tr>
        <tr>
            <td class="lbl">Deskripsi Transaksi</td><td class="sep">:</td><td colspan="4">{{ $trx->uraian ?: $trx->nama_transaksi }}</td>
        </tr>
    </table>

    @if ($trx->pakai_hps)
        <table class="tbl">
            <thead>
                <tr>
                    <th style="width:6%;">No</th>
                    <th>Keterangan / Item</th>
                    <th style="width:10%;">Jumlah</th>
                    <th style="width:10%;">Satuan</th>
                    <th style="width:18%;">Total</th>
                    <th style="width:16%;">Keterangan</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($rows as $idx => $r)
                    <tr>
                        <td class="c">{{ $idx + 1 }}</td>
                        <td>{{ $r['keterangan'] ?? '-' }}</td>
                        <td class="c">{{ $r['jumlah'] ?? '-' }}</td>
                        <td class="c">{{ $r['satuan'] ?? '-' }}</td>
                        <td class="r">{{ $fmt($r['total'] ?? 0) }}</td>
                        <td>{{ $r['catatan'] ?? '' }}</td>
                    </tr>
                @endforeach
                <tr>
                    <td colspan="4" class="r"><b>JUMLAH</b></td>
                    <td class="r"><b>{{ $fmt($subtotal) }}</b></td>
                    <td></td>
                </tr>
                @if ($pakaiPpn)
                    <tr>
                        <td colspan="4" class="r"><b>PPN 11%</b></td>
                        <td class="r"><b>{{ $fmt($ppn) }}</b></td>
                        <td></td>
                    </tr>
                @endif
                <tr>
                    <td colspan="4" class="r"><b>TOTAL</b></td>
                    <td class="r"><b>{{ $fmt($grandTotal) }}</b></td>
                    <td></td>
                </tr>
                <tr>
                    <td colspan="5" class="terbilang">
                        Terbilang: {{ $terbilang }}<br>
                        <span style="font-style:normal;font-weight:normal;">(sudah termasuk pajak)</span>
                    </td>
                    <td></td>
                </tr>
            </tbody>
        </table>
    @else
        <table class="tbl">
            <thead>
                <tr>
                    <th style="width:6%;">No</th>
                    <th>Keterangan</th>
                    <th style="width:20%;">Jumlah</th>
                    <th style="width:18%;">Keterangan</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($rows as $idx => $r)
                    <tr>
                        <td class="c">{{ $idx + 1 }}</td>
                        <td>{{ $r['keterangan'] ?? '-' }}</td>
                        <td class="r">{{ $fmt($r['total'] ?? 0) }}</td>
                        <td>{{ $r['catatan'] ?? '' }}</td>
                    </tr>
                @endforeach
                <tr>
                    <td colspan="2" class="r"><b>TOTAL</b></td>
                    <td class="r"><b>{{ $fmt($grandTotal) }}</b></td>
                    <td></td>
                </tr>
                <tr>
                    <td colspan="3" class="terbilang">
                        Terbilang: {{ $terbilang }}<br>
                        <span style="font-style:normal;font-weight:normal;">(sudah termasuk pajak)</span>
                    </td>
                    <td></td>
                </tr>
            </tbody>
        </table>
    @endif

    <table class="meta meta-bawah">
        <tr><td class="lbl">Pelaksana / Penyedia</td><td class="sep">:</td><td colspan="4"><b>{{ $trx->penyedia?->nama ?? '-' }}</b></td></tr>
        <tr><td class="lbl">Alamat Pelaksana</td><td class="sep">:</td><td colspan="4">{{ $trx->penyedia?->alamat ?? '-' }}</td></tr>
        <tr><td class="lbl">Nomor Bukti / Dokumen</td><td class="sep">:</td><td colspan="4">{{ $trx->nomor_bukti ?: '-' }}</td></tr>
        <tr><td class="lbl">Tanggal Bukti / Dokumen</td><td class="sep">:</td><td colspan="4">{{ $trx->tanggal_bukti?->locale('id')->translatedFormat('d F Y') ?? '-' }}</td></tr>
    </table>
</div>
</body>
</html>
