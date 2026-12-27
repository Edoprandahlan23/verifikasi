<?php

namespace App\Services\Export;

use RuntimeException;
use ZipArchive;

/**
 * Menulis dokumen administrasi pengadaan (BAHP / BAST / BAP) ke berkas Word (.docx).
 * Input: array dari DokumenAdministrasiData::dari().
 */
final class DokumenAdministrasiDocx
{
    private const LEBAR = 9026;

    /** @var array<int, array{rid:string, path:string, ext:string}> */
    private static array $media = [];

    /** @return string path berkas sementara (hapus setelah dikirim) */
    public static function buat(array $d): string
    {
        self::$media = [];

        $qrTemp = null;
        $blokQr = '';
        if (! empty($d['url_verifikasi']) && extension_loaded('gd')) {
            $qrTemp = MiniQrPng::buat($d['url_verifikasi'], 3, 2);
            $blokQr = self::blokVerifikasi($d, $qrTemp);
        }

        $body = self::kop($d)
            .self::judul($d)
            .self::draft($d)
            .self::pembuka($d)
            .self::pihak($d)
            .self::isi($d)
            .self::penutup($d)
            .self::tandaTangan($d)
            .$blokQr
            .'<w:p><w:pPr><w:pStyle w:val="NoSpacing"/></w:pPr></w:p>';

        $doc = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main" '
            .'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships" '
            .'xmlns:wp="http://schemas.openxmlformats.org/drawingml/2006/wordprocessingDrawing" '
            .'xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main" '
            .'xmlns:pic="http://schemas.openxmlformats.org/drawingml/2006/picture"><w:body>'
            .$body
            .'<w:sectPr><w:pgSz w:w="11906" w:h="16838" w:code="9"/>'
            .'<w:pgMar w:top="1440" w:right="1440" w:bottom="1440" w:left="1440" w:header="708" w:footer="708" w:gutter="0"/>'
            .'<w:cols w:space="708"/></w:sectPr></w:body></w:document>';

        $path = tempnam(sys_get_temp_dir(), 'adm');
        $zip = new ZipArchive();
        if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Tidak dapat membuat berkas Word.');
        }

        $zip->addFromString('[Content_Types].xml',
            '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .'<Default Extension="png" ContentType="image/png"/>'
            .'<Default Extension="jpg" ContentType="image/jpeg"/>'
            .'<Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/>'
            .'<Override PartName="/word/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.styles+xml"/>'
            .'</Types>');

        $zip->addFromString('_rels/.rels',
            '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/>'
            .'</Relationships>');

        $relGambar = '';
        foreach (self::$media as $m) {
            $zip->addFile($m['path'], 'word/media/'.$m['rid'].'.'.$m['ext']);
            $relGambar .= '<Relationship Id="'.$m['rid'].'" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/image" Target="media/'.$m['rid'].'.'.$m['ext'].'"/>';
        }

        $zip->addFromString('word/_rels/document.xml.rels',
            '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            .$relGambar
            .'</Relationships>');

        $zip->addFromString('word/styles.xml', self::styles());
        $zip->addFromString('word/document.xml', $doc);

        if ($zip->close() !== true) {
            if ($qrTemp && file_exists($qrTemp)) {
                @unlink($qrTemp);
            }
            throw new RuntimeException('Gagal menyimpan berkas Word.');
        }

        if ($qrTemp && file_exists($qrTemp)) {
            @unlink($qrTemp);
        }

        return $path;
    }

    // ------------------------------------------------------------ bagian-bagian

    private static function kop(array $d): string
    {
        if ($d['divisi'] === '' && $d['bidang'] === '') {
            return '';
        }

        $x = '';
        if ($d['divisi'] !== '') {
            $x .= self::para(
                self::run(mb_strtoupper($d['divisi']), ['b' => true, 'sz' => 24]),
                ['jc' => 'center', 'borderBottom' => $d['bidang'] === '']
            );
        }
        if ($d['bidang'] !== '') {
            $x .= self::para(self::run($d['bidang'], ['sz' => 22]), ['jc' => 'center', 'borderBottom' => true]);
        }

        return $x.self::kosong();
    }

    private static function judul(array $d): string
    {
        return self::para(self::run($d['judul'], ['b' => true, 'u' => true, 'sz' => 24]), ['jc' => 'center'])
            .self::para(self::run('Nomor: '.$d['nomor_dokumen'], ['sz' => 22]), ['jc' => 'center', 'after' => 200]);
    }

    private static function draft(array $d): string
    {
        if (empty($d['draft'])) {
            return '';
        }

        return self::para(
            self::run('DOKUMEN BELUM FINAL - TRANSAKSI BELUM SELESAI DIVALIDASI PPSPM', ['b' => true, 'color' => 'C00000', 'sz' => 22]),
            ['jc' => 'center', 'after' => 160]
        );
    }

    private static function pembuka(array $d): string
    {
        $teks = 'Pada hari ini '.$d['hari'].', tanggal '.$d['tanggal_teks'].', bertempat di '.$d['divisi'].', yang bertanda tangan di bawah ini:';

        return self::para(self::run($teks), ['jc' => 'both', 'after' => 160]);
    }

    private static function pihak(array $d): string
    {
        $p1 = $d['pihak_pertama'];
        $p2 = $d['pihak_kedua'];
        $lebar = [400, 1800, self::LEBAR - 2200];

        $baris = [
            ['1.', 'Nama', $p1['nama'] !== '' ? $p1['nama'] : '-'],
            ['', 'Jabatan', $p1['jabatan']],
            ['', '', 'Selanjutnya disebut sebagai PIHAK PERTAMA.'],
            ['', '', ''],
            ['2.', 'Nama', $p2['nama'] !== '' ? $p2['nama'] : '-'],
            ['', 'Alamat', $d['penyedia_alamat'] !== '' ? $d['penyedia_alamat'] : '-'],
        ];
        if ($d['penyedia_npwp'] !== '') {
            $baris[] = ['', 'NPWP', $d['penyedia_npwp']];
        }
        $baris[] = ['', '', 'Selanjutnya disebut sebagai PIHAK KEDUA.'];

        $x = '<w:tbl><w:tblPr><w:tblW w:w="'.self::LEBAR.'" w:type="dxa"/>'
            .'<w:tblBorders>'.self::garisTabel('none').'</w:tblBorders>'
            .'<w:tblLayout w:type="fixed"/></w:tblPr>'
            .'<w:tblGrid>'.implode('', array_map(fn ($w) => '<w:gridCol w:w="'.$w.'"/>', $lebar)).'</w:tblGrid>';

        foreach ($baris as [$no, $label, $isi]) {
            $x .= '<w:tr><w:trPr><w:cantSplit/></w:trPr>'
                .self::sel($lebar[0], $no !== '' ? self::para(self::run($no)) : '<w:p/>')
                .self::sel($lebar[1], $label !== '' ? self::para(self::run($label)) : '<w:p/>')
                .self::sel($lebar[2], $isi !== '' ? self::para(self::run($isi)) : '<w:p/>')
                .'</w:tr>';
        }

        return $x.'</w:tbl>'.self::kosong();
    }

    private static function isi(array $d): string
    {
        $x = '';
        $adaKontrak = $d['nomor_kontrak'] !== '' || $d['tanggal_kontrak_teks'] !== '';
        $penyebutKontrak = 'Kontrak/SPK'
            .($d['nomor_kontrak'] !== '' ? ' Nomor '.$d['nomor_kontrak'] : '')
            .($d['tanggal_kontrak_teks'] !== '' ? ' tanggal '.$d['tanggal_kontrak_teks'] : '');
        $awalKontrak = $adaKontrak ? 'Berdasarkan '.$penyebutKontrak.', PIHAK KEDUA' : 'PIHAK KEDUA';
        $ketentuan = $adaKontrak ? 'ketentuan kontrak/SPK' : 'ketentuan yang berlaku';
        $namaPaket = $d['paket_nama'].($d['paket_kode'] !== '' ? ' (Kode RUP '.$d['paket_kode'].')' : '');

        $baris = [
            ['Paket', $namaPaket],
            ['Uraian Pekerjaan / Transaksi', $d['uraian']],
        ];
        if ($d['nomor_kontrak'] !== '' || $d['tanggal_kontrak_teks'] !== '') {
            $baris[] = ['Kontrak / SPK', trim($d['nomor_kontrak'].($d['tanggal_kontrak_teks'] !== '' ? ' tanggal '.$d['tanggal_kontrak_teks'] : ''))];
        }

        if ($d['jenis'] === 'BAHP') {
            $x .= self::para(self::run(
                $awalKontrak.' telah melaksanakan pekerjaan sebagaimana Paket '
                .$namaPaket.' dengan uraian: '.$d['uraian'].'.'
            ), ['jc' => 'both', 'after' => 120]);
            $x .= self::para(self::run(
                'Berdasarkan hasil pemeriksaan, pekerjaan tersebut dinyatakan telah selesai dilaksanakan dengan baik dan sesuai dengan '.$ketentuan.'.'
            ), ['jc' => 'both', 'after' => 160]);

            $baris[] = ['Nilai Pekerjaan', $d['nominal_teks']];
            $baris[] = ['Terbilang', $d['terbilang']];
        } elseif ($d['jenis'] === 'BAST') {
            $x .= self::para(self::run(
                $awalKontrak.' telah menyerahkan barang/jasa kepada PIHAK PERTAMA berupa '
                .$d['uraian'].' sebagaimana Paket '.$namaPaket.'.'
            ), ['jc' => 'both', 'after' => 120]);
            $x .= self::para(self::run(
                'PIHAK PERTAMA telah memeriksa dan menerima barang/jasa tersebut dalam keadaan baik serta sesuai dengan '.$ketentuan.'.'
            ), ['jc' => 'both', 'after' => 160]);

            $baris[] = ['Nilai Serah Terima', $d['nominal_teks']];
            $baris[] = ['Terbilang', $d['terbilang']];
        } else {
            $x .= self::para(self::run(
                'PIHAK PERTAMA telah melakukan pembayaran kepada PIHAK KEDUA atas pekerjaan '.$d['uraian']
                .' sebagaimana Paket '.$namaPaket.'.'
            ), ['jc' => 'both', 'after' => 120]);
            $x .= self::para(self::run(
                'Pembayaran tersebut telah diterima dengan baik oleh PIHAK KEDUA. Rincian pembayaran adalah sebagai berikut:'
            ), ['jc' => 'both', 'after' => 160]);

            $baris[] = ['Nominal Pembayaran', $d['nominal_teks']];
            $baris[] = ['Terbilang', $d['terbilang']];
            $baris[] = ['Nomor SPS', $d['nomor_sps']];
            if ($d['nomor_spp'] !== '') {
                $baris[] = ['Nomor SPP', $d['nomor_spp']];
            }
            if ($d['nomor_spm'] !== '') {
                $baris[] = ['Nomor SPM', $d['nomor_spm']];
            }
            if ($d['nomor_sp2d'] !== '') {
                $baris[] = ['Nomor SP2D', $d['nomor_sp2d']];
            }
            if ($d['penyedia_bank'] !== '' || $d['penyedia_rekening'] !== '') {
                $rekening = trim($d['penyedia_bank'].' '.$d['penyedia_rekening']);
                if ($d['penyedia_atas_nama'] !== '') {
                    $rekening .= ' a.n. '.$d['penyedia_atas_nama'];
                }
                $baris[] = ['Rekening Pembayaran', $rekening];
            }
        }

        return $x.self::tabelDetail($baris);
    }

    private static function tabelDetail(array $baris): string
    {
        $lebar = [2200, self::LEBAR - 2200];

        $x = '<w:tbl><w:tblPr><w:tblW w:w="'.self::LEBAR.'" w:type="dxa"/>'
            .'<w:tblBorders>'.self::garisTabel('single').'</w:tblBorders>'
            .'<w:tblLayout w:type="fixed"/></w:tblPr>'
            .'<w:tblGrid>'.implode('', array_map(fn ($w) => '<w:gridCol w:w="'.$w.'"/>', $lebar)).'</w:tblGrid>';

        foreach ($baris as $i => $b) {
            $barisXml = self::para(self::run($b[0], ['b' => true]), []);
            $nilaiXml = '';
            foreach (explode("\n", (string) $b[1]) as $teks) {
                $nilaiXml .= self::para(self::run($teks), []);
            }
            $warna = $i % 2 === 0 ? '' : '<w:shd w:val="clear" w:color="auto" w:fill="F8FAFC"/>';
            $x .= '<w:tr><w:trPr><w:cantSplit/></w:trPr>'
                .self::sel($lebar[0], $barisXml, ['shd' => $warna])
                .self::sel($lebar[1], $nilaiXml)
                .'</w:tr>';
        }

        return $x.'</w:tbl>'.self::kosong();
    }

    private static function penutup(array $d): string
    {
        $nama = match ($d['jenis']) {
            'BAHP' => 'Berita Acara Hasil Pekerjaan',
            'BAST' => 'Berita Acara Serah Terima',
            default => 'Berita Acara Pembayaran',
        };

        $kalimat = $d['jenis'] === 'BAP'
            ? 'Dengan ditandatanganinya Berita Acara Pembayaran ini, pembayaran atas pekerjaan tersebut dinyatakan telah selesai dan lunas.'
            : '';

        return ($kalimat !== '' ? self::para(self::run($kalimat), ['jc' => 'both', 'after' => 120]) : '')
            .self::para(self::run('Demikian '.$nama.' ini dibuat untuk dipergunakan sebagaimana mestinya.'), ['jc' => 'both', 'after' => 240]);
    }

    private static function tandaTangan(array $d): string
    {
        $daftar = [$d['pihak_pertama'], $d['pihak_kedua']];
        $lebarKolom = (int) floor(self::LEBAR / 2);

        $x = '<w:tbl><w:tblPr><w:tblW w:w="'.self::LEBAR.'" w:type="dxa"/>'
            .'<w:tblBorders>'.self::garisTabel('none').'</w:tblBorders>'
            .'<w:tblLayout w:type="fixed"/></w:tblPr>'
            .'<w:tblGrid><w:gridCol w:w="'.$lebarKolom.'"/><w:gridCol w:w="'.$lebarKolom.'"/></w:tblGrid>'
            .'<w:tr><w:trPr><w:cantSplit/></w:trPr>';

        foreach ($daftar as $pihak) {
            $ruang = ! empty($pihak['gambar'])
                ? self::para(self::gambar($pihak['gambar'], (int) $pihak['lebar'], (int) $pihak['tinggi'])).self::para('')
                : str_repeat(self::para(''), 4);

            $nama = trim((string) ($pihak['nama'] ?? ''));
            $isi = self::para(self::run($pihak['jabatan'].','))
                .$ruang
                .self::para(self::run($nama !== '' && $nama !== '-' ? $nama : '..............................'));

            $x .= self::sel($lebarKolom, $isi);
        }

        return $x.'</w:tr></w:tbl>';
    }

    private static function blokVerifikasi(array $d, string $qrPath): string
    {
        $lebarQr = 950;
        $lebarInfo = self::LEBAR - $lebarQr;
        $kode = (string) ($d['kode_verifikasi'] ?? '');
        $url = (string) ($d['url_verifikasi'] ?? '');

        $kiri = self::para(self::gambar($qrPath, 62, 62));
        $kanan = self::para(self::run('Verifikasi Keaslian Dokumen (IFPAS)', ['b' => true, 'size' => 18]))
            .self::para(self::run('Pindai QR Code atau kunjungi: '.$url, ['size' => 16]))
            .self::para(self::run('Kode Verifikasi: '.$kode, ['size' => 16]));

        return self::kosong()
            .'<w:tbl><w:tblPr><w:tblW w:w="'.self::LEBAR.'" w:type="dxa"/>'
            .'<w:tblBorders>'.self::garisTabel('single').'</w:tblBorders>'
            .'<w:tblLayout w:type="fixed"/></w:tblPr>'
            .'<w:tblGrid><w:gridCol w:w="'.$lebarQr.'"/><w:gridCol w:w="'.$lebarInfo.'"/></w:tblGrid>'
            .'<w:tr><w:trPr><w:cantSplit/></w:trPr>'
            .self::sel($lebarQr, $kiri)
            .self::sel($lebarInfo, $kanan)
            .'</w:tr></w:tbl>';
    }

    // ---------------------------------------------------------------- pembantu

    private static function gambar(string $path, int $lebar, int $tinggi): string
    {
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION)) === 'png' ? 'png' : 'jpg';
        $n = count(self::$media) + 1;
        $rid = 'rIdImg'.$n;
        self::$media[] = ['rid' => $rid, 'path' => $path, 'ext' => $ext];

        $cx = $lebar * 9525;
        $cy = $tinggi * 9525;

        return '<w:r><w:drawing><wp:inline distT="0" distB="0" distL="0" distR="0">'
            .'<wp:extent cx="'.$cx.'" cy="'.$cy.'"/>'
            .'<wp:docPr id="'.$n.'" name="Tanda tangan '.$n.'"/>'
            .'<a:graphic><a:graphicData uri="http://schemas.openxmlformats.org/drawingml/2006/picture">'
            .'<pic:pic><pic:nvPicPr><pic:cNvPr id="'.$n.'" name="ttd'.$n.'.'.$ext.'"/><pic:cNvPicPr/></pic:nvPicPr>'
            .'<pic:blipFill><a:blip r:embed="'.$rid.'"/><a:stretch><a:fillRect/></a:stretch></pic:blipFill>'
            .'<pic:spPr><a:xfrm><a:off x="0" y="0"/><a:ext cx="'.$cx.'" cy="'.$cy.'"/></a:xfrm>'
            .'<a:prstGeom prst="rect"><a:avLst/></a:prstGeom></pic:spPr></pic:pic>'
            .'</a:graphicData></a:graphic></wp:inline></w:drawing></w:r>';
    }

    private static function kosong(): string
    {
        return '<w:p/>';
    }

    private static function para(string $runs, array $o = []): string
    {
        $ppr = '';
        if (! empty($o['jc']) || ! empty($o['after']) || ! empty($o['borderBottom'])) {
            $ppr .= '<w:pPr>';
            if (! empty($o['borderBottom'])) {
                $ppr .= '<w:pBdr><w:bottom w:val="single" w:sz="8" w:space="4" w:color="auto"/></w:pBdr>';
            }
            if (! empty($o['after'])) {
                $ppr .= '<w:spacing w:after="'.(int) $o['after'].'"/>';
            }
            if (! empty($o['jc'])) {
                $ppr .= '<w:jc w:val="'.$o['jc'].'"/>';
            }
            $ppr .= '</w:pPr>';
        }

        return '<w:p>'.$ppr.$runs.'</w:p>';
    }

    private static function run(string $teks, array $o = []): string
    {
        if ($teks === '') {
            return '';
        }

        $rpr = '';
        if (! empty($o['b'])) {
            $rpr .= '<w:b/><w:bCs/>';
        }
        if (! empty($o['color'])) {
            $rpr .= '<w:color w:val="'.$o['color'].'"/>';
        }
        if (! empty($o['sz'])) {
            $rpr .= '<w:sz w:val="'.$o['sz'].'"/><w:szCs w:val="'.$o['sz'].'"/>';
        }
        if (! empty($o['u'])) {
            $rpr .= '<w:u w:val="single"/>';
        }

        $isi = '';
        foreach (explode("\n", $teks) as $i => $bagian) {
            if ($i > 0) {
                $isi .= '<w:br/>';
            }
            $isi .= '<w:t xml:space="preserve">'.self::esc($bagian).'</w:t>';
        }

        return '<w:r>'.($rpr !== '' ? '<w:rPr>'.$rpr.'</w:rPr>' : '').$isi.'</w:r>';
    }

    /** Sel tabel. $o: span (gridSpan), vMerge (restart|lanjut), v (vAlign), shd */
    private static function sel(int $lebar, string $isiParagraf, array $o = []): string
    {
        $pr = '<w:tcW w:w="'.$lebar.'" w:type="dxa"/>';
        if (! empty($o['span'])) {
            $pr .= '<w:gridSpan w:val="'.$o['span'].'"/>';
        }
        if (($o['vMerge'] ?? '') === 'restart') {
            $pr .= '<w:vMerge w:val="restart"/>';
        } elseif (($o['vMerge'] ?? '') === 'lanjut') {
            $pr .= '<w:vMerge/>';
        }
        if (! empty($o['v'])) {
            $pr .= '<w:vAlign w:val="'.$o['v'].'"/>';
        }
        if (! empty($o['shd'])) {
            $pr .= $o['shd'];
        }

        return '<w:tc><w:tcPr>'.$pr.'</w:tcPr>'.($isiParagraf !== '' ? $isiParagraf : '<w:p/>').'</w:tc>';
    }

    private static function garisTabel(string $gaya): string
    {
        $sz = $gaya === 'none' ? 0 : 4;
        $x = '';
        foreach (['top', 'left', 'bottom', 'right', 'insideH', 'insideV'] as $sisi) {
            $x .= '<w:'.$sisi.' w:val="'.$gaya.'" w:sz="'.$sz.'" w:space="0" w:color="auto"/>';
        }

        return $x;
    }

    private static function esc(string $s): string
    {
        $s = (string) preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $s);

        return htmlspecialchars($s, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    private static function styles(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<w:styles xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">'
            .'<w:docDefaults><w:rPrDefault><w:rPr>'
            .'<w:rFonts w:ascii="Arial" w:hAnsi="Arial" w:eastAsia="Arial" w:cs="Arial"/>'
            .'<w:sz w:val="22"/><w:szCs w:val="22"/><w:lang w:val="id-ID" w:eastAsia="en-US" w:bidi="ar-SA"/>'
            .'</w:rPr></w:rPrDefault>'
            .'<w:pPrDefault><w:pPr><w:spacing w:after="0" w:line="240" w:lineRule="auto"/></w:pPr></w:pPrDefault></w:docDefaults>'
            .'<w:style w:type="paragraph" w:default="1" w:styleId="Normal"><w:name w:val="Normal"/><w:qFormat/></w:style>'
            .'<w:style w:type="paragraph" w:styleId="NoSpacing"><w:name w:val="No Spacing"/><w:basedOn w:val="Normal"/><w:qFormat/></w:style>'
            .'<w:style w:type="table" w:default="1" w:styleId="TableNormal"><w:name w:val="Normal Table"/><w:uiPriority w:val="99"/><w:semiHidden/>'
            .'<w:tblPr><w:tblInd w:w="0" w:type="dxa"/><w:tblCellMar><w:top w:w="0" w:type="dxa"/><w:left w:w="108" w:type="dxa"/>'
            .'<w:bottom w:w="0" w:type="dxa"/><w:right w:w="108" w:type="dxa"/></w:tblCellMar></w:tblPr></w:style>'
            .'</w:styles>';
    }
}
