<?php

namespace App\Services\Export;

/**
 * Satu lembar kerja untuk MiniXlsx. Baris dan kolom dimulai dari 1.
 */
final class MiniSheet
{
    private array $sel = [];       // [baris][kolom] => ['v'=>..., 'gaya'=>[...]]
    private array $garis = [];     // [baris][kolom] => ['l'=>,'r'=>,'t'=>,'b'=>]
    private array $gabung = [];
    private array $lebar = [];
    private array $tinggi = [];
    private array $gambar = [];    // [['b','k','path','ext','w','h','offX','offY'], ...] ukuran dalam piksel

    public function __construct(private MiniXlsx $buku, public readonly string $nama)
    {
    }

    /**
     * Isi sel. $nilai: teks, angka, atau teks kaya = list [teks, gayaRun]
     */
    public function isi(int $baris, int $kolom, string|int|float|array|null $nilai, array $gaya = []): void
    {
        $this->sel[$baris][$kolom] = ['v' => $nilai, 'gaya' => $gaya];
    }

    /** Gabungkan sel dan beri gaya/nilai pada sel kiri-atas; sel lain tetap ada untuk garis tepi */
    public function gabung(int $b1, int $k1, int $b2, int $k2, string|int|float|array|null $nilai = null, array $gaya = []): void
    {
        if ($b1 !== $b2 || $k1 !== $k2) {
            $this->gabung[] = MiniXlsx::namaKolom($k1).$b1.':'.MiniXlsx::namaKolom($k2).$b2;
        }

        for ($b = $b1; $b <= $b2; $b++) {
            for ($k = $k1; $k <= $k2; $k++) {
                if (! isset($this->sel[$b][$k])) {
                    $this->sel[$b][$k] = ['v' => null, 'gaya' => $gaya];
                } else {
                    $this->sel[$b][$k]['gaya'] = $gaya;
                }
            }
        }
        $this->sel[$b1][$k1]['v'] = $nilai;
    }

    /**
     * Garis tepi pada sebuah rentang.
     * $mode 'semua' = tiap sel dikelilingi, 'luar' = hanya sisi terluar rentang.
     */
    public function garis(int $b1, int $k1, int $b2, int $k2, string $gaya = 'thin', string $mode = 'luar'): void
    {
        for ($b = $b1; $b <= $b2; $b++) {
            for ($k = $k1; $k <= $k2; $k++) {
                if ($mode === 'semua' || $k === $k1) {
                    $this->garis[$b][$k]['l'] = $gaya;
                }
                if ($mode === 'semua' || $k === $k2) {
                    $this->garis[$b][$k]['r'] = $gaya;
                }
                if ($mode === 'semua' || $b === $b1) {
                    $this->garis[$b][$k]['t'] = $gaya;
                }
                if ($mode === 'semua' || $b === $b2) {
                    $this->garis[$b][$k]['b'] = $gaya;
                }
                if (! isset($this->sel[$b][$k])) {
                    $this->sel[$b][$k] = ['v' => null, 'gaya' => []];
                }
            }
        }
    }

    /** Tempelkan gambar (PNG/JPG) pada sel; $lebar/$tinggi dalam piksel, $geserX/$geserY jarak dari sudut sel */
    public function gambar(int $baris, int $kolom, string $path, int $lebar, int $tinggi, int $geserX = 0, int $geserY = 0): void
    {
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION)) === 'png' ? 'png' : 'jpg';
        $this->gambar[] = ['b' => $baris, 'k' => $kolom, 'path' => $path, 'ext' => $ext, 'w' => $lebar, 'h' => $tinggi, 'x' => $geserX, 'y' => $geserY];
    }

    public function daftarGambar(): array
    {
        return $this->gambar;
    }

    public function lebarKolom(int $kolom, float $lebar): void
    {
        $this->lebar[$kolom] = $lebar;
    }

    public function tinggiBaris(int $baris, float $tinggi): void
    {
        $this->tinggi[$baris] = $tinggi;
    }

    public function xml(bool $terpilih): string
    {
        ksort($this->sel);
        $maksB = 1;
        $maksK = 1;
        foreach ($this->sel as $b => $baris) {
            $maksB = max($maksB, $b);
            foreach (array_keys($baris) as $k) {
                $maksK = max($maksK, $k);
            }
        }

        $x = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            .'<sheetPr><pageSetUpPr fitToPage="1"/></sheetPr>'
            .'<dimension ref="A1:'.MiniXlsx::namaKolom($maksK).$maksB.'"/>'
            .'<sheetViews><sheetView showGridLines="0"'.($terpilih ? ' tabSelected="1"' : '').' workbookViewId="0"/></sheetViews>'
            .'<sheetFormatPr defaultRowHeight="15"/>';

        if ($this->lebar !== []) {
            ksort($this->lebar);
            $x .= '<cols>';
            foreach ($this->lebar as $k => $w) {
                $x .= '<col min="'.$k.'" max="'.$k.'" width="'.$w.'" customWidth="1"/>';
            }
            $x .= '</cols>';
        }

        $x .= '<sheetData>';
        $barisAda = array_unique(array_merge(array_keys($this->sel), array_keys($this->tinggi)));
        sort($barisAda);
        foreach ($barisAda as $b) {
            $x .= '<row r="'.$b.'"'.(isset($this->tinggi[$b]) ? ' ht="'.$this->tinggi[$b].'" customHeight="1"' : '').'>';
            $kolom = $this->sel[$b] ?? [];
            ksort($kolom);
            foreach ($kolom as $k => $s) {
                $x .= $this->selXml($b, $k, $s);
            }
            $x .= '</row>';
        }
        $x .= '</sheetData>';

        if ($this->gabung !== []) {
            $x .= '<mergeCells count="'.count($this->gabung).'">';
            foreach ($this->gabung as $m) {
                $x .= '<mergeCell ref="'.$m.'"/>';
            }
            $x .= '</mergeCells>';
        }

        $x .= '<printOptions horizontalCentered="1"/>'
            .'<pageMargins left="0.5" right="0.5" top="0.6" bottom="0.6" header="0.3" footer="0.3"/>'
            .'<pageSetup paperSize="9" orientation="portrait" fitToWidth="1" fitToHeight="0"/>'
            .($this->gambar !== [] ? '<drawing r:id="rId1"/>' : '')
            .'</worksheet>';

        return $x;
    }

    private function selXml(int $b, int $k, array $s): string
    {
        $ref = MiniXlsx::namaKolom($k).$b;
        $gaya = $s['gaya'];
        $v = $s['v'];

        // gaya sel kaya = gaya dasar sel; tiap run membawa gaya sendiri
        $rich = is_array($v);
        $xf = $this->buku->xf($gaya, $this->garis[$b][$k] ?? []);
        $atr = ' r="'.$ref.'"'.($xf > 0 ? ' s="'.$xf.'"' : '');

        if ($v === null || $v === '') {
            return '<c'.$atr.'/>';
        }

        if ($rich) {
            $x = '<c'.$atr.' t="inlineStr"><is>';
            foreach ($v as [$teks, $gayaRun]) {
                $x .= '<r><rPr>'.$this->buku->fontRich($gayaRun + $gaya).'</rPr>'
                    .'<t xml:space="preserve">'.MiniXlsx::esc($teks).'</t></r>';
            }

            return $x.'</is></c>';
        }

        if (is_int($v)) {
            return '<c'.$atr.'><v>'.$v.'</v></c>';
        }
        if (is_float($v)) {
            // hindari notasi ilmiah (2.3E+7) pada angka besar
            return '<c'.$atr.'><v>'.rtrim(rtrim(number_format($v, 2, '.', ''), '0'), '.').'</v></c>';
        }

        return '<c'.$atr.' t="inlineStr"><is><t xml:space="preserve">'.MiniXlsx::esc((string) $v).'</t></is></c>';
    }
}
