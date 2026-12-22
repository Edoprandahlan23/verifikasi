<?php

namespace App\Services\Export;

/**
 * Lembar Verifikasi dalam Excel, meniru contoh "PPSPM GUP" dan "PPK GUP":
 * kotak judul, identitas (Divisi/Bidang/Kegiatan/Kode/Jumlah/Pelaksana/BPP),
 * tabel Kelengkapan Dokumen, baris Paraf & Tanggal, dan kotak Catatan.
 *
 * Input: array dari LembarData::dari().
 */
final class LembarXlsx
{
    private const FMT_RUPIAH = '_-[$Rp-421]* #,##0_-;\-[$Rp-421]* #,##0_-;_-[$Rp-421]* "-"_-;_-@_-';

    /** @return string path berkas sementara (hapus setelah dikirim) */
    public static function buat(array $d): string
    {
        $buku = new MiniXlsx();

        foreach ($d['lembar'] as $kunci => $lembar) {
            self::sheet($buku, $d, $kunci, $lembar);
        }

        $path = tempnam(sys_get_temp_dir(), 'lv');
        $buku->simpan($path);

        return $path;
    }

    private static function sheet(MiniXlsx $buku, array $d, string $kunci, array $l): void
    {
        $namaSheet = strtoupper($kunci).' '.self::ringkas($d['jenis']);
        $s = $buku->tambahSheet($namaSheet);

        $n = count($l['kolom']);                 // jumlah kolom cek (2 atau 4)
        $cekAwal = 7;                            // G
        $cekAkhir = $cekAwal + $n - 1;
        $ketAwal = $cekAkhir + 1;
        $ketAkhir = $ketAwal + 2;                // keterangan selebar 3 kolom
        $margin = $ketAkhir + 1;                 // kolom pinggir kanan

        // ---- lebar kolom
        $s->lebarKolom(1, 2.4);
        $s->lebarKolom(2, 6);
        foreach ([3, 4, 5, 6] as $k) {
            $s->lebarKolom($k, 9);
        }
        for ($k = $cekAwal; $k <= $cekAkhir; $k++) {
            $s->lebarKolom($k, 12);
        }
        for ($k = $ketAwal; $k <= $ketAkhir; $k++) {
            $s->lebarKolom($k, 10);
        }
        $s->lebarKolom($margin, 2.4);

        $tengah = ['h' => 'center', 'v' => 'center', 'wrap' => true];

        // ---- kotak judul (baris 1-7)
        $s->gabung(1, 1, 7, 6, 'LEMBAR'."\n".'VERIFIKASI', $tengah + ['b' => true, 'sz' => 20]);
        $s->gabung(1, 7, 7, $margin, [
            [strtoupper($kunci), ['b' => true, 'sz' => 20]],
            ["\n".mb_strtoupper($d['jenis']), ['sz' => 14]],
        ], $tengah);
        $s->garis(1, 1, 7, 6, 'medium');
        $s->garis(1, 7, 7, $margin, 'medium');

        // ---- identitas
        $s->gabung(8, 1, 8, $margin);
        $kiri = ['v' => 'top'];
        $b = 9;
        foreach ([['Divisi', $d['divisi']], ['Bidang', $d['bidang']]] as [$label, $isi]) {
            $s->gabung($b, 2, $b, 3, $label, $kiri);
            $s->isi($b, 4, ':', ['h' => 'center'] + $kiri);
            $s->gabung($b, 5, $b, $margin - 1, $isi, $kiri);
            $b++;
        }
        $s->gabung(11, 2, 11, 3, 'Kegiatan', $kiri);
        $s->isi(11, 4, ':', ['h' => 'center'] + $kiri);
        $s->gabung(11, 5, 13, $margin - 1, $d['kegiatan'], ['v' => 'top', 'wrap' => true]);
        $s->gabung(12, 2, 13, 3);
        $s->gabung(12, 4, 13, 4);

        // Kode / Jumlah (kiri) dan Nama Pelaksana / Nama BPP (kanan)
        $s->gabung(14, 2, 14, 3, 'Kode', ['v' => 'center']);
        $s->isi(14, 4, ':', ['h' => 'center', 'v' => 'center']);
        $s->gabung(14, 5, 14, 6, $d['mak'] ?: null, ['h' => 'left', 'v' => 'center']);
        $s->gabung(15, 2, 16, 3, 'Jumlah', ['v' => 'center']);
        $s->gabung(15, 4, 16, 4, ':', ['h' => 'center', 'v' => 'center']);
        $s->gabung(15, 5, 16, 6, (float) $d['nominal'], ['v' => 'center', 'fmt' => self::FMT_RUPIAH]);

        $s->gabung(14, 7, 14, 8, 'Nama Pelaksana', ['v' => 'center']);
        $s->isi(14, 9, ':', ['h' => 'center', 'v' => 'center']);
        $s->gabung(14, 10, 14, $margin - 1, $d['pelaksana'] ?: 'TERLAMPIR', ['v' => 'center', 'wrap' => true]);
        $s->gabung(15, 7, 16, 8, 'Nama BPP/ Bendahara', ['v' => 'center', 'wrap' => true]);
        $s->gabung(15, 9, 16, 9, ':', ['h' => 'center', 'v' => 'center']);
        $s->gabung(15, 10, 16, $margin - 1, $d['nama_bpp'] ?: '', ['v' => 'center', 'wrap' => true]);

        $s->gabung(17, 2, 17, $margin - 1);

        // ---- kepala tabel (baris 18-19)
        $kepala = $tengah + ['b' => true];
        $s->gabung(18, 2, 19, 2, 'No', $kepala);
        $s->gabung(18, 3, 19, 6, 'Kelengkapan Dokumen', $kepala);

        if (! empty($l['grup'])) {
            $s->gabung(18, $cekAwal, 18, $cekAkhir, $l['grup'], $kepala);
            foreach ($l['kolom'] as $i => $kol) {
                $s->isi(19, $cekAwal + $i, $kol['label'], $kepala);
            }
        } else {
            foreach ($l['kolom'] as $i => $kol) {
                $s->gabung(18, $cekAwal + $i, 19, $cekAwal + $i, $kol['label'], $kepala);
            }
        }
        $s->gabung(18, $ketAwal, 19, $ketAkhir, 'Keterangan', $kepala);

        // ---- isi tabel
        $baris = 20;
        foreach ($l['baris'] as $item) {
            $s->isi($baris, 2, $item['no'], ['h' => 'center', 'v' => 'center']);
            $s->gabung($baris, 3, $baris, 6, $item['dokumen'], ['v' => 'center', 'wrap' => true]);

            foreach ($l['kolom'] as $i => $kol) {
                $tanda = $kol['key'] ? ($item['tanda'][$kol['key']] ?? '') : '';
                $s->isi($baris, $cekAwal + $i, $tanda, ['h' => 'center', 'v' => 'center', 'b' => true]);
            }
            $s->gabung($baris, $ketAwal, $baris, $ketAkhir, $item['ket'] ?: null, ['v' => 'center', 'wrap' => true, 'sz' => 10]);

            $baris_tinggi = max(
                self::hitungBaris($item['dokumen'], 32),
                self::hitungBaris((string) $item['ket'], 28)
            );
            $s->tinggiBaris($baris, max(18, $baris_tinggi * 14.5 + 4));
            $baris++;
        }

        // ---- Paraf & Tanggal
        $s->gabung($baris, 2, $baris, 6, 'Paraf & Tanggal', ['h' => 'center', 'v' => 'center', 'b' => true]);
        for ($k = $cekAwal; $k <= $cekAkhir; $k++) {
            $s->isi($baris, $k, null);
        }
        $s->gabung($baris, $ketAwal, $baris, $ketAkhir);

        // specimen tanda tangan ditempel pada kolom peran masing-masing
        $adaGambar = false;
        foreach ($l['ttd'] as $t) {
            if (empty($t['gambar'])) {
                continue;
            }
            foreach ($l['kolom'] as $i => $kol) {
                if ($kol['key'] !== ($t['peran'] ?? null)) {
                    continue;
                }
                $skala = min(80 / $t['lebar'], 54 / $t['tinggi']);
                $w = max(1, (int) round($t['lebar'] * $skala));
                $h = max(1, (int) round($t['tinggi'] * $skala));
                $s->gambar($baris, $cekAwal + $i, $t['gambar'], $w, $h, max(0, (int) ((89 - $w) / 2)), 4);
                $adaGambar = true;
            }
        }

        $s->tinggiBaris($baris, $adaGambar ? 48 : 24);
        $barisParaf = $baris;

        // tabel: semua sel bergaris tipis
        $s->garis(18, 2, $barisParaf, $ketAkhir, 'thin', 'semua');

        // ---- Catatan (kotak 10 baris)
        $cat1 = $barisParaf + 1;
        $cat2 = $cat1 + 9;
        $isiCatatan = [[ 'Catatan :', ['b' => true]]];
        if (trim((string) $l['catatan']) !== '') {
            $isiCatatan[] = ["\n".$l['catatan'], ['sz' => 10]];
        }
        $s->gabung($cat1, 2, $cat2, $ketAkhir, $isiCatatan, ['v' => 'top', 'wrap' => true]);
        $s->garis($cat1, 2, $cat2, $ketAkhir, 'thin');

        // ---- penutup kotak luar
        $akhir = $cat2 + 3;
        $s->gabung($cat2 + 1, 1, $akhir, $margin);
        $s->garis(1, 1, $akhir, $margin, 'medium');
    }

    /** Perkiraan jumlah baris teks bila dibungkus pada lebar $perBaris karakter */
    private static function hitungBaris(string $teks, int $perBaris): int
    {
        $teks = trim($teks);
        if ($teks === '') {
            return 1;
        }

        $total = 0;
        foreach (preg_split('/\R/u', $teks) as $baris) {
            $total += max(1, (int) ceil(mb_strlen($baris) / $perBaris));
        }

        return $total;
    }

    /** Nama jenis singkat untuk nama sheet */
    private static function ringkas(string $jenis): string
    {
        $j = mb_strtoupper(trim($jenis));

        // singkatan dalam kurung, mis. "Ganti Uang Persediaan (GUP)" -> "GUP"
        if (preg_match('/\(([^)]{2,12})\)/u', $j, $m)) {
            return trim($m[1]);
        }

        return trim(mb_strlen($j) > 22 ? mb_substr($j, 0, 22) : $j);
    }
}
