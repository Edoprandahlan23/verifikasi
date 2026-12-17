<?php

namespace App\Http\Controllers;

use App\Models\Pengajuan;
use App\Services\Export\Terbilang;
use App\Support\Peran;
use Illuminate\Http\Request;
use ZipArchive;

class AdministrasiController extends Controller
{
    public function index(Request $request)
    {
        abort_unless(Peran::bolehLihatPengajuan($request->user()->peran), 403, 'Bagian Anggaran tidak mengakses modul administrasi.');

        $transaksi = Pengajuan::with(['paket.roKro', 'jenis'])
            ->latest()
            ->get();

        return view('administrasi.index', compact('transaksi'));
    }

    public function cetak(Request $request, Pengajuan $pengajuan)
    {
        abort_unless(Peran::bolehLihatPengajuan($request->user()->peran), 403, 'Bagian Anggaran tidak mengakses cetak dokumen administrasi.');

        $data = $request->validate([
            'jenis_dokumen' => ['required', 'in:BAHP,BAST,BAP'],
            'tanggal' => ['required', 'date'],
            'nomor_sps' => ['required', 'string', 'max:100'],
        ]);

        $judulMap = [
            'BAHP' => 'BERITA ACARA HASIL PEKERJAAN (BAHP)',
            'BAST' => 'BERITA ACARA SERAH TERIMA (BAST)',
            'BAP' => 'BERITA ACARA PEMBAYARAN / KUITANSI PEMBAYARAN (BAP)',
        ];

        $judul = $judulMap[$data['jenis_dokumen']];
        $tanggalText = \Carbon\Carbon::parse($data['tanggal'])->locale('id')->translatedFormat('d F Y');
        $nominal = 'Rp ' . number_format((float) $pengajuan->nominal, 0, ',', '.');
        $terbilang = ucfirst(trim(Terbilang::rupiah((float) $pengajuan->nominal)));
        $pelaksana = $pengajuan->pelaksana ?: 'TERLAMPIR';
        $uraian = $pengajuan->uraian ?: '-';

        $xmlEsc = fn ($s) => htmlspecialchars((string) $s, ENT_XML1 | ENT_QUOTES, 'UTF-8');

        $docXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">'
            . '<w:body>'
            . '<w:p><w:pPr><w:jc w:val="center"/></w:pPr><w:r><w:rPr><w:b/><w:sz w:val="28"/></w:rPr><w:t>' . $xmlEsc($judul) . '</w:t></w:r></w:p>'
            . '<w:p><w:pPr><w:jc w:val="center"/></w:pPr><w:r><w:t>Nomor: ' . $xmlEsc($data['nomor_sps']) . '</w:t></w:r></w:p>'
            . '<w:p><w:r><w:t></w:t></w:r></w:p>'
            . '<w:p><w:r><w:t>Pada hari ini, tanggal ' . $xmlEsc($tanggalText) . ', telah dilaksanakan pencatatan dokumen administrasi pengadaan:</w:t></w:r></w:p>'
            . '<w:p><w:r><w:t>Nama Transaksi / Pekerjaan : ' . $xmlEsc($uraian) . '</w:t></w:r></w:p>'
            . '<w:p><w:r><w:t>Pelaksana / Penyedia         : ' . $xmlEsc($pelaksana) . '</w:t></w:r></w:p>'
            . '<w:p><w:r><w:t>Nominal Pembayaran           : ' . $xmlEsc($nominal) . '</w:t></w:r></w:p>'
            . '<w:p><w:r><w:t>Terbilang                    : ' . $xmlEsc($terbilang) . '</w:t></w:r></w:p>'
            . '<w:p><w:r><w:t></w:t></w:r></w:p>'
            . '<w:p><w:r><w:t>Demikian berita acara ini dibuat untuk dipergunakan sebagaimana mestinya.</w:t></w:r></w:p>'
            . '</w:body></w:document>';

        $contentTypes = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/>'
            . '</Types>';

        $rels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/>'
            . '</Relationships>';

        $tmp = tempnam(sys_get_temp_dir(), 'adm_docx_');
        $zip = new ZipArchive();
        $zip->open($tmp, ZipArchive::OVERWRITE);
        $zip->addFromString('[Content_Types].xml', $contentTypes);
        $zip->addFromString('_rels/.rels', $rels);
        $zip->addFromString('word/document.xml', $docXml);
        $zip->close();

        $filename = $data['jenis_dokumen'] . '-' . preg_replace('/[^A-Za-z0-9\-]/', '_', $pengajuan->nomor) . '.docx';

        return response()->download($tmp, $filename)->deleteFileAfterSend(true);
    }
}
