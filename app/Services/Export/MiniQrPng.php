<?php

namespace App\Services\Export;

use RuntimeException;

/**
 * Generator QR Code PNG ringan tanpa dependensi eksternal (ISO/IEC 18004, Byte mode, ECC-L).
 * Mendukung payload hingga ~271 byte (cukup untuk URL verifikasi dokumen).
 */
final class MiniQrPng
{
    /** Kapasitas byte maksimum ECC-L untuk versi 1..10. */
    private const KAPASITAS = [
        1 => 17, 2 => 32, 3 => 53, 4 => 78, 5 => 106,
        6 => 134, 7 => 154, 8 => 192, 9 => 230, 10 => 271,
    ];

    /** Total codeword data & ECC per blok untuk ECC-L versi 1..10: [dataTotal, eccPerBlock, numBlocksGroup1, dataGroup1, numBlocksGroup2, dataGroup2]. */
    private const SPEK = [
        1 => [19, 7, 1, 19, 0, 0],
        2 => [34, 10, 1, 34, 0, 0],
        3 => [55, 15, 1, 55, 0, 0],
        4 => [80, 20, 1, 80, 0, 0],
        5 => [108, 26, 1, 108, 0, 0],
        6 => [136, 18, 2, 68, 0, 0],
        7 => [156, 20, 2, 78, 0, 0],
        8 => [194, 24, 2, 97, 0, 0],
        9 => [232, 30, 2, 116, 0, 0],
        10 => [274, 18, 2, 68, 2, 69],
    ];

    private const ALIGNMENT = [
        1 => [],
        2 => [6, 18],
        3 => [6, 22],
        4 => [6, 26],
        5 => [6, 30],
        6 => [6, 34],
        7 => [6, 22, 38],
        8 => [6, 24, 42],
        9 => [6, 26, 46],
        10 => [6, 28, 50],
    ];

    /** Menghasilkan file PNG sementara dan mengembalikan path-nya. */
    public static function buat(string $teks, int $skala = 4, int $margin = 2): string
    {
        if (! extension_loaded('gd')) {
            throw new RuntimeException('Ekstensi GD diperlukan untuk membuat QR Code PNG.');
        }

        $matriks = self::matriks($teks);
        $ukuran = count($matriks);
        $dim = ($ukuran + $margin * 2) * $skala;

        $img = imagecreatetruecolor($dim, $dim);
        $putih = imagecolorallocate($img, 255, 255, 255);
        $hitam = imagecolorallocate($img, 17, 24, 39);
        imagefill($img, 0, 0, $putih);

        for ($y = 0; $y < $ukuran; $y++) {
            for ($x = 0; $x < $ukuran; $x++) {
                if ($matriks[$y][$x] === 1) {
                    $px = ($x + $margin) * $skala;
                    $py = ($y + $margin) * $skala;
                    imagefilledrectangle($img, $px, $py, $px + $skala - 1, $py + $skala - 1, $hitam);
                }
            }
        }

        $path = tempnam(sys_get_temp_dir(), 'qr').'.png';
        imagepng($img, $path);
        imagedestroy($img);

        return $path;
    }

    /** @return array<int, array<int, int>> */
    public static function matriks(string $teks): array
    {
        $len = strlen($teks);
        $versi = null;
        foreach (self::KAPASITAS as $v => $kap) {
            if ($len <= $kap) {
                $versi = $v;
                break;
            }
        }
        if ($versi === null) {
            throw new RuntimeException('Teks QR Code terlalu panjang (maks. 271 byte).');
        }

        $spek = self::SPEK[$versi];
        $bits = self::encodeData($teks, $versi, $spek[0]);
        $codewords = self::bitsToBytes($bits);
        $finalBytes = self::interleaveAndEcc($codewords, $spek);

        $size = 17 + $versi * 4;
        $grid = array_fill(0, $size, array_fill(0, $size, -1));
        $reserved = array_fill(0, $size, array_fill(0, $size, false));

        self::placeFinder($grid, $reserved, 0, 0);
        self::placeFinder($grid, $reserved, $size - 7, 0);
        self::placeFinder($grid, $reserved, 0, $size - 7);
        self::placeTiming($grid, $reserved, $size);
        self::placeAlignment($grid, $reserved, self::ALIGNMENT[$versi]);
        self::reserveFormatAndVersion($grid, $reserved, $size, $versi);

        self::placeData($grid, $reserved, $finalBytes, $size);

        // Gunakan mask pattern 0 ((r + c) % 2 === 0) dan tulis format info ECC-L + mask 0
        $mask = 0;
        for ($r = 0; $r < $size; $r++) {
            for ($c = 0; $c < $size; $c++) {
                if (! $reserved[$r][$c] && (($r + $c) % 2 === 0)) {
                    $grid[$r][$c] ^= 1;
                }
            }
        }

        self::writeFormatInfo($grid, $size, $mask);
        if ($versi >= 7) {
            self::writeVersionInfo($grid, $size, $versi);
        }

        return $grid;
    }

    private static function encodeData(string $teks, int $versi, int $totalDataBytes): string
    {
        $bits = '0100'; // Byte mode
        $ccLen = $versi >= 10 ? 16 : 8;
        $bits .= str_pad(decbin(strlen($teks)), $ccLen, '0', STR_PAD_LEFT);

        for ($i = 0; $i < strlen($teks); $i++) {
            $bits .= str_pad(decbin(ord($teks[$i])), 8, '0', STR_PAD_LEFT);
        }

        $maxBits = $totalDataBytes * 8;
        $terminator = min(4, $maxBits - strlen($bits));
        $bits .= str_repeat('0', $terminator);

        while (strlen($bits) % 8 !== 0) {
            $bits .= '0';
        }

        $padBytes = ['11101100', '00010001'];
        $idx = 0;
        while (strlen($bits) < $maxBits) {
            $bits .= $padBytes[$idx % 2];
            $idx++;
        }

        return $bits;
    }

    /** @return array<int, int> */
    private static function bitsToBytes(string $bits): array
    {
        $bytes = [];
        for ($i = 0; $i < strlen($bits); $i += 8) {
            $bytes[] = bindec(substr($bits, $i, 8));
        }

        return $bytes;
    }

    /** @return array<int, int> */
    private static function interleaveAndEcc(array $data, array $spek): array
    {
        [, $eccLen, $g1Count, $g1Size, $g2Count, $g2Size] = $spek;

        $blocks = [];
        $eccBlocks = [];
        $offset = 0;

        for ($i = 0; $i < $g1Count; $i++) {
            $b = array_slice($data, $offset, $g1Size);
            $offset += $g1Size;
            $blocks[] = $b;
            $eccBlocks[] = self::rsEncode($b, $eccLen);
        }
        for ($i = 0; $i < $g2Count; $i++) {
            $b = array_slice($data, $offset, $g2Size);
            $offset += $g2Size;
            $blocks[] = $b;
            $eccBlocks[] = self::rsEncode($b, $eccLen);
        }

        $out = [];
        $maxData = max($g1Size, $g2Size);
        for ($i = 0; $i < $maxData; $i++) {
            foreach ($blocks as $b) {
                if (isset($b[$i])) {
                    $out[] = $b[$i];
                }
            }
        }
        for ($i = 0; $i < $eccLen; $i++) {
            foreach ($eccBlocks as $eb) {
                $out[] = $eb[$i];
            }
        }

        return $out;
    }

    /** @return array<int, int> */
    private static function rsEncode(array $data, int $eccLen): array
    {
        static $exp = null;
        static $log = null;
        if ($exp === null) {
            $exp = array_fill(0, 512, 0);
            $log = array_fill(0, 256, 0);
            $x = 1;
            for ($i = 0; $i < 255; $i++) {
                $exp[$i] = $x;
                $log[$x] = $i;
                $x <<= 1;
                if ($x & 0x100) {
                    $x ^= 0x11D;
                }
            }
            for ($i = 255; $i < 512; $i++) {
                $exp[$i] = $exp[$i - 255];
            }
        }

        $gen = [1];
        for ($i = 0; $i < $eccLen; $i++) {
            $next = array_fill(0, count($gen) + 1, 0);
            $factor = $exp[$i];
            foreach ($gen as $j => $coef) {
                $next[$j] ^= $coef;
                if ($coef !== 0) {
                    $next[$j + 1] ^= $exp[$log[$coef] + $log[$factor]];
                }
            }
            $gen = $next;
        }

        $res = array_merge($data, array_fill(0, $eccLen, 0));
        $n = count($data);
        for ($i = 0; $i < $n; $i++) {
            $coef = $res[$i];
            if ($coef !== 0) {
                for ($j = 0; $j < count($gen); $j++) {
                    if ($gen[$j] !== 0) {
                        $res[$i + $j] ^= $exp[$log[$gen[$j]] + $log[$coef]];
                    }
                }
            }
        }

        return array_slice($res, $n);
    }

    private static function placeFinder(array &$grid, array &$reserved, int $row, int $col): void
    {
        for ($r = -1; $r <= 7; $r++) {
            for ($c = -1; $c <= 7; $c++) {
                $rr = $row + $r;
                $cc = $col + $c;
                if ($rr < 0 || $cc < 0 || $rr >= count($grid) || $cc >= count($grid)) {
                    continue;
                }
                $reserved[$rr][$cc] = true;
                if ($r === -1 || $r === 7 || $c === -1 || $c === 7) {
                    $grid[$rr][$cc] = 0;
                } elseif ($r === 0 || $r === 6 || $c === 0 || $c === 6 || ($r >= 2 && $r <= 4 && $c >= 2 && $c <= 4)) {
                    $grid[$rr][$cc] = 1;
                } else {
                    $grid[$rr][$cc] = 0;
                }
            }
        }
    }

    private static function placeTiming(array &$grid, array &$reserved, int $size): void
    {
        for ($i = 8; $i < $size - 8; $i++) {
            $val = ($i % 2 === 0) ? 1 : 0;
            $grid[6][$i] = $val;
            $reserved[6][$i] = true;
            $grid[$i][6] = $val;
            $reserved[$i][6] = true;
        }
    }

    private static function placeAlignment(array &$grid, array &$reserved, array $coords): void
    {
        foreach ($coords as $r) {
            foreach ($coords as $c) {
                if ($reserved[$r][$c]) {
                    continue;
                }
                for ($dr = -2; $dr <= 2; $dr++) {
                    for ($dc = -2; $dc <= 2; $dc++) {
                        $reserved[$r + $dr][$c + $dc] = true;
                        $grid[$r + $dr][$c + $dc] = (max(abs($dr), abs($dc)) !== 1) ? 1 : 0;
                    }
                }
            }
        }
    }

    private static function reserveFormatAndVersion(array &$grid, array &$reserved, int $size, int $versi): void
    {
        for ($i = 0; $i < 9; $i++) {
            $reserved[8][$i] = true;
            $reserved[$i][8] = true;
        }
        for ($i = 0; $i < 8; $i++) {
            $reserved[8][$size - 1 - $i] = true;
            $reserved[$size - 1 - $i][8] = true;
        }
        $grid[$size - 8][8] = 1;
        $reserved[$size - 8][8] = true;

        if ($versi >= 7) {
            for ($i = 0; $i < 6; $i++) {
                for ($j = 0; $j < 3; $j++) {
                    $reserved[$i][$size - 11 + $j] = true;
                    $reserved[$size - 11 + $j][$i] = true;
                }
            }
        }
    }

    private static function placeData(array &$grid, array $reserved, array $bytes, int $size): void
    {
        $bitIdx = 0;
        $totalBits = count($bytes) * 8;
        $dir = -1;
        $col = $size - 1;

        while ($col > 0) {
            if ($col === 6) {
                $col--;
            }
            for ($step = 0; $step < $size; $step++) {
                $row = $dir === -1 ? ($size - 1 - $step) : $step;
                for ($c = 0; $c < 2; $c++) {
                    $cc = $col - $c;
                    if ($reserved[$row][$cc]) {
                        continue;
                    }
                    $bit = 0;
                    if ($bitIdx < $totalBits) {
                        $byte = $bytes[(int) ($bitIdx / 8)];
                        $bit = ($byte >> (7 - ($bitIdx % 8))) & 1;
                        $bitIdx++;
                    }
                    $grid[$row][$cc] = $bit;
                }
            }
            $dir *= -1;
            $col -= 2;
        }
    }

    private static function writeFormatInfo(array &$grid, int $size, int $mask): void
    {
        // ECC-L (01) + mask (000) -> BCH + XOR 0x5412 = 0x77C4 (111011111000100)
        $format = match ($mask) {
            0 => 0b111011111000100,
            default => 0b111011111000100,
        };

        for ($i = 0; $i < 15; $i++) {
            $bit = ($format >> $i) & 1;
            if ($i < 6) {
                $grid[$i][8] = $bit;
            } elseif ($i < 8) {
                $grid[$i + 1][8] = $bit;
            } else {
                $grid[$size - 15 + $i][8] = $bit;
            }

            if ($i < 8) {
                $grid[8][$size - 1 - $i] = $bit;
            } elseif ($i < 9) {
                $grid[8][15 - $i] = $bit;
            } else {
                $grid[8][14 - $i] = $bit;
            }
        }
    }

    private static function writeVersionInfo(array &$grid, int $size, int $versi): void
    {
        $table = [
            7 => 0x07C94,
            8 => 0x085BC,
            9 => 0x09A99,
            10 => 0x0A4D3,
        ];
        $bits = $table[$versi] ?? 0;
        for ($i = 0; $i < 18; $i++) {
            $bit = ($bits >> $i) & 1;
            $r = (int) ($i / 3);
            $c = $size - 11 + ($i % 3);
            $grid[$r][$c] = $bit;
            $grid[$c][$r] = $bit;
        }
    }
}
