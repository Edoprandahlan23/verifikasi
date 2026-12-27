<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Verifikasi Keaslian Dokumen · IFPAS</title>
    <link rel="icon" type="image/png" href="{{ asset('images/favicon-circle.png') }}">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
</head>
<body style="background: var(--bg-canvas, #f3f5fb); padding: 32px 16px;">
<div style="max-width: 680px; margin: 0 auto;">
    <div class="card" style="padding: 28px;">
        <div style="display:flex; align-items:center; gap:12px; margin-bottom:20px;">
            <img src="{{ asset('images/logo-pengayoman-mark.png') }}" alt="Pengayoman" style="width:40px; height:40px; object-fit:contain;">
            <div>
                <h1 class="h2" style="margin:0;">Verifikasi Keaslian Dokumen</h1>
                <p class="muted" style="margin:2px 0 0;">IFPAS · Sistem Verifikasi Pertanggungjawaban</p>
            </div>
        </div>

        @if (! $dokumen)
            <div class="note-box" style="border-color:#b42318; background:#fef3f2; color:#b42318;">
                <strong>Dokumen Tidak Ditemukan.</strong><br>
                Kode verifikasi <code>{{ $kode }}</code> tidak terdaftar pada sistem.
            </div>
        @else
            <div class="note-box" style="border-color:#146c43; background:#e7f7ee; color:#146c43; margin-bottom:18px;">
                <strong>Dokumen Terdaftar &amp; Terverifikasi.</strong><br>
                Dokumen ini tercatat resmi di sistem IFPAS.
            </div>

            <div class="table-wrap">
                <table class="table">
                    <tbody>
                        <tr><th style="width:180px;">Jenis Dokumen</th><td>{{ $dokumen->labelJenis() }} ({{ $dokumen->jenis_dokumen }})</td></tr>
                        <tr><th>Nomor Dokumen</th><td><strong>{{ $dokumen->nomor_dokumen }}</strong></td></tr>
                        <tr><th>Tanggal Dokumen</th><td>{{ $dokumen->tanggal?->format('d/m/Y') }}</td></tr>
                        <tr><th>Nomor SPS</th><td>{{ $dokumen->nomor_sps }}</td></tr>
                        <tr><th>Nomor Pengajuan</th><td>{{ $dokumen->pengajuan?->nomor ?? '-' }}</td></tr>
                        <tr><th>Paket Pengadaan</th><td>{{ $dokumen->pengajuan?->paket?->nama ?? '-' }}</td></tr>
                        <tr><th>Dicetak Oleh</th><td>{{ $dokumen->pencetak?->name ?? '-' }}</td></tr>
                        <tr><th>Waktu Cetak</th><td>{{ $dokumen->created_at?->format('d/m/Y H:i:s') }}</td></tr>
                        <tr><th>Status TTE</th><td>{{ $dokumen->labelStatusTte() }}</td></tr>
                        <tr><th>Hash SHA-256</th><td><code style="word-break:break-all; font-size:12px;">{{ $dokumen->hash_sha256 ?? '-' }}</code></td></tr>
                    </tbody>
                </table>
            </div>

            <hr style="margin: 22px 0; border: 0; border-top: 1px solid var(--border, #dfe5f2);">

            <h3 style="margin: 0 0 8px; font-size: 16px;">Uji Integritas Berkas (.docx)</h3>
            <p class="muted" style="margin: 0 0 12px; font-size: 13px;">Unggah berkas <code>.docx</code> untuk memastikan isinya identik dengan dokumen asli yang dicetak sistem.</p>

            @if ($hasilCek)
                @if ($hasilCek['cocok'])
                    <div class="note-box" style="border-color:#146c43; background:#e7f7ee; color:#146c43; margin-bottom:12px;">
                        <strong>Integritas Cocok (100% Asli).</strong> Hash SHA-256 berkas identik dengan catatan sistem.
                    </div>
                @else
                    <div class="note-box" style="border-color:#b42318; background:#fef3f2; color:#b42318; margin-bottom:12px;">
                        <strong>Hash Tidak Cocok!</strong> Berkas telah berubah atau berbeda dari cetakan asli.<br>
                        <small>Hash berkas diunggah: <code>{{ $hasilCek['hash_unggah'] }}</code></small>
                    </div>
                @endif
            @endif

            @error('berkas') <div class="field-error" style="margin-bottom:8px;">{{ $message }}</div> @enderror

            <form method="POST" action="{{ route('dokumen.verifikasi.cek', $dokumen->kode_verifikasi) }}" enctype="multipart/form-data" style="display:flex; gap:10px; flex-wrap:wrap; align-items:center;">
                @csrf
                <input type="file" name="berkas" accept=".docx" required class="form-control" style="flex:1; min-width:220px;">
                <button type="submit" class="btn btn-navy">Periksa Hash</button>
            </form>
        @endif
    </div>
</div>
</body>
</html>
