<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedMasterDariExcel();
        $this->seedAkunContoh();
        $this->call(DipaBhpMedanSeeder::class);
    }

    /** Struktur DIPA/RKAKL contoh standar SAKTI (Program -> Kegiatan -> KRO -> RO -> Komponen -> Subkomponen -> Akun/MAK). */
    private function seedAnggaranContoh(): void
    {
        $anggaran = DB::table('users')->where('peran', 'anggaran')->value('id');
        $now = now();

        $buat = function (string $level, string $kode, string $nama, float $pagu = 0, ?int $parentId = null) use ($anggaran, $now): int {
            return DB::table('ro_kro')->insertGetId([
                'parent_id' => $parentId,
                'level' => $level,
                'kode' => $kode,
                'nama' => $nama,
                'pagu' => $pagu,
                'status' => 'aktif',
                'dibuat_oleh' => $anggaran,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        };

        // Program 1: Penegakan dan Pelayanan Hukum (Khusus BHP)
        $prog1 = $buat('program', '135.BF', 'Program Penegakan dan Pelayanan Hukum');
        $keg1 = $buat('kegiatan', '7110', 'Penyelenggaraan Administrasi Hukum Umum di Wilayah', 0, $prog1);
        $kro1 = $buat('kro', '7110.BAH', 'Pelayanan Publik Lainnya', 0, $keg1);
        $ro1 = $buat('ro', '7110.BAH.002', 'Layanan Balai Harta Peninggalan', 0, $kro1);

        $komp051 = $buat('komponen', '051', 'Layanan Perwalian dan Pengampuan', 0, $ro1);
        $subA1 = $buat('subkomponen', 'A', 'Pengurusan Perwalian', 0, $komp051);
        $buat('akun', '521211', 'Belanja Bahan', 25000000, $subA1);
        $buat('akun', '524111', 'Belanja Perjalanan Dinas Biasa', 30000000, $subA1);

        $komp053 = $buat('komponen', '053', 'Layanan Pendaftaran Surat Keterangan Wasiat (SKW) dan Surat Keterangan Hak Mewaris (SKHM)', 0, $ro1);
        $subA2 = $buat('subkomponen', 'A', 'Pembuatan Surat Keterangan Hak Waris (SKHW)', 0, $komp053);
        $buat('akun', '521211', 'Belanja Bahan', 15000000, $subA2);

        // Program 2: Dukungan Manajemen BHP
        $prog2 = $buat('program', '135.WA', 'Program Dukungan Manajemen');
        $keg2 = $buat('kegiatan', '7113', 'Dukungan Manajemen dan Teknis Lainnya BHP', 0, $prog2);

        // KRO 7113.EBA: Layanan Dukungan Manajemen Internal
        $kroEba = $buat('kro', '7113.EBA', 'Layanan Dukungan Manajemen Internal', 0, $keg2);

        $roUmum = $buat('ro', '7113.EBA.962', 'Layanan Umum', 0, $kroEba);
        $kompRt = $buat('komponen', '051', 'Layanan Urusan Kerumahtanggaan', 0, $roUmum);
        $subRt = $buat('subkomponen', 'A', 'Tanpa Sub Komponen', 0, $kompRt);
        $buat('akun', '521811', 'Belanja Barang Persediaan Barang Konsumsi', 40000000, $subRt);

        $roPerkantoran = $buat('ro', '7113.EBA.994', 'Layanan Perkantoran', 0, $kroEba);
        $kompOps = $buat('komponen', '002', 'Operasional dan Pemeliharaan Kantor', 0, $roPerkantoran);
        $subKep = $buat('subkomponen', 'H', 'Keperluan Perkantoran', 0, $kompOps);
        $buat('akun', '521111', 'Belanja Keperluan Perkantoran', 35000000, $subKep);

        // KRO 7113.EBB: Layanan Sarana dan Prasarana Internal
        $kroEbb = $buat('kro', '7113.EBB', 'Layanan Sarana dan Prasarana Internal', 0, $keg2);
        $roSarana = $buat('ro', '7113.EBB.951', 'Layanan Sarana Internal', 0, $kroEbb);
        $kompPeralatan = $buat('komponen', '052', 'Peralatan Fasilitas Perkantoran', 0, $roSarana);
        $subPeralatan = $buat('subkomponen', 'A', 'Tanpa Sub Komponen', 0, $kompPeralatan);
        $buat('akun', '532111', 'Belanja Modal Peralatan dan Mesin', 150000000, $subPeralatan);
    }

    /** Data hasil impor Excel (database/seeders/data/seed.json) */
    private function seedMasterDariExcel(): void
    {
        $data = json_decode(file_get_contents(database_path('seeders/data/seed.json')), true);

        foreach ($data['jenis'] as $j) {
            DB::table('jenis_pertanggungjawaban')->insert([
                'id' => $j['id'], 'kode' => $j['kode'], 'nama' => $j['nama'], 'urutan' => $j['urutan'],
            ]);
        }

        foreach ($data['dokumen'] as $d) {
            DB::table('master_dokumen')->insert(['id' => $d['id'], 'nama' => $d['nama']]);
        }

        $rows = [];
        foreach ($data['template'] as $t) {
            $rows[] = [
                'jenis_id' => $t['jenis_id'],
                'set_checklist' => $t['set'],
                'urutan' => $t['urutan'],
                'dokumen_id' => $t['dokumen_id'],
                'wajib' => true,
                'dicek_bendahara' => true,
            ];
        }
        foreach (array_chunk($rows, 100) as $chunk) {
            DB::table('template_checklist')->insert($chunk);
        }
    }

    /** Akun contoh untuk uji coba. GANTI/HAPUS sebelum dipakai sungguhan! */
    private function seedAkunContoh(): void
    {
        $akun = [
            ['Admin', 'admin@verifikasi.test', 'admin'],
            ['Bagian Anggaran Contoh', 'anggaran@verifikasi.test', 'anggaran'],
            ['Staf PPK Contoh', 'staf@verifikasi.test', 'staf_ppk'],
            ['PPK Contoh', 'ppk@verifikasi.test', 'ppk'],
            ['Bendahara Contoh', 'bendahara@verifikasi.test', 'bendahara'],
            ['PPSPM Contoh', 'ppspm@verifikasi.test', 'ppspm'],
        ];

        foreach ($akun as [$nama, $email, $peran]) {
            DB::table('users')->insert([
                'name' => $nama,
                'email' => $email,
                'password' => Hash::make('password'),
                'peran' => $peran,
                'aktif' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
}
