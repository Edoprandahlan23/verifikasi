<?php

namespace App\Services\Export;

/**
 * Angka menjadi kata dalam bahasa Indonesia.
 * Contoh: 15995000 -> "Lima belas juta sembilan ratus sembilan puluh lima ribu rupiah"
 */
final class Terbilang
{
    private const SATUAN = [
        '', 'satu', 'dua', 'tiga', 'empat', 'lima', 'enam',
        'tujuh', 'delapan', 'sembilan', 'sepuluh', 'sebelas',
    ];

    private const SKALA = [
        1_000_000_000_000 => 'triliun',
        1_000_000_000 => 'miliar',
        1_000_000 => 'juta',
    ];

    public static function rupiah(float|int|string $nilai): string
    {
        $n = (int) round((float) $nilai);

        if ($n === 0) {
            return 'Nol rupiah';
        }

        return ucfirst(self::angka($n)).' rupiah';
    }

    public static function angka(int $n): string
    {
        if ($n < 0) {
            return 'minus '.self::angka(-$n);
        }
        if ($n < 12) {
            return self::SATUAN[$n];
        }
        if ($n < 20) {
            return self::SATUAN[$n - 10].' belas';
        }
        if ($n < 100) {
            return self::SATUAN[intdiv($n, 10)].' puluh'.self::sisa($n % 10);
        }
        if ($n < 200) {
            return 'seratus'.self::sisa($n - 100);
        }
        if ($n < 1000) {
            return self::SATUAN[intdiv($n, 100)].' ratus'.self::sisa($n % 100);
        }
        if ($n < 2000) {
            return 'seribu'.self::sisa($n - 1000);
        }
        if ($n < 1_000_000) {
            return self::angka(intdiv($n, 1000)).' ribu'.self::sisa($n % 1000);
        }

        foreach (self::SKALA as $batas => $nama) {
            if ($n >= $batas) {
                return self::angka(intdiv($n, $batas)).' '.$nama.self::sisa($n % $batas);
            }
        }

        return (string) $n;
    }

    private static function sisa(int $n): string
    {
        return $n > 0 ? ' '.self::angka($n) : '';
    }
}
