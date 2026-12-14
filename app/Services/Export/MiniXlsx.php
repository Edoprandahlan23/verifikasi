<?php

namespace App\Services\Export;

use RuntimeException;
use ZipArchive;

/**
 * Penulis .xlsx sederhana (tanpa library tambahan, hanya butuh ekstensi zip PHP).
 * Mendukung: banyak sheet, sel gabungan, garis tepi, huruf tebal/ukuran, rata teks,
 * teks kaya (beberapa gaya dalam satu sel), format angka, lebar kolom, tinggi baris,
 * dan pengaturan cetak A4.
 *
 * Gaya sel: ['b'=>bool,'i'=>bool,'sz'=>11,'color'=>'FF4472C4','h'=>'center','v'=>'center','wrap'=>bool,'fmt'=>string]
 */
final class MiniXlsx
{
    /** @var MiniSheet[] */
    private array $sheets = [];

    private array $fonts = [];
    private array $borders = [];
    private array $numFmts = [];
    private array $xfs = [];

    public function __construct()
    {
        // xf 0 = bawaan: Arial 11 tanpa garis
        $this->xf([], []);
    }

    public function tambahSheet(string $nama): MiniSheet
    {
        $sheet = new MiniSheet($this, $this->namaSheetUnik($nama));
        $this->sheets[] = $sheet;

        return $sheet;
    }

    public function simpan(string $path): void
    {
        if ($this->sheets === []) {
            throw new RuntimeException('Belum ada sheet.');
        }

        // Sheet harus dirender dulu agar semua gaya terdaftar sebelum styles.xml dibuat
        $xmlSheet = [];
        foreach ($this->sheets as $i => $sheet) {
            $xmlSheet[$i] = $sheet->xml($i === 0);
        }

        $zip = new ZipArchive();
        if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Tidak dapat membuat berkas Excel.');
        }

        $ct = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .'<Default Extension="png" ContentType="image/png"/>'
            .'<Default Extension="jpg" ContentType="image/jpeg"/>'
            .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            .'<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>';
        foreach ($this->sheets as $i => $sheet) {
            $ct .= '<Override PartName="/xl/worksheets/sheet'.($i + 1).'.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
            if ($sheet->daftarGambar() !== []) {
                $ct .= '<Override PartName="/xl/drawings/drawing'.($i + 1).'.xml" ContentType="application/vnd.openxmlformats-officedocument.drawing+xml"/>';
            }
        }
        $ct .= '</Types>';
        $zip->addFromString('[Content_Types].xml', $ct);

        $zip->addFromString('_rels/.rels',
            '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            .'</Relationships>');

        $sheetsXml = '';
        $rels = '';
        foreach ($this->sheets as $i => $sheet) {
            $n = $i + 1;
            $sheetsXml .= '<sheet name="'.self::esc($sheet->nama).'" sheetId="'.$n.'" r:id="rId'.$n.'"/>';
            $rels .= '<Relationship Id="rId'.$n.'" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet'.$n.'.xml"/>';
        }
        $rels .= '<Relationship Id="rId'.(count($this->sheets) + 1).'" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>';

        $zip->addFromString('xl/workbook.xml',
            '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            .'<bookViews><workbookView xWindow="0" yWindow="0" windowWidth="24000" windowHeight="12000"/></bookViews>'
            .'<sheets>'.$sheetsXml.'</sheets></workbook>');

        $zip->addFromString('xl/_rels/workbook.xml.rels',
            '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'.$rels.'</Relationships>');

        foreach ($xmlSheet as $i => $xml) {
            $zip->addFromString('xl/worksheets/sheet'.($i + 1).'.xml', $xml);
        }

        $nomorGambar = 0;
        foreach ($this->sheets as $i => $sheet) {
            $gambar = $sheet->daftarGambar();
            if ($gambar === []) {
                continue;
            }

            $n = $i + 1;
            $zip->addFromString('xl/worksheets/_rels/sheet'.$n.'.xml.rels',
                '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
                .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/drawing" Target="../drawings/drawing'.$n.'.xml"/>'
                .'</Relationships>');

            $anchor = '';
            $drawRels = '';
            foreach ($gambar as $j => $g) {
                $nomorGambar++;
                $berkas = 'image'.$nomorGambar.'.'.$g['ext'];
                $zip->addFile($g['path'], 'xl/media/'.$berkas);
                $rid = 'rId'.($j + 1);
                $drawRels .= '<Relationship Id="'.$rid.'" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/image" Target="../media/'.$berkas.'"/>';

                $cx = $g['w'] * 9525;
                $cy = $g['h'] * 9525;
                $anchor .= '<xdr:oneCellAnchor>'
                    .'<xdr:from><xdr:col>'.($g['k'] - 1).'</xdr:col><xdr:colOff>'.($g['x'] * 9525).'</xdr:colOff>'
                    .'<xdr:row>'.($g['b'] - 1).'</xdr:row><xdr:rowOff>'.($g['y'] * 9525).'</xdr:rowOff></xdr:from>'
                    .'<xdr:ext cx="'.$cx.'" cy="'.$cy.'"/>'
                    .'<xdr:pic><xdr:nvPicPr><xdr:cNvPr id="'.($j + 2).'" name="Tanda tangan '.($j + 1).'"/><xdr:cNvPicPr/></xdr:nvPicPr>'
                    .'<xdr:blipFill><a:blip r:embed="'.$rid.'"/><a:stretch><a:fillRect/></a:stretch></xdr:blipFill>'
                    .'<xdr:spPr><a:xfrm><a:off x="0" y="0"/><a:ext cx="'.$cx.'" cy="'.$cy.'"/></a:xfrm>'
                    .'<a:prstGeom prst="rect"><a:avLst/></a:prstGeom></xdr:spPr></xdr:pic>'
                    .'<xdr:clientData/></xdr:oneCellAnchor>';
            }

            $zip->addFromString('xl/drawings/drawing'.$n.'.xml',
                '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                .'<xdr:wsDr xmlns:xdr="http://schemas.openxmlformats.org/drawingml/2006/spreadsheetDrawing" '
                .'xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main" '
                .'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'.$anchor.'</xdr:wsDr>');
            $zip->addFromString('xl/drawings/_rels/drawing'.$n.'.xml.rels',
                '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'.$drawRels.'</Relationships>');
        }

        $zip->addFromString('xl/styles.xml', $this->stylesXml());

        if ($zip->close() !== true) {
            throw new RuntimeException('Gagal menyimpan berkas Excel.');
        }
    }

    /** Daftarkan kombinasi gaya + garis, kembalikan indeks xf */
    public function xf(array $gaya, array $garis): int
    {
        $fontKey = implode('|', [
            (int) ($gaya['sz'] ?? 11),
            (int) ($gaya['b'] ?? 0),
            (int) ($gaya['i'] ?? 0),
            $gaya['color'] ?? '',
        ]);
        $fontId = $this->daftar($this->fonts, $fontKey);

        $borderKey = implode('|', [
            $garis['l'] ?? '', $garis['r'] ?? '', $garis['t'] ?? '', $garis['b'] ?? '',
        ]);
        $borderId = $this->daftar($this->borders, $borderKey);

        $numFmtId = 0;
        if (! empty($gaya['fmt'])) {
            $idx = $this->daftar($this->numFmts, $gaya['fmt']);
            $numFmtId = 164 + $idx;
        }

        $xfKey = implode('|', [
            $fontId, $borderId, $numFmtId,
            $gaya['h'] ?? '', $gaya['v'] ?? '', (int) ($gaya['wrap'] ?? 0),
        ]);

        return $this->daftar($this->xfs, $xfKey);
    }

    public function fontRich(array $gaya): string
    {
        $x = '';
        if (! empty($gaya['b'])) {
            $x .= '<b/>';
        }
        if (! empty($gaya['i'])) {
            $x .= '<i/>';
        }
        $x .= '<sz val="'.(int) ($gaya['sz'] ?? 11).'"/>';
        $x .= isset($gaya['color']) ? '<color rgb="'.$gaya['color'].'"/>' : '<color theme="1"/>';
        $x .= '<rFont val="Arial"/><family val="2"/>';

        return $x;
    }

    public static function esc(string $s): string
    {
        // buang karakter kontrol yang tidak sah di XML
        $s = (string) preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $s);

        return htmlspecialchars($s, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    public static function namaKolom(int $n): string
    {
        $s = '';
        while ($n > 0) {
            $m = ($n - 1) % 26;
            $s = chr(65 + $m).$s;
            $n = intdiv($n - 1, 26);
        }

        return $s;
    }

    private function daftar(array &$daftar, string $kunci): int
    {
        $i = array_search($kunci, $daftar, true);
        if ($i === false) {
            $daftar[] = $kunci;
            $i = count($daftar) - 1;
        }

        return $i;
    }

    private function namaSheetUnik(string $nama): string
    {
        $nama = trim((string) preg_replace('/[\\\\\/\?\*\[\]:]/u', ' ', $nama));
        $nama = trim((string) preg_replace('/\s+/u', ' ', $nama));
        $nama = $nama !== '' ? mb_substr($nama, 0, 31) : 'Sheet';

        $dipakai = array_map(fn ($s) => mb_strtolower($s->nama), $this->sheets);
        $kandidat = $nama;
        $i = 2;
        while (in_array(mb_strtolower($kandidat), $dipakai, true)) {
            $akhiran = ' '.$i++;
            $kandidat = mb_substr($nama, 0, 31 - mb_strlen($akhiran)).$akhiran;
        }

        return $kandidat;
    }

    private function stylesXml(): string
    {
        $x = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">';

        if ($this->numFmts !== []) {
            $x .= '<numFmts count="'.count($this->numFmts).'">';
            foreach ($this->numFmts as $i => $kode) {
                $x .= '<numFmt numFmtId="'.(164 + $i).'" formatCode="'.self::esc($kode).'"/>';
            }
            $x .= '</numFmts>';
        }

        $x .= '<fonts count="'.count($this->fonts).'">';
        foreach ($this->fonts as $kunci) {
            [$sz, $b, $i, $warna] = explode('|', $kunci);
            $x .= '<font>'.($b ? '<b/>' : '').($i ? '<i/>' : '').'<sz val="'.$sz.'"/>'
                .($warna !== '' ? '<color rgb="'.$warna.'"/>' : '<color theme="1"/>')
                .'<name val="Arial"/><family val="2"/></font>';
        }
        $x .= '</fonts>';

        $x .= '<fills count="2"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill></fills>';

        $x .= '<borders count="'.count($this->borders).'">';
        foreach ($this->borders as $kunci) {
            [$l, $r, $t, $b] = explode('|', $kunci);
            $x .= '<border>'
                .$this->sisiGaris('left', $l).$this->sisiGaris('right', $r)
                .$this->sisiGaris('top', $t).$this->sisiGaris('bottom', $b)
                .'<diagonal/></border>';
        }
        $x .= '</borders>';

        $x .= '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>';

        $x .= '<cellXfs count="'.count($this->xfs).'">';
        foreach ($this->xfs as $kunci) {
            [$font, $border, $fmt, $h, $v, $wrap] = explode('|', $kunci);
            $x .= '<xf numFmtId="'.$fmt.'" fontId="'.$font.'" fillId="0" borderId="'.$border.'" xfId="0"'
                .' applyFont="1"'.($fmt !== '0' ? ' applyNumberFormat="1"' : '').($border !== '0' ? ' applyBorder="1"' : '');

            if ($h !== '' || $v !== '' || $wrap === '1') {
                $x .= ' applyAlignment="1"><alignment'
                    .($h !== '' ? ' horizontal="'.$h.'"' : '')
                    .($v !== '' ? ' vertical="'.$v.'"' : '')
                    .($wrap === '1' ? ' wrapText="1"' : '').'/></xf>';
            } else {
                $x .= '/>';
            }
        }
        $x .= '</cellXfs>';

        $x .= '<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>';
        $x .= '</styleSheet>';

        return $x;
    }

    private function sisiGaris(string $sisi, string $gaya): string
    {
        return $gaya === ''
            ? '<'.$sisi.'/>'
            : '<'.$sisi.' style="'.$gaya.'"><color auto="1"/></'.$sisi.'>';
    }
}
