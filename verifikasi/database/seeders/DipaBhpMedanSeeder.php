<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * DIPA / RKA-K/L Riil Balai Harta Peninggalan Medan (KPPN.004-Medan I).
 * Total Pagu Satker: Rp 10.326.296.000
 * - 135.04.BF (Program Penegakan dan Pelayanan Hukum): Rp 3.392.070.000
 * - 135.04.WA (Program Dukungan Manajemen):            Rp 6.934.226.000
 */
class DipaBhpMedanSeeder extends Seeder
{
    public function run(): void
    {
        $anggaran = DB::table('users')->where('peran', 'anggaran')->value('id');
        $now = now();

        $buat = function (string $level, string $kode, string $nama, float $pagu = 0, ?int $parentId = null, ?string $sumberDana = null) use ($anggaran, $now): int {
            return DB::table('ro_kro')->insertGetId([
                'parent_id' => $parentId,
                'level' => $level,
                'kode' => $kode,
                'nama' => $nama,
                'pagu' => $pagu,
                'sumber_dana' => $sumberDana,
                'status' => 'aktif',
                'dibuat_oleh' => $anggaran,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        };

        $detil = function (int $akunId, array $rows) use ($now): void {
            $batch = [];
            foreach ($rows as $idx => $r) {
                $batch[] = [
                    'ro_kro_id' => $akunId,
                    'urutan' => $idx + 1,
                    'tipe' => $r[0],
                    'uraian' => $r[1],
                    'volume' => $r[2] ?? null,
                    'satuan' => $r[3] ?? null,
                    'harga_satuan' => $r[4] ?? null,
                    'jumlah' => $r[5] ?? 0,
                    'keterangan' => $r[6] ?? null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
            if ($batch !== []) {
                DB::table('ro_kro_detil')->insert($batch);
            }
        };

        // =========================================================================
        // 1. PROGRAM 135.04.BF — Program Penegakan dan Pelayanan Hukum (3.392.070.000)
        // =========================================================================
        $progBf = $buat('program', '135.04.BF', 'Program Penegakan dan Pelayanan Hukum');
        $keg7110 = $buat('kegiatan', '7110', 'Penyelenggaraan Administrasi Hukum Umum di Wilayah', 0, $progBf);
        $kroBah = $buat('kro', '7110.BAH', 'Pelayanan Publik Lainnya', 0, $keg7110);
        $roBhp = $buat('ro', '7110.BAH.002', 'Layanan Balai Harta Peninggalan', 0, $kroBah);

        // 051 — Layanan Perwalian dan Pengampuan (635.374.000)
        $k051 = $buat('komponen', '051', 'Layanan Perwalian dan Pengampuan', 0, $roBhp);

        $s051A = $buat('subkomponen', 'A', 'Pengurusan Perwalian', 0, $k051);
        $a = $buat('akun', '522141', 'Belanja Sewa', 9792000, $s051A, 'PNP');
        $detil($a, [
            ['item', 'Sewa Kendaraan Insidentil Aceh [1 UNIT x 1 HARI x 2 KEG]', 2, 'UH', 962000, 1924000, 'SBM'],
            ['item', 'Sewa Kendaraan Insidentil Sumatera Barat [1 UNIT x 1 HARI x 2 KEG]', 2, 'UH', 922000, 1844000, 'SBM'],
            ['item', 'Sewa Kendaraan Insidentil Kepulauan Riau [1 UNIT x 1 HARI x 2 KEG]', 2, 'UH', 1049000, 2098000, null],
            ['item', 'Sewa Kendaraan Insidentil Riau [1 UNIT x 1 HARI x 2 KEG]', 2, 'UH', 978000, 1956000, 'SBM'],
            ['item', 'Sewa Kendaraan Insidentil Bengkulu [1 UNIT x 1 HARI x 2 KEG]', 2, 'UH', 985000, 1970000, 'SBM'],
        ]);
        $a = $buat('akun', '524111', 'Belanja Perjalanan Dinas Biasa', 303256000, $s051A, 'PNP');
        $detil($a, [
            ['grup', 'Sumatera Utara (Antar Kota/Kab dalam Provinsi)', null, null, null, 60378000, null],
            ['subgrup', 'Kab Asahan', null, null, null, 12228000, null],
            ['subgrup', 'Kab Labuhan Batu', null, null, null, 6282000, null],
            ['subgrup', 'Kota Pematang Siantar', null, null, null, 11820000, null],
            ['subgrup', 'Kab. Tapanuli Selatan', null, null, null, 9978000, null],
            ['subgrup', 'Kota Sibolga', null, null, null, 6630000, null],
            ['subgrup', 'Kab Toba Samosir', null, null, null, 6360000, null],
            ['subgrup', 'Kab Padang Lawas', null, null, null, 7080000, null],
            ['grup', 'Aceh [3 ORG x 2 KGT x 3 HARI]', null, null, null, 36334000, null],
            ['grup', 'Sumatera Barat [3 ORG x 2 KGT x 3 HARI]', null, null, null, 49636000, null],
            ['grup', 'Kepulauan Riau [3 ORG x 2 KGT x 3 HARI]', null, null, null, 55324000, null],
            ['grup', 'Riau [3 ORG x 2 KGT x 3 HARI]', null, null, null, 47600000, null],
            ['grup', 'Bengkulu [3 ORG x 2 KGT x 3 HARI]', null, null, null, 53984000, null],
        ]);
        $a = $buat('akun', '524113', 'Belanja Perjalanan Dinas Dalam Kota', 7650000, $s051A, 'PNP');
        $detil($a, [['item', 'Transport Lokal [3 ORG x 15 KGT]', 45, 'OK', 170000, 7650000, null]]);

        $s051B = $buat('subkomponen', 'B', 'Pengurusan Pengampuan', 0, $k051);
        $a = $buat('akun', '522141', 'Belanja Sewa', 9792000, $s051B, 'PNP');
        $detil($a, [
            ['item', 'Sewa Kendaraan Insidentil Aceh [1 UNIT x 1 HARI x 2 KEG]', 2, 'UH', 962000, 1924000, 'SBM'],
            ['item', 'Sewa Kendaraan Insidentil Sumatera Barat [1 UNIT x 1 HARI x 2 KEG]', 2, 'UH', 922000, 1844000, 'SBM'],
            ['item', 'Sewa Kendaraan Insidentil Kepulauan Riau [1 UNIT x 1 HARI x 2 KEG]', 2, 'UH', 1049000, 2098000, 'SBM'],
            ['item', 'Sewa Kendaraan Insidentil Riau [1 UNIT x 1 HARI x 2 KEG]', 2, 'UH', 978000, 1956000, 'SBM'],
            ['item', 'Sewa Kendaraan Insidentil Bengkulu [1 UNIT x 1 HARI x 2 KEG]', 2, 'UH', 985000, 1970000, 'SBM'],
        ]);
        $a = $buat('akun', '524111', 'Belanja Perjalanan Dinas Biasa', 297234000, $s051B, 'PNP');
        $detil($a, [
            ['grup', 'Sumatera Utara (Antar Kota/Kab dalam Provinsi)', null, null, null, 54356000, null],
            ['grup', 'Aceh [3 ORG x 2 KGT x 3 HARI]', null, null, null, 36334000, null],
            ['grup', 'Sumatera Barat [3 ORG x 2 KGT x 3 HARI]', null, null, null, 49636000, null],
            ['grup', 'Kepulauan Riau [3 ORG x 2 KGT x 3 HARI]', null, null, null, 55324000, null],
            ['grup', 'Riau [3 ORG x 2 KGT x 3 HARI]', null, null, null, 47600000, null],
            ['grup', 'Bengkulu [3 ORG x 2 KGT x 3 HARI]', null, null, null, 53984000, null],
        ]);
        $a = $buat('akun', '524113', 'Belanja Perjalanan Dinas Dalam Kota', 7650000, $s051B, 'PNP');
        $detil($a, [['item', 'Transport Lokal [3 ORG x 15 KGT]', 45, 'OK', 170000, 7650000, null]]);

        // 052 — Layanan Pengurusan Ketidakhadiran dan Harta Tak Terurus (160.436.000)
        $k052 = $buat('komponen', '052', 'Layanan Pengurusan Ketidakhadiran dan Harta yang Tidak Ada Kuasanya / Harta Tak Terurus', 0, $roBhp);

        $s052A = $buat('subkomponen', 'A', 'Pengurusan Harta Kekayaan yang Dinyatakan Tidak Hadir', 0, $k052);
        $a = $buat('akun', '521219', 'Belanja Barang Non Operasional Lainnya', 17732000, $s052A, 'PNP');
        $detil($a, [
            ['grup', 'Pengumuman Harta Kekayaan yang dinyatakan tidak Hadir', null, null, null, 17732000, null],
            ['item', 'Biaya Iklan Koran Nasional', 1, 'KEG', 11100000, 11100000, null],
            ['item', 'Biaya Iklan Koran Lokal', 1, 'KEG', 5772000, 5772000, null],
            ['item', 'Biaya Berita Negara', 1, 'KEG', 500000, 500000, null],
            ['item', 'Biaya Berperkara Pendampingan Perkara', 1, 'KEG', 360000, 360000, null],
        ]);
        $a = $buat('akun', '522141', 'Belanja Sewa', 3942000, $s052A, 'PNP');
        $detil($a, [
            ['item', 'Sewa Kendaraan Insidentil Sumatera Barat [1 UNIT x 1 HARI x 2 KEG]', 2, 'UH', 922000, 1844000, 'SBM'],
            ['item', 'Sewa Kendaraan Insidentil Kepulauan Riau [1 UNIT x 1 HARI x 2 KEG]', 2, 'UH', 1049000, 2098000, 'SBM'],
        ]);
        $a = $buat('akun', '522191', 'Belanja Jasa Lainnya', 19980000, $s052A, 'PNP');
        $detil($a, [
            ['grup', 'Penghitungan Nilai Aset Boedel Afwezigheid', null, null, null, 19980000, null],
            ['item', 'Jasa Apraisal [1 ORG x 1 PKT]', 1, 'PKT', 19980000, 19980000, null],
        ]);
        $a = $buat('akun', '524111', 'Belanja Perjalanan Dinas Biasa', 104960000, $s052A, 'PNP');
        $detil($a, [
            ['grup', 'Sumatera Barat [3 ORG x 2 KGT x 3 HARI]', null, null, null, 49636000, null],
            ['grup', 'Kepulauan Riau [3 ORG x 2 KGT x 3 HARI]', null, null, null, 55324000, null],
        ]);
        $a = $buat('akun', '524113', 'Belanja Perjalanan Dinas Dalam Kota', 2550000, $s052A, 'PNP');
        $detil($a, [['item', 'Transport Lokal [3 ORG x 5 KGT]', 15, 'OK', 170000, 2550000, null]]);

        $s052B = $buat('subkomponen', 'B', 'Pengurusan Harta Peninggalan yang Tidak Terurus', 0, $k052);
        $a = $buat('akun', '524111', 'Belanja Perjalanan Dinas Biasa', 11272000, $s052B, 'PNP');
        $detil($a, [
            ['grup', 'Sumatera Utara (Antar Kota/Kab dalam Provinsi) — Kab. Deli Serdang', null, null, null, 11272000, null],
            ['item', 'Transportasi darat Medan – Deli Serdang [3 ORG x 2 KEG x 2 KALI]', 12, 'OK', 186000, 2232000, 'SBM'],
            ['item', 'Uang harian [3 ORG x 2 KEG x 2 HARI]', 12, 'OH', 370000, 4440000, 'SBM'],
            ['item', 'Biaya Penginapan Es. III/ Gol. IV [1 ORG x 2 KEG x 1 HARI]', 2, 'OH', 1000000, 2000000, 'SBM'],
            ['item', 'Biaya Penginapan Es. IV / Gol. III [2 ORG x 2 KEG x 1 HARI]', 4, 'OH', 650000, 2600000, 'SBM'],
        ]);

        // 053 — Layanan Pendaftaran SKW dan SHM (240.032.000)
        $k053 = $buat('komponen', '053', 'Layanan Pendaftaran Surat Keterangan Wasiat (SKW) dan Surat Keterangan Hak Mewaris (SHM)', 0, $roBhp);

        $s053A = $buat('subkomponen', 'A', 'Pembuatan Surat Keterangan Hak Waris (SKHW)', 0, $k053);
        $a = $buat('akun', '521211', 'Belanja Bahan', 25680000, $s053A, 'PNP');
        $detil($a, [
            ['grup', 'Rapat Biasa', null, null, null, 19200000, null],
            ['item', 'Makan [15 ORG x 20 KGT]', 300, 'OK', 47000, 14100000, null],
            ['item', 'Kudapan [15 ORG x 20 KGT]', 300, 'OK', 17000, 5100000, null],
            ['grup', 'Penggandaan, penjilidan dan Pelaporan', null, null, null, 6480000, null],
            ['item', 'Cover SKHW [36 PKT x 12 BLN]', 432, 'PKT', 15000, 6480000, null],
        ]);
        $a = $buat('akun', '524111', 'Belanja Perjalanan Dinas Biasa', 159696000, $s053A, 'PNP');
        $detil($a, [
            ['grup', 'Sumatera Utara (Antar Kota/Kab dalam Provinsi)', null, null, null, 159696000, null],
            ['item', 'Transport [6 ORG x 6 KEG x 2 KALI]', 72, 'OK', 328000, 23616000, 'SBM'],
            ['item', 'Uang harian [6 ORG x 6 KEG x 4 HARI]', 144, 'OH', 370000, 53280000, 'SBM'],
            ['item', 'Biaya Penginapan Es. III/ Gol. IV [2 ORG x 6 KEG x 3 HARI]', 36, 'OH', 1000000, 36000000, 'SBM'],
            ['item', 'Biaya Penginapan Es. IV / Gol. III [4 ORG x 6 KEG x 3 HARI]', 72, 'OH', 650000, 46800000, 'SBM'],
        ]);
        $a = $buat('akun', '524113', 'Belanja Perjalanan Dinas Dalam Kota', 2550000, $s053A, 'PNP');
        $detil($a, [['item', 'Transport lokal [3 ORG x 5 KGT]', 15, 'OK', 170000, 2550000, null]]);

        $s053B = $buat('subkomponen', 'B', 'Pendaftaran dan Pembukaan Surat Wasiat', 0, $k053);
        $a = $buat('akun', '522141', 'Belanja Sewa', 1956000, $s053B, 'PNP');
        $detil($a, [['item', 'Sewa Kendaraan Insidentil Riau [1 UNIT x 1 HARI x 2 KEG]', 2, 'HARI', 978000, 1956000, 'SBM']]);
        $a = $buat('akun', '524111', 'Belanja Perjalanan Dinas Biasa', 47600000, $s053B, 'PNP');
        $detil($a, [['grup', 'Riau [3 ORG x 2 KGT x 3 HARI]', null, null, null, 47600000, null]]);
        $a = $buat('akun', '524113', 'Belanja Perjalanan Dinas Dalam Kota', 2550000, $s053B, 'PNP');
        $detil($a, [['item', 'Transport lokal [3 ORG x 5 KGT]', 15, 'OK', 170000, 2550000, null]]);

        // 054 — Layanan Kepailitan dan PKPU Tak Terurus (269.392.000)
        $k054 = $buat('komponen', '054', 'Layanan Kepailitan dan PKPU Tak Terurus', 0, $roBhp);

        $s054A = $buat('subkomponen', 'A', 'Kurator dalam Kepailitan', 0, $k054);
        $a = $buat('akun', '521211', 'Belanja Bahan', 2304000, $s054A, 'PNP');
        $detil($a, [
            ['grup', 'Rapat Kreditur / Verifikasi Hutang di Pengadilan Negeri / Pailit Setempat', null, null, null, 2304000, null],
            ['item', 'Makan [12 ORG x 3 KEG]', 36, 'OK', 47000, 1692000, null],
            ['item', 'Kudapan [12 ORG x 3 KEG]', 36, 'OK', 17000, 612000, null],
        ]);
        $a = $buat('akun', '521219', 'Belanja Barang Non Operasional Lainnya', 80506000, $s054A, 'PNP');
        $detil($a, [
            ['grup', 'Pengumuman ke 2 Surat Kabar dan Berita Negara', null, null, null, 55836000, null],
            ['item', 'Biaya Iklan Koran Nasional', 2, 'KEG', 16650000, 33300000, null],
            ['item', 'Biaya Iklan Koran Lokal', 2, 'KEG', 8658000, 17316000, null],
            ['item', 'Biaya Berita Negara', 2, 'KEG', 500000, 1000000, null],
            ['item', 'Biaya Berperkara Pendampingan Perkara', 2, 'KEG', 2110000, 4220000, null],
            ['grup', 'Pengurusan Harta Pailit', null, null, null, 24670000, null],
            ['item', 'Biaya Pengamanan/Perawatan/Pengelolaan/Pengurusan/Pemberesan Harta Pailit', 1, 'Pkt', 24670000, 24670000, null],
        ]);
        $a = $buat('akun', '522141', 'Belanja Sewa', 3880000, $s054A, 'PNP');
        $detil($a, [
            ['item', 'Sewa Kendaraan Insidentil Aceh [1 UNIT x 1 HARI x 2 KEG]', 2, 'UH', 962000, 1924000, 'SBM'],
            ['item', 'Sewa Kendaraan Insidentil Riau [1 UNIT x 1 HARI x 2 KEG]', 2, 'HARI', 978000, 1956000, 'SBM'],
        ]);
        $a = $buat('akun', '522191', 'Belanja Jasa Lainnya', 79920000, $s054A, 'PNP');
        $detil($a, [['item', 'Jasa Apraisal', 4, 'Pkt', 19980000, 79920000, null]]);
        $a = $buat('akun', '524111', 'Belanja Perjalanan Dinas Biasa', 95192000, $s054A, 'PNP');
        $detil($a, [
            ['grup', 'Sumatera Utara (Deli Serdang)', null, null, null, 11258000, null],
            ['grup', 'Aceh [3 ORG x 2 KGT x 3 HARI]', null, null, null, 36334000, null],
            ['grup', 'Riau [3 ORG x 2 KGT x 3 HARI]', null, null, null, 47600000, null],
        ]);
        $a = $buat('akun', '524113', 'Belanja Perjalanan Dinas Dalam Kota', 5100000, $s054A, 'PNP');
        $detil($a, [['item', 'Transport Lokal [3 ORG x 10 KGT]', 30, 'OK', 170000, 5100000, null]]);

        $s054B = $buat('subkomponen', 'B', 'Penundaan Kewajiban Pembayaran Utang (PKPU)', 0, $k054);
        $a = $buat('akun', '521211', 'Belanja Bahan', 960000, $s054B, 'PNP');
        $detil($a, [
            ['grup', 'Rapat Biasa', null, null, null, 960000, null],
            ['item', 'Kudapan [15 ORG x 1 KEG]', 15, 'OK', 17000, 255000, null],
            ['item', 'Makan [15 ORG x 1 KGT]', 15, 'OK', 47000, 705000, null],
        ]);
        $a = $buat('akun', '524113', 'Belanja Perjalanan Dinas Dalam Kota', 1530000, $s054B, 'PNP');
        $detil($a, [['item', 'Transport lokal [3 ORG x 3 KGT]', 9, 'OK', 170000, 1530000, null]]);

        // 055 — Layanan Pengelolaan Uang Pihak Ketiga (89.184.000)
        $k055 = $buat('komponen', '055', 'Layanan Pengelolaan Uang Pihak Ketiga', 0, $roBhp);

        $s055A = $buat('subkomponen', 'A', 'Penampung Dana Jaminan Kematian dan Jaminan Hari Tua', 0, $k055);
        $a = $buat('akun', '522141', 'Belanja Sewa', 2098000, $s055A, 'PNP');
        $detil($a, [['item', 'Sewa Kendaraan Insidentil Kepulauan Riau [1 UNIT x 1 HARI x 2 KEG]', 2, 'UH', 1049000, 2098000, 'SBM']]);
        $a = $buat('akun', '524111', 'Belanja Perjalanan Dinas Biasa', 55324000, $s055A, 'PNP');
        $detil($a, [['grup', 'Kepulauan Riau [3 ORG x 2 KGT x 3 HARI]', null, null, null, 55324000, null]]);
        $a = $buat('akun', '524113', 'Belanja Perjalanan Dinas Dalam Kota', 2550000, $s055A, 'PNP');
        $detil($a, [['item', 'Transport lokal [3 ORG x 5 KGT]', 15, 'OK', 170000, 2550000, null]]);

        $s055B = $buat('subkomponen', 'B', 'Penampung Dana dalam hal Pengirim Asal maupun Penerima Tidak Diketahui', 0, $k055);
        $a = $buat('akun', '522141', 'Belanja Sewa', 1844000, $s055B, 'PNP');
        $detil($a, [['item', 'Sewa Kendaraan Insidentil Sumatera Barat [1 UNIT x 1 HARI x 2 KEG]', 2, 'UH', 922000, 1844000, 'SBM']]);
        $a = $buat('akun', '524111', 'Belanja Perjalanan Dinas Biasa', 24818000, $s055B, 'PNP');
        $detil($a, [['grup', 'Sumatera Barat [3 ORG x 1 KGT x 3 HARI]', null, null, null, 24818000, null]]);
        $a = $buat('akun', '524113', 'Belanja Perjalanan Dinas Dalam Kota', 2550000, $s055B, 'PNP');
        $detil($a, [['item', 'Transport lokal [3 ORG x 5 KGT]', 15, 'OK', 170000, 2550000, null]]);

        // 056 — Sosialisasi / Diseminasi / FGD / Rakor (750.211.000)
        $k056 = $buat('komponen', '056', 'Sosialisasi / Diseminasi / FGD / Rakor / Seminar / Webinar / Workshop / Pendalaman Materi Layanan AHU di Wilayah', 0, $roBhp);
        $s056A = $buat('subkomponen', 'A', 'Tanpa Sub Komponen', 0, $k056);
        $a = $buat('akun', '521211', 'Belanja Bahan', 40500000, $s056A, 'PNP');
        $detil($a, [
            ['grup', 'Sosialisasi Kepri', null, null, null, 15000000, null],
            ['item', 'Seminar Kit [80 ORG x 1 KGT x 1 PKT]', 80, 'OP', 150000, 12000000, null],
            ['item', 'Penggandaan [4000 LBR x 1 KGT]', 4000, 'LBR', 500, 2000000, null],
            ['item', 'Spanduk [1 PKT x 1 KGT]', 1, 'PKT', 1000000, 1000000, null],
            ['grup', 'Sosialisasi Sumbar', null, null, null, 15000000, null],
            ['item', 'Seminar Kit [80 ORG x 1 KGT x 1 PKT]', 80, 'OP', 150000, 12000000, null],
            ['item', 'Penggandaan [4000 LBR x 1 KGT]', 4000, 'LBR', 500, 2000000, null],
            ['item', 'Spanduk [1 PKT x 1 KGT]', 1, 'PKT', 1000000, 1000000, null],
            ['grup', 'Sosialisasi Rantau Prapat', null, null, null, 10500000, null],
            ['item', 'Seminar Kit [50 ORG x 1 KGT x 1 PKT]', 50, 'OP', 150000, 7500000, null],
            ['item', 'Penggandaan [4000 LBR x 1 KGT]', 4000, 'LBR', 500, 2000000, null],
            ['item', 'Spanduk [1 PKT x 1 KGT]', 1, 'PKT', 1000000, 1000000, null],
        ]);
        $a = $buat('akun', '522151', 'Belanja Jasa Profesi', 12000000, $s056A, 'PNP');
        $detil($a, [['item', 'Narasumber Eksternal Es. II / yang disetarakan (PN dan BPN) [2 ORG x 2 JAM x 3 KGT]', 12, 'OJ', 1000000, 12000000, null]]);
        $a = $buat('akun', '524119', 'Belanja Perjalanan Dinas Paket Meeting Luar Kota', 697711000, $s056A, 'PNP');
        $detil($a, [
            ['grup', 'Sosialisasi Kepri', null, null, null, 283108000, null],
            ['grup', 'Sosialisasi Sumbar', null, null, null, 268539000, null],
            ['grup', 'Sosialisasi Rantau Prapat', null, null, null, 146064000, null],
        ]);

        // 057 — Publikasi / Pameran / Helpdesk (709.329.000)
        $k057 = $buat('komponen', '057', 'Publikasi / Pameran / Helpdesk', 0, $roBhp);
        $s057A = $buat('subkomponen', 'A', 'Publikasi dan Pameran', 0, $k057);
        $a = $buat('akun', '521211', 'Belanja Bahan', 76552000, $s057A, 'PNP');
        $detil($a, [
            ['grup', 'Publikasi dan Pameran', null, null, null, 72200000, null],
            ['item', 'Leaflet / Poster / Spanduk / Brosur / dsb [1 PKT]', 1, 'PKT', 42950000, 42950000, null],
            ['item', 'Buletin', 1, 'PKT', 18000000, 18000000, null],
            ['item', 'Kalender Pelayanan', 1, 'PKT', 11250000, 11250000, null],
            ['grup', 'Publikasi Layanan Secara Langsung', null, null, null, 4352000, null],
            ['item', 'Snack Rapat Biasa SUMATRA UTARA [34 ORG x 2 KEG]', 68, 'OK', 17000, 1156000, 'SBM'],
            ['item', 'Makan Rapat Biasa SUMATRA UTARA [34 ORG x 2 KEG]', 68, 'OK', 47000, 3196000, 'SBM'],
        ]);
        $a = $buat('akun', '521219', 'Belanja Barang Non Operasional Lainnya', 200000000, $s057A, 'PNP');
        $detil($a, [['item', 'Biaya Siaran pada Media Elektronik Cetak/TV/Radio [1 PKT x 5 KGT]', 5, 'PKT', 40000000, 200000000, null]]);
        $a = $buat('akun', '522141', 'Belanja Sewa', 159349000, $s057A, 'PNP');
        $detil($a, [
            ['item', 'Sewa Kendaraan Roda 4 (Sumatra Utara) [4 UNIT x 1 KEG x 4 HARI]', 16, 'HARI', 1220000, 19520000, 'SBM'],
            ['item', 'Sewa Kendaraan Insidentil Aceh [1 UNIT x 1 HARI x 2 KEG]', 2, 'UH', 962000, 1924000, 'SBM'],
            ['item', 'Sewa Kendaraan Insidentil Sumatera Barat [1 UNIT x 1 HARI x 2 KEG]', 2, 'UH', 922000, 1844000, 'SBM'],
            ['item', 'Sewa Kendaraan Insidentil Kepulauan Riau [1 UNIT x 1 HARI x 2 KEG]', 2, 'UH', 1049000, 2098000, 'SBM'],
            ['item', 'Sewa Kendaraan Insidentil Riau [1 UNIT x 1 HARI x 1 KEG]', 1, 'UH', 978000, 978000, 'SBM'],
            ['item', 'Sewa Kendaraan Insidentil Bengkulu [1 UNIT x 1 HARI x 1 KEG]', 1, 'UH', 985000, 985000, 'SBM'],
            ['item', 'Sewa Booth Pameran [1 PKT x 2 KGT]', 2, 'PKT', 66000000, 132000000, null],
        ]);
        $a = $buat('akun', '524111', 'Belanja Perjalanan Dinas Biasa', 265268000, $s057A, 'PNP');
        $detil($a, [
            ['grup', 'Sumatera Utara (Antar Kota/Kab dalam Provinsi)', null, null, null, 73182000, null],
            ['grup', 'Aceh', null, null, null, 36334000, null],
            ['grup', 'Sumatera Barat', null, null, null, 49636000, null],
            ['grup', 'Kepulauan Riau', null, null, null, 55324000, null],
            ['grup', 'Riau', null, null, null, 23800000, null],
            ['grup', 'Bengkulu', null, null, null, 26992000, null],
        ]);
        $a = $buat('akun', '524113', 'Belanja Perjalanan Dinas Dalam Kota', 8160000, $s057A, 'PNP');
        $detil($a, [['item', 'Satuan Biaya Transport Kegiatan Dalam Kabupaten/Kota PP [3 ORG x 16 KEG]', 48, 'OK', 170000, 8160000, 'SBM']]);

        // 058 — Koordinasi (538.112.000)
        $k058 = $buat('komponen', '058', 'Koordinasi', 0, $roBhp);

        $s058A = $buat('subkomponen', 'A', 'Koordinasi dengan Instansi Terkait', 0, $k058);
        $a = $buat('akun', '522141', 'Belanja Sewa', 5858000, $s058A, 'PNP');
        $detil($a, [
            ['item', 'Sewa Kendaraan Insidentil Aceh [1 UNIT x 1 HARI x 2 KEG]', 2, 'UH', 962000, 1924000, 'SBM'],
            ['item', 'Sewa Kendaraan Insidentil Sumatera Barat [1 UNIT x 1 HARI x 1 KEG]', 1, 'UH', 922000, 922000, 'SBM'],
            ['item', 'Sewa Kendaraan Insidentil Kepulauan Riau [1 UNIT x 1 HARI x 1 KEG]', 1, 'UH', 1049000, 1049000, 'SBM'],
            ['item', 'Sewa Kendaraan Insidentil Riau [1 UNIT x 1 HARI x 1 KEG]', 1, 'UH', 978000, 978000, 'SBM'],
            ['item', 'Sewa Kendaraan Insidentil Bengkulu [1 UNIT x 1 HARI x 1 KEG]', 1, 'UH', 985000, 985000, 'SBM'],
        ]);
        $a = $buat('akun', '524111', 'Belanja Perjalanan Dinas Biasa', 321456000, $s058A, 'PNP');
        $detil($a, [
            ['grup', 'Sumatera Utara (Antar Kota/Kab dalam Provinsi)', null, null, null, 73204000, null],
            ['grup', 'Aceh', null, null, null, 36334000, null],
            ['grup', 'Sumatera Barat', null, null, null, 24818000, null],
            ['grup', 'Kepulauan Riau', null, null, null, 27662000, null],
            ['grup', 'Riau', null, null, null, 23800000, null],
            ['grup', 'Bengkulu', null, null, null, 26992000, null],
            ['grup', 'Wilayah Kerja BHP Jakarta', null, null, null, 25004000, null],
            ['grup', 'Wilayah Kerja BHP Makassar', null, null, null, 30520000, null],
            ['grup', 'Wilayah Kerja BHP Surabaya', null, null, null, 27766000, null],
            ['grup', 'Wilayah Kerja BHP Semarang', null, null, null, 25356000, null],
        ]);
        $a = $buat('akun', '524113', 'Belanja Perjalanan Dinas Dalam Kota', 8670000, $s058A, 'PNP');
        $detil($a, [['item', 'Transport lokal [3 ORG x 17 KGT]', 51, 'OK', 170000, 8670000, null]]);

        $s058B = $buat('subkomponen', 'B', 'Koordinasi dengan Unit Pusat', 0, $k058);
        $a = $buat('akun', '524111', 'Belanja Perjalanan Dinas Biasa', 202128000, $s058B, 'PNP');
        $detil($a, [
            ['grup', 'Jakarta [4 ORG x 6 KGT x 3 HARI]', null, null, null, 202128000, null],
            ['item', 'Tiket PP [4 ORG x 6 KGT]', 24, 'OK', 4054000, 97296000, null],
            ['item', 'Transportasi Asal [4 ORG x 6 KGT x 2 KALI]', 48, 'OK', 278000, 13344000, null],
            ['item', 'Transportasi Tujuan [4 ORG x 6 KGT x 2 KALI]', 48, 'OK', 250000, 12000000, null],
            ['item', 'Uang harian [4 ORG x 6 KGT x 3 HARI]', 72, 'OH', 530000, 38160000, null],
            ['item', 'Biaya Penginapan Es. III/ Gol. IV [2 ORG x 6 KGT x 2 HARI]', 24, 'OH', 992000, 23808000, null],
            ['item', 'Biaya Penginapan Es. IV / Gol. III [2 ORG x 6 KGT x 2 HARI]', 24, 'OH', 730000, 17520000, null],
        ]);

        // =========================================================================
        // 2. PROGRAM 135.04.WA — Program Dukungan Manajemen (6.934.226.000)
        // =========================================================================
        $progWa = $buat('program', '135.04.WA', 'Program Dukungan Manajemen');
        $keg7113 = $buat('kegiatan', '7113', 'Dukungan Manajemen dan Teknis Lainnya BHP', 0, $progWa);

        // --- KRO 7113.EBA: Layanan Dukungan Manajemen Internal (5.635.790.000) ---
        $kroEba = $buat('kro', '7113.EBA', 'Layanan Dukungan Manajemen Internal', 0, $keg7113);

        // RO 7113.EBA.962: Layanan Umum (1.585.328.000)
        $ro962 = $buat('ro', '7113.EBA.962', 'Layanan Umum', 0, $kroEba);
        $k962_051 = $buat('komponen', '051', 'Layanan Urusan Kerumahtanggaan', 0, $ro962);
        $s962_051A = $buat('subkomponen', 'A', 'Tanpa Sub Komponen', 0, $k962_051);

        $a = $buat('akun', '521111', 'Belanja Keperluan Perkantoran', 612430000, $s962_051A, 'PNP');
        $detil($a, [['item', 'Jasa Outsourcing [1 PKT]', 1, 'PKT', 612430000, 612430000, null]]);
        $a = $buat('akun', '521219', 'Belanja Barang Non Operasional Lainnya', 23496000, $s962_051A, 'PNP');
        $detil($a, [
            ['item', 'Biaya Jasa Berlangganan Google/Capcut/Canva [1 PKT x 12 BLN]', 12, 'PKT', 833000, 9996000, null],
            ['item', 'Lisensi Zoom', 1, 'PKT', 13500000, 13500000, null],
        ]);
        $a = $buat('akun', '521811', 'Belanja Barang Persediaan Barang Konsumsi', 153688000, $s962_051A, 'PNP');
        $detil($a, [
            ['item', 'ATK', 1, 'PKT', 85528000, 85528000, null],
            ['item', 'Bahan Komputer', 1, 'THN', 68160000, 68160000, null],
        ]);
        $a = $buat('akun', '522141', 'Belanja Sewa', 81256000, $s962_051A, 'PNP');
        $detil($a, [
            ['item', 'Sewa Kendaraan Roda 4 [1 UNIT x 12 BLN]', 12, 'UB', 6400000, 76800000, null],
            ['item', 'Hosting dan Domain [1 PKT x 1 THN]', 1, 'PKT', 4456000, 4456000, null],
        ]);
        $a = $buat('akun', '522191', 'Belanja Jasa Lainnya', 331748000, $s962_051A, 'PNP');
        $detil($a, [
            ['item', 'Digitalisasi Arsip Data Boedel BHP', 1, 'PKT', 150748000, 150748000, null],
            ['item', 'Jasa Medical Check Up [35 ORG x 1 PKT]', 35, 'OP', 2000000, 70000000, null],
            ['item', 'Jasa Pembuatan Video Company Profile', 1, 'PKT', 87000000, 87000000, null],
            ['item', 'Honor Instruktur Senam [1 ORG x 12 BLN]', 12, 'OB', 2000000, 24000000, null],
        ]);
        $a = $buat('akun', '524111', 'Belanja Perjalanan Dinas Biasa', 375060000, $s962_051A, 'PNP');
        $detil($a, [
            ['grup', 'Jakarta [3 ORG x 15 KGT x 3 HARI]', null, null, null, 375060000, null],
            ['item', 'Tiket Pesawat PP Ekonomi Jakarta – Medan [3 ORG x 15 KGT]', 45, 'OK', 4054000, 182430000, 'SBM'],
            ['item', 'Transportasi Asal [3 ORG x 15 KGT x 2 KALI]', 90, 'OK', 278000, 25020000, null],
            ['item', 'Transportasi Tujuan [3 ORG x 15 KGT x 2 KALI]', 90, 'OK', 250000, 22500000, null],
            ['item', 'Uang harian [3 ORG x 15 KGT x 3 HARI]', 135, 'OH', 530000, 71550000, null],
            ['item', 'Biaya Penginapan Es. III/ Gol. IV [1 ORG x 15 KGT x 2 HARI]', 30, 'OH', 992000, 29760000, null],
            ['item', 'Biaya Penginapan Es. IV / Gol. III [2 ORG x 15 KGT x 2 HARI]', 60, 'OH', 730000, 43800000, null],
        ]);
        $a = $buat('akun', '524113', 'Belanja Perjalanan Dinas Dalam Kota', 7650000, $s962_051A, 'PNP');
        $detil($a, [['item', 'Biaya Transport Lokal [3 ORG x 15 KGT]', 45, 'OK', 170000, 7650000, 'SBM']]);

        // RO 7113.EBA.994: Layanan Perkantoran (4.030.294.000 — RM)
        $ro994 = $buat('ro', '7113.EBA.994', 'Layanan Perkantoran', 0, $kroEba);

        // 001 — Gaji dan Tunjangan (2.628.253.000)
        $k001 = $buat('komponen', '001', 'Gaji dan Tunjangan', 0, $ro994);
        $s001A = $buat('subkomponen', 'A', 'Pembayaran Gaji dan Tunjangan', 0, $k001);
        $buat('akun', '511111', 'Belanja Gaji Pokok PNS', 1682014000, $s001A, 'RM');
        $buat('akun', '511119', 'Belanja Pembulatan Gaji PNS', 34000, $s001A, 'RM');
        $buat('akun', '511121', 'Belanja Tunj. Suami/Istri PNS', 95191000, $s001A, 'RM');
        $buat('akun', '511122', 'Belanja Tunj. Anak PNS', 26545000, $s001A, 'RM');
        $buat('akun', '511123', 'Belanja Tunj. Struktural PNS', 47880000, $s001A, 'RM');
        $buat('akun', '511124', 'Belanja Tunj. Fungsional PNS', 275200000, $s001A, 'RM');
        $buat('akun', '511125', 'Belanja Tunj. PPh PNS', 17436000, $s001A, 'RM');
        $buat('akun', '511126', 'Belanja Tunj. Beras PNS', 91648000, $s001A, 'RM');
        $buat('akun', '511129', 'Belanja Uang Makan PNS', 314160000, $s001A, 'RM');
        $buat('akun', '511151', 'Belanja Tunjangan Umum PNS', 55670000, $s001A, 'RM');

        $s001B = $buat('subkomponen', 'B', 'Uang Lembur', 0, $k001);
        $buat('akun', '512211', 'Belanja Uang Lembur', 22475000, $s001B, 'RM');

        // 002 — Operasional dan Pemeliharaan Kantor (1.402.041.000 — RM)
        $k002 = $buat('komponen', '002', 'Operasional dan Pemeliharaan Kantor', 0, $ro994);

        $s002B = $buat('subkomponen', 'B', 'Pakaian Dinas Pegawai', 0, $k002);
        $a = $buat('akun', '521111', 'Belanja Keperluan Perkantoran', 21880000, $s002B, 'RM');
        $detil($a, [
            ['item', 'Pakaian Kerja Satpam (Sumatra Utara) [5 ORG x 2 STEL]', 10, 'STEL', 1438000, 14380000, null],
            ['item', 'Pakaian Pramubakti/cleaning servis/pengemudi [5 ORG x 2 STEL]', 10, 'STEL', 750000, 7500000, null],
        ]);

        $s002C = $buat('subkomponen', 'C', 'Pemeliharaan Gedung', 0, $k002);
        $a = $buat('akun', '523111', 'Belanja Pemeliharaan Gedung dan Bangunan', 520799000, $s002C, 'RM');
        $detil($a, [
            ['item', 'Pemeliharaan Gedung/Bangunan Kantor Bertingkat [1 UNIT x 2211 M2]', 2211, 'M2', 229000, 506319000, null],
            ['item', 'Pemeliharaan Halaman Gedung/Bangunan Kantor (Sumatra Utara)', 1448, 'M2', 10000, 14480000, 'SBM'],
        ]);
        $a = $buat('akun', '523112', 'Belanja Barang Persediaan Pemeliharaan Gedung dan Bangunan', 58168000, $s002C, 'RM');
        $detil($a, [['item', 'Persediaan Perlengkapan Gedung dan Bangunan', 1, 'THN', 58168000, 58168000, null]]);

        $s002D = $buat('subkomponen', 'D', 'Pemeliharaan Peralatan Perkantoran', 0, $k002);
        $a = $buat('akun', '523121', 'Belanja Pemeliharaan Peralatan dan Mesin', 133750000, $s002D, 'RM');
        $detil($a, [
            ['item', 'Pemeliharaan Video Wall [1 UNIT x 1 THN]', 1, 'U/t', 20000000, 20000000, null],
            ['item', 'Pemeliharaan AC Split [29 UNIT x 1 THN]', 29, 'U/t', 610000, 17690000, null],
            ['item', 'Pemeliharaan PC Unit [31 UNIT x 1 THN]', 31, 'U/t', 730000, 22630000, null],
            ['item', 'Pemeliharaan Laptop [30 UNIT x 1 THN]', 30, 'U/t', 730000, 21900000, null],
            ['item', 'Pemeliharaan Scanner [14 UNIT x 1 THN]', 14, 'U/t', 730000, 10220000, null],
            ['item', 'Pemeliharaan CCTV [5 UNIT x 1 THN]', 5, 'U/t', 650000, 3250000, null],
            ['item', 'Pemeliharaan Camera Digital [1 UNIT x 1 THN]', 1, 'U/t', 800000, 800000, null],
            ['item', 'Pemeliharaan Printer [29 UNIT x 1 THN]', 29, 'U/t', 690000, 20010000, null],
            ['item', 'Pemeliharaan Mesin Absensi [2 UNIT x 1 THN]', 2, 'U/t', 1500000, 3000000, null],
            ['item', 'Pemeliharaan Display [1 UNIT x 1 THN]', 1, 'U/t', 980000, 980000, null],
            ['item', 'Pemeliharaan Televisi [7 UNIT x 1 THN]', 7, 'U/t', 540000, 3780000, null],
            ['item', 'Pemeliharaan Digital LED Running Text [1 UNIT x 1 THN]', 1, 'U/t', 750000, 750000, null],
            ['item', 'Pemeliharaan Air Cleaner [10 UNIT x 1 THN]', 10, 'U/t', 650000, 6500000, null],
            ['item', 'Pemeliharaan Tablet PC [4 UNIT x 1 THN]', 4, 'U/t', 560000, 2240000, null],
        ]);
        $a = $buat('akun', '523123', 'Belanja Barang Persediaan Pemeliharaan Peralatan dan Mesin', 76750000, $s002D, 'RM');
        $detil($a, [['item', 'Perlengkapan Komputer', 1, 'OT', 76750000, 76750000, null]]);

        $s002E = $buat('subkomponen', 'E', 'Pemeliharaan Kendaraan Dinas', 0, $k002);
        $a = $buat('akun', '521111', 'Belanja Keperluan Perkantoran', 500000, $s002E, 'RM');
        $detil($a, [['item', 'Pajak Kendaraan Roda 2 [2 UNIT x 1 THN]', 2, 'U/t', 250000, 500000, null]]);
        $a = $buat('akun', '523121', 'Belanja Pemeliharaan Peralatan dan Mesin', 55000000, $s002E, 'RM');
        $detil($a, [
            ['item', 'Biaya Pemeliharaan dan Operasional Kendaraan Roda 2 [2 UNIT x 1 THN]', 2, 'U/t', 2300000, 4600000, null],
            ['item', 'BBM Kendaraan Roda 2 [2 UNIT x 12 BLN]', 24, 'Ub', 100000, 2400000, null],
            ['item', 'BBM Kendaraan Sewa Roda 4 [1 UNIT x 12 BLN]', 12, 'Ub', 4000000, 48000000, null],
        ]);

        $s002F = $buat('subkomponen', 'F', 'Langganan Daya dan Jasa', 0, $k002);
        $a = $buat('akun', '522111', 'Belanja Langganan Listrik', 216000000, $s002F, 'RM');
        $detil($a, [['item', 'Listrik', 12, 'BLN', 18000000, 216000000, null]]);
        $a = $buat('akun', '522112', 'Belanja Langganan Telepon', 3000000, $s002F, 'RM');
        $detil($a, [['item', 'Telepon', 12, 'BLN', 250000, 3000000, null]]);
        $a = $buat('akun', '522113', 'Belanja Langganan Air', 12000000, $s002F, 'RM');
        $detil($a, [['item', 'Air', 12, 'BLN', 1000000, 12000000, null]]);
        $a = $buat('akun', '522119', 'Belanja Langganan Daya dan Jasa Lainnya', 133800000, $s002F, 'RM');
        $detil($a, [
            ['item', 'Langganan sampah', 12, 'BLN', 150000, 1800000, null],
            ['item', 'Langganan Internet', 12, 'BLN', 11000000, 132000000, null],
        ]);

        $s002G = $buat('subkomponen', 'G', 'Jasa Pos', 0, $k002);
        $a = $buat('akun', '521114', 'Belanja Pengiriman Surat Dinas Pos Pusat', 15000000, $s002G, 'RM');
        $detil($a, [['item', 'Jasa Pos', 1, 'OT', 15000000, 15000000, null]]);

        $s002H = $buat('subkomponen', 'H', 'Keperluan Perkantoran', 0, $k002);
        $a = $buat('akun', '521111', 'Belanja Keperluan Perkantoran', 54320000, $s002H, 'RM');
        $detil($a, [['item', 'Biaya Kebutuhan Dasar Perkantoran', 1, 'THN', 54320000, 54320000, null]]);
        $a = $buat('akun', '521811', 'Belanja Barang Persediaan Barang Konsumsi', 15250000, $s002H, 'RM');
        $detil($a, [
            ['item', 'ATK', 1, 'PKT', 5250000, 5250000, null],
            ['item', 'Meterai [1000 LBR]', 1000, 'LBR', 10000, 10000000, null],
        ]);

        $s002I = $buat('subkomponen', 'I', 'Honor Operasional Satker', 0, $k002);
        $a = $buat('akun', '521115', 'Belanja Honor Operasional Satuan Kerja', 85824000, $s002I, 'RM');
        $detil($a, [
            ['item', 'Pejabat Pengadaan [1 ORG x 12 BLN]', 12, 'OB', 272000, 3264000, null],
            ['item', 'Operator Pengelola SAI [1 ORG x 12 BLN]', 12, 'OB', 150000, 1800000, null],
            ['item', 'Kuasa Pengguna Anggaran [1 ORG x 12 BLN]', 12, 'OB', 1800000, 21600000, null],
            ['item', 'Pejabat Pembuat Komitmen [1 ORG x 12 BLN]', 12, 'OB', 1750000, 21000000, null],
            ['item', 'Pejabat Penandatangan SPM [1 ORG x 12 BLN]', 12, 'OB', 750000, 9000000, null],
            ['item', 'Bendahara [1 ORG x 12 BLN]', 12, 'OB', 660000, 7920000, null],
            ['item', 'Staf Pengelola Keuangan [3 ORG x 12 BLN]', 36, 'OB', 490000, 17640000, null],
            ['item', 'Staf Pengelola Belanja Pegawai (PPABP) [1 ORG x 12 BLN]', 12, 'OB', 300000, 3600000, null],
        ]);

        // RO 7113.EBA.Z03: Layanan Humas dan Informasi (17.358.000 — PNP)
        $roZ03 = $buat('ro', '7113.EBA.Z03', 'Layanan Hubungan Masyarakat dan Informasi', 0, $kroEba);
        $kZ03_051 = $buat('komponen', '051', 'Pengelolaan Kehumasan dan TI', 0, $roZ03);
        $sZ03_051A = $buat('subkomponen', 'A', 'Tanpa Sub Komponen', 0, $kZ03_051);
        $buat('akun', '524111', 'Belanja Perjalanan Dinas Biasa', 15828000, $sZ03_051A, 'PNP');
        $buat('akun', '524113', 'Belanja Perjalanan Dinas Dalam Kota', 1530000, $sZ03_051A, 'PNP');

        // RO 7113.EBA.Z07: Layanan BMN (2.810.000 — PNP)
        $roZ07 = $buat('ro', '7113.EBA.Z07', 'Layanan BMN', 0, $kroEba);
        $kZ07_051 = $buat('komponen', '051', 'Penatausahaan BMN', 0, $roZ07);
        $sZ07_051A = $buat('subkomponen', 'A', 'Tanpa Sub Komponen', 0, $kZ07_051);
        $buat('akun', '524113', 'Belanja Perjalanan Dinas Dalam Kota', 1530000, $sZ07_051A, 'PNP');

        $kZ07_052 = $buat('komponen', '052', 'Penilaian, Pengalihan dan Monitoring BMN', 0, $roZ07);
        $sZ07_052A = $buat('subkomponen', 'A', 'Tanpa Sub Komponen', 0, $kZ07_052);
        $buat('akun', '521211', 'Belanja Bahan', 640000, $sZ07_052A, 'PNP');

        $kZ07_053 = $buat('komponen', '053', 'Penyusunan Laporan BMN', 0, $roZ07);
        $sZ07_053A = $buat('subkomponen', 'A', 'Tanpa Sub Komponen', 0, $kZ07_053);
        $buat('akun', '521211', 'Belanja Bahan', 640000, $sZ07_053A, 'PNP');

        // --- KRO 7113.EBB: Layanan Sarana dan Prasarana Internal (1.150.000.000 — PNP) ---
        $kroEbb = $buat('kro', '7113.EBB', 'Layanan Sarana dan Prasarana Internal', 0, $keg7113);
        $ro951 = $buat('ro', '7113.EBB.951', 'Layanan Sarana Internal', 0, $kroEbb);
        $k951_052 = $buat('komponen', '052', 'Peralatan Fasilitas Perkantoran', 0, $ro951);
        $s951_052A = $buat('subkomponen', 'A', 'Tanpa Sub Komponen', 0, $k951_052);
        $a = $buat('akun', '532111', 'Belanja Modal Peralatan dan Mesin', 1150000000, $s951_052A, 'PNP');
        $detil($a, [
            ['item', 'AC Split', 5, 'UNIT', 15900000, 79500000, null],
            ['item', 'Alat Penghancur Kertas', 5, 'UNIT', 6700000, 33500000, null],
            ['item', 'Bangku Panjang Besi/Metal', 1, 'UNIT', 9600000, 9600000, null],
            ['item', 'Gordyin/Kray', 2, 'UNIT', 55000000, 110000000, null],
            ['item', 'Lampu Blitz Kamera', 1, 'UNIT', 15000000, 15000000, null],
            ['item', 'Lemari Kayu', 5, 'UNIT', 4000000, 20000000, null],
            ['item', 'Meja Kerja Kayu', 5, 'UNIT', 14000000, 70000000, null],
            ['item', 'Penangkal Petir', 2, 'UNIT', 15000000, 30000000, null],
            ['item', 'Printer (Peralatan Personal Komputer)', 8, 'UNIT', 20000000, 160000000, null],
            ['item', 'Tangki Air', 3, 'UNIT', 15000000, 45000000, null],
            ['item', 'Workstation', 6, 'UNIT', 18000000, 108000000, null],
            ['item', 'Partisi', 5, 'UNIT', 17000000, 85000000, null],
            ['item', 'Air Cleaner', 5, 'UNIT', 11700000, 58500000, null],
            ['item', 'Portable Air Conditioner', 4, 'UNIT', 36000000, 144000000, null],
            ['item', 'Publik Astari', 2, 'UNIT', 1500000, 3000000, null],
            ['item', 'Rol Opek [1 Unit]', 1, 'Unit', 147000000, 147000000, null],
            ['item', 'Telephone Mobile [1 Unit]', 1, 'Unit', 15000000, 15000000, null],
            ['item', 'Papan Visual / Papan Nama [1 Unit]', 1, 'Unit', 14900000, 14900000, null],
            ['item', 'Asbak Tinggi [1 Unit]', 1, 'Unit', 2000000, 2000000, null],
        ]);

        // --- KRO 7113.EBC: Layanan Manajemen SDM Internal (93.630.000 — PNP) ---
        $kroEbc = $buat('kro', '7113.EBC', 'Layanan Manajemen SDM Internal', 0, $keg7113);
        $roZ10 = $buat('ro', '7113.EBC.Z10', 'Layanan Manajemen SDM', 0, $kroEbc);

        $kZ10_051 = $buat('komponen', '051', 'Layanan Administrasi SDM', 0, $roZ10);
        $sZ10_051A = $buat('subkomponen', 'A', 'Tanpa Sub Komponen', 0, $kZ10_051);
        $buat('akun', '524113', 'Belanja Perjalanan Dinas Dalam Kota', 1530000, $sZ10_051A, 'PNP');

        $kZ10_052 = $buat('komponen', '052', 'Layanan Pengelolaan SDM', 0, $roZ10);
        $sZ10_052A = $buat('subkomponen', 'A', 'Pengelolaan Kepegawaian', 0, $kZ10_052);
        $a = $buat('akun', '521211', 'Belanja Bahan', 9600000, $sZ10_052A, 'PNP');
        $detil($a, [
            ['grup', 'Rapat Biasa', null, null, null, 9600000, null],
            ['item', 'Kudapan [50 ORG x 3 KGT]', 150, 'OK', 17000, 2550000, null],
            ['item', 'Makan [50 ORG x 3 KGT]', 150, 'OK', 47000, 7050000, null],
        ]);
        $a = $buat('akun', '521219', 'Belanja Barang Non Operasional Lainnya', 76500000, $sZ10_052A, 'PNP');
        $detil($a, [['item', 'Biaya Pelatihan pendukung pelaksanaan tugas [34 ORG x 1 KGT]', 34, 'OK', 2250000, 76500000, null]]);
        $a = $buat('akun', '522151', 'Belanja Jasa Profesi', 6000000, $sZ10_052A, 'PNP');
        $detil($a, [['item', 'Narasumber Es. II (eksternal)/yang disetarakan [1 ORG x 3 KGT x 2 JAM]', 6, 'OJ', 1000000, 6000000, null]]);

        // --- KRO 7113.EBD: Layanan Manajemen Kinerja Internal (54.806.000 — PNP) ---
        $kroEbd = $buat('kro', '7113.EBD', 'Layanan Manajemen Kinerja Internal', 0, $keg7113);

        // RO 7113.EBD.Z25: Layanan Pemantauan dan Evaluasi (2.550.000)
        $roZ25 = $buat('ro', '7113.EBD.Z25', 'Layanan Pemantauan, Evaluasi dan Pelaporan', 0, $kroEbd);
        $kZ25_051 = $buat('komponen', '051', 'Evaluasi dan Pelaporan BHP', 0, $roZ25);
        $sZ25_051A = $buat('subkomponen', 'A', 'Tanpa Sub Komponen', 0, $kZ25_051);
        $buat('akun', '524113', 'Belanja Perjalanan Dinas Dalam Kota', 2550000, $sZ25_051A, 'PNP');

        // RO 7113.EBD.Z27: Layanan Manajemen Keuangan (18.888.000)
        $roZ27 = $buat('ro', '7113.EBD.Z27', 'Layanan Manajemen Keuangan', 0, $kroEbd);
        foreach ([
            ['051', 'Penyusunan Rencana Program dan Anggaran', 510000],
            ['052', 'Pelaksanaan Anggaran', 510000],
            ['053', 'Layanan Perbendaharaan', 510000],
        ] as [$kd, $nm, $pg]) {
            $k = $buat('komponen', $kd, $nm, 0, $roZ27);
            $s = $buat('subkomponen', 'A', 'Tanpa Sub Komponen', 0, $k);
            $buat('akun', '524113', 'Belanja Perjalanan Dinas Dalam Kota', $pg, $s, 'PNP');
        }
        $kZ27_054 = $buat('komponen', '054', 'Akuntansi dan Pelaporan', 0, $roZ27);
        $sZ27_054A = $buat('subkomponen', 'A', 'Tanpa Sub Komponen', 0, $kZ27_054);
        $buat('akun', '524111', 'Belanja Perjalanan Dinas Biasa', 15828000, $sZ27_054A, 'PNP');
        $buat('akun', '524113', 'Belanja Perjalanan Dinas Dalam Kota', 510000, $sZ27_054A, 'PNP');

        foreach ([
            ['055', 'Penyusunan Laporan Keuangan', 510000],
            ['056', 'Pengelolaan Perbendaharaan', 510000],
        ] as [$kd, $nm, $pg]) {
            $k = $buat('komponen', $kd, $nm, 0, $roZ27);
            $s = $buat('subkomponen', 'A', 'Tanpa Sub Komponen', 0, $k);
            $buat('akun', '524113', 'Belanja Perjalanan Dinas Dalam Kota', $pg, $s, 'PNP');
        }

        // RO 7113.EBD.Z32: Layanan Reformasi Kinerja (30.308.000)
        $roZ32 = $buat('ro', '7113.EBD.Z32', 'Layanan Reformasi Kinerja', 0, $kroEbd);
        $kZ32_051 = $buat('komponen', '051', 'Fasilitasi Reformasi Birokrasi', 0, $roZ32);
        $sZ32_051A = $buat('subkomponen', 'A', 'Tanpa Sub Komponen', 0, $kZ32_051);
        $a = $buat('akun', '521211', 'Belanja Bahan', 6400000, $sZ32_051A, 'PNP');
        $detil($a, [
            ['grup', 'Rapat Implementasi MR', null, null, null, 6400000, null],
            ['item', 'Snack Rapat Biasa SUMATRA UTARA [50 ORG x 2 KGT]', 100, 'OK', 17000, 1700000, 'SBM'],
            ['item', 'Makan Rapat Biasa SUMATRA UTARA [50 ORG x 2 KGT]', 100, 'OK', 47000, 4700000, 'SBM'],
        ]);
        $a = $buat('akun', '522151', 'Belanja Jasa Profesi', 4000000, $sZ32_051A, 'PNP');
        $detil($a, [['item', 'Honorarium Narasumber (Pejabat Eselon II) [1 ORG x 2 KGT x 2 JAM]', 4, 'OJ', 1000000, 4000000, 'SBM']]);
        $buat('akun', '524111', 'Belanja Perjalanan Dinas Biasa', 15828000, $sZ32_051A, 'PNP');
        $buat('akun', '524113', 'Belanja Perjalanan Dinas Dalam Kota', 4080000, $sZ32_051A, 'PNP');

        // RO 7113.EBD.Z34: Layanan Penyelenggaraan Kearsipan (3.060.000)
        $roZ34 = $buat('ro', '7113.EBD.Z34', 'Layanan Penyelenggaraan Kearsipan', 0, $kroEbd);
        $kZ34_051 = $buat('komponen', '051', 'Pengelolaan Arsip Persuratan', 0, $roZ34);
        $sZ34_051A = $buat('subkomponen', 'A', 'Tanpa Sub Komponen', 0, $kZ34_051);
        $buat('akun', '524113', 'Belanja Perjalanan Dinas Dalam Kota', 3060000, $sZ34_051A, 'PNP');
    }
}
