<?php

namespace App\Services\Export;

use RuntimeException;
use ZipArchive;

/**
 * Lembar Verifikasi dalam Word, meniru contoh "LEMBAR VERIFIKASI PPK - LS NON-KONTRAKTUAL":
 * judul dengan garis bawah, blok Kegiatan/MAK/Jumlah (+terbilang)/Pelaksana,
 * tabel Kelengkapan Dokumen dengan kolom Cek List dan Keterangan, lalu tanda tangan.
 *
 * Input: array dari LembarData::dari().  $kunci: 'ppk' atau 'ppspm'.
 */
final class LembarDocx
{
    private const LEBAR_TABEL = 9519;

    /** Gambar specimen yang dipakai dokumen yang sedang dibuat: [['rid','path','ext'], ...] */
    private static array $media = [];

    /** @return string path berkas sementara (hapus setelah dikirim) */
    public static function buat(array $d, string $kunci): string
    {
        $l = $d['lembar'][$kunci] ?? throw new RuntimeException('Lembar tidak ditemukan.');
        self::$media = [];

        $body = self::judul($l['judul'], mb_strtoupper($d['jenis']))
            .self::kosong()
            .self::tabelIdentitas($d)
            .self::kosong()   // pemisah wajib: dua tabel berurutan akan menyatu di Word
            .self::tabelDokumen($l)
            .self::kosong()
            .self::blokCatatan($l['catatan'])
            .self::tabelTtd($l['ttd'])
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

        $path = tempnam(sys_get_temp_dir(), 'lv');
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
            throw new RuntimeException('Gagal menyimpan berkas Word.');
        }

        return $path;
    }

    // ------------------------------------------------------------ bagian-bagian

    private static function judul(string $judul, string $subjudul): string
    {
        // subjudul mengecil bila panjang supaya tetap satu baris
        $ukuran = match (true) {
            mb_strlen($subjudul) <= 20 => 28,
            mb_strlen($subjudul) <= 28 => 22,
            default => 18,
        };
        $ukuranJudul = mb_strlen($judul) > 22 ? 36 : 40;

        return '<w:p><w:pPr><w:pBdr><w:bottom w:val="single" w:sz="6" w:space="1" w:color="auto"/></w:pBdr>'
            .'<w:tabs><w:tab w:val="right" w:pos="9070"/></w:tabs><w:ind w:right="-46"/></w:pPr>'
            .self::run($judul, ['b' => true, 'sz' => $ukuranJudul])
            .'<w:r><w:tab/></w:r>'
            .self::run($subjudul, ['b' => true, 'sz' => $ukuran, 'color' => '4472C4'])
            .'</w:p>';
    }

    private static function tabelIdentitas(array $d): string
    {
        $lebar = [1413, 283, 7797];

        $baris = [
            ['Kegiatan', [$d['kegiatan']], 640],
            ['MAK', [$d['mak'] !== '' ? $d['mak'] : '-'], 423],
            ['Jumlah', [$d['nominal_teks'], '('.$d['terbilang'].')'], 0],
            ['', [''], 0],
            ['Pelaksana', [$d['pelaksana'] !== '' ? $d['pelaksana'] : '-'], 0],
        ];

        $x = '<w:tbl><w:tblPr><w:tblW w:w="9493" w:type="dxa"/>'
            .'<w:tblBorders>'.self::garisTabel('none').'</w:tblBorders>'
            .'<w:tblLayout w:type="fixed"/></w:tblPr>'
            .'<w:tblGrid>'.implode('', array_map(fn ($w) => '<w:gridCol w:w="'.$w.'"/>', $lebar)).'</w:tblGrid>';

        foreach ($baris as [$label, $isi, $tinggi]) {
            $x .= '<w:tr>'.($tinggi ? '<w:trPr><w:cantSplit/><w:trHeight w:val="'.$tinggi.'"/></w:trPr>' : '<w:trPr><w:cantSplit/></w:trPr>');
            $x .= self::sel($lebar[0], self::para(self::run($label)));
            $x .= self::sel($lebar[1], self::para($label !== '' ? self::run(':') : ''));

            $paras = '';
            foreach ($isi as $baris1) {
                $paras .= self::para(self::run($baris1), $label === 'Kegiatan' ? ['jc' => 'both'] : []);
            }
            $x .= self::sel($lebar[2], $paras);
            $x .= '</w:tr>';
        }

        return $x.'</w:tbl>';
    }

    private static function tabelDokumen(array $l): string
    {
        $n = count($l['kolom']);
        $grup = $l['grup'] ?? 'Cek List';

        // lebar kolom: total tetap 9519 twips
        if ($n <= 2) {
            $lebarNo = 704;
            $lebarDok = 3827;
            $lebarCek = [1276, 1418];
            $lebarKet = self::LEBAR_TABEL - $lebarNo - $lebarDok - array_sum($lebarCek);
        } else {
            $lebarNo = 640;
            $lebarDok = 2700;
            // lebar tiap kolom mengikuti panjang labelnya (huruf 9pt) agar "Verifikator" tidak terpotong
            $lebarCek = array_map(fn ($k) => max(900, mb_strlen($k['label']) * 110 + 260), $l['kolom']);
            $lebarKet = self::LEBAR_TABEL - $lebarNo - $lebarDok - array_sum($lebarCek);
        }

        $kolomGrid = array_merge([$lebarNo, $lebarDok], $lebarCek, [$lebarKet]);

        $x = '<w:tbl><w:tblPr><w:tblW w:w="'.self::LEBAR_TABEL.'" w:type="dxa"/>'
            .'<w:tblBorders>'.self::garisTabel('single').'</w:tblBorders>'
            .'<w:tblLayout w:type="fixed"/></w:tblPr>'
            .'<w:tblGrid>'.implode('', array_map(fn ($w) => '<w:gridCol w:w="'.$w.'"/>', $kolomGrid)).'</w:tblGrid>';

        // kepala tabel, dua baris
        $tebal = ['b' => true];
        $x .= '<w:tr><w:trPr><w:cantSplit/><w:trHeight w:val="300"/><w:tblHeader/></w:trPr>'
            .self::sel($lebarNo, self::para(self::run('No.', $tebal), ['jc' => 'center']), ['vMerge' => 'restart', 'v' => 'center'])
            .self::sel($lebarDok, self::para(self::run('Kelengkapan Dokumen', $tebal), ['jc' => 'center']), ['vMerge' => 'restart', 'v' => 'center'])
            .self::sel(array_sum($lebarCek), self::para(self::run($grup, $tebal), ['jc' => 'center']), ['span' => $n, 'v' => 'center'])
            .self::sel($lebarKet, self::para(self::run('Keterangan', $tebal), ['jc' => 'center']), ['vMerge' => 'restart', 'v' => 'center'])
            .'</w:tr>';

        $x .= '<w:tr><w:trPr><w:cantSplit/><w:trHeight w:val="300"/><w:tblHeader/></w:trPr>'
            .self::sel($lebarNo, self::para(''), ['vMerge' => 'lanjut'])
            .self::sel($lebarDok, self::para(''), ['vMerge' => 'lanjut']);
        foreach ($l['kolom'] as $i => $kol) {
            $x .= self::sel($lebarCek[$i], self::para(self::run($kol['label'], $tebal + ['sz' => $n > 2 ? 18 : 22]), ['jc' => 'center']), ['v' => 'center']);
        }
        $x .= self::sel($lebarKet, self::para(''), ['vMerge' => 'lanjut']).'</w:tr>';

        // isi
        foreach ($l['baris'] as $item) {
            $x .= '<w:tr><w:trPr><w:cantSplit/><w:trHeight w:val="400"/></w:trPr>'
                .self::sel($lebarNo, self::para(self::run((string) $item['no']), ['jc' => 'center']), ['v' => 'center'])
                .self::sel($lebarDok, self::para(self::run($item['dokumen'])), ['v' => 'center']);

            foreach ($l['kolom'] as $i => $kol) {
                $tanda = $kol['key'] ? ($item['tanda'][$kol['key']] ?? '') : '';
                $x .= self::sel($lebarCek[$i], self::para($tanda !== '' ? self::run($tanda, ['b' => true]) : '', ['jc' => 'center']), ['v' => 'center']);
            }

            $x .= self::sel($lebarKet, self::para($item['ket'] !== '' ? self::run($item['ket'], ['sz' => 18]) : ''), ['v' => 'center']);
            $x .= '</w:tr>';
        }

        return $x.'</w:tbl>';
    }

    private static function blokCatatan(string $catatan): string
    {
        if (trim($catatan) === '') {
            return '';
        }

        $x = self::para(self::run('Catatan :', ['b' => true]));
        foreach (preg_split('/\R/u', $catatan) as $baris) {
            $x .= self::para(self::run($baris, ['sz' => 20]));
        }

        return $x.self::kosong();
    }

    private static function tabelTtd(array $ttd): string
    {
        $x = '<w:tbl><w:tblPr><w:tblW w:w="9016" w:type="dxa"/>'
            .'<w:tblBorders>'.self::garisTabel('none').'</w:tblBorders>'
            .'<w:tblLayout w:type="fixed"/></w:tblPr>'
            .'<w:tblGrid><w:gridCol w:w="4508"/><w:gridCol w:w="4508"/></w:tblGrid><w:tr><w:trPr><w:cantSplit/></w:trPr>';

        foreach ($ttd as $t) {
            $ruang = ! empty($t['gambar'])
                ? self::para(self::gambar($t['gambar'], (int) $t['lebar'], (int) $t['tinggi'])).self::para('')
                : str_repeat(self::para(''), 5);

            $isi = self::para(self::run($t['jabatan']))
                .$ruang
                .self::para(self::run($t['nama']));
            $x .= self::sel(4508, $isi);
        }

        return $x.'</w:tr></w:tbl>';
    }

    // ---------------------------------------------------------------- pembantu

    /** Gambar sebaris (lebar/tinggi dalam piksel) */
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
        if (! empty($o['jc'])) {
            $ppr = '<w:pPr><w:jc w:val="'.$o['jc'].'"/></w:pPr>';
        }

        return '<w:p>'.$ppr.$runs.'</w:p>';
    }

    /** Satu run teks; baris baru ("\n") menjadi <w:br/> */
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

        $isi = '';
        foreach (explode("\n", $teks) as $i => $bagian) {
            if ($i > 0) {
                $isi .= '<w:br/>';
            }
            $isi .= '<w:t xml:space="preserve">'.self::esc($bagian).'</w:t>';
        }

        return '<w:r>'.($rpr !== '' ? '<w:rPr>'.$rpr.'</w:rPr>' : '').$isi.'</w:r>';
    }

    /** Sel tabel. $o: span (gridSpan), vMerge (restart|lanjut), v (vAlign) */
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
