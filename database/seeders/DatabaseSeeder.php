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
        $this->seedAnggaranContoh();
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

        // Program 1: Penegakan dan Pelayanan Hukum
        $prog1 = $buat('program', '135.BF', 'Program Penegakan dan Pelayanan Hukum');
        $keg1 = $buat('kegiatan', '7110', 'Penyelenggaraan Administrasi Hukum Umum di Wilayah', 0, $prog1);
        $kro1 = $buat('kro', '7110.BAH', 'Pelayanan Publik Lainnya', 0, $keg1);
        $ro1 = $buat('ro', '7110.BAH.001', 'Layanan Administrasi Hukum Umum di Wilayah', 0, $kro1);

        $komp051 = $buat('komponen', '051', 'Layanan Kewarganegaraan', 0, $ro1);
        $subA1 = $buat('subkomponen', 'A', 'Pengambilan Sumpah Kewarganegaraan', 0, $komp051);
        $buat('akun', '521211', 'Belanja Bahan', 25000000, $subA1);
        $buat('akun', '521811', 'Belanja Barang Persediaan Konsumsi', 40000000, $subA1);

        $komp053 = $buat('komponen', '053', 'Layanan Kenotariatan', 0, $ro1);
        $subA2 = $buat('subkomponen', 'A', 'Pelayanan dan Pengawasan Kenotariatan', 0, $komp053);
        $buat('akun', '521211', 'Belanja Bahan', 15000000, $subA2);

        // Program 2: Dukungan Manajemen (Belanja Modal Sarana Internal)
        $prog2 = $buat('program', '135.WA', 'Program Dukungan Manajemen');
        $keg2 = $buat('kegiatan', '7112', 'Dukungan Manajemen dan Teknis Lainnya', 0, $prog2);
        $kro2 = $buat('kro', '7112.EBB', 'Layanan Sarana dan Prasarana Internal', 0, $keg2);
        $ro2 = $buat('ro', '7112.EBB.951', 'Layanan Sarana Internal', 0, $kro2);
        $kompSarana = $buat('komponen', '051', 'Pengadaan Peralatan dan Fasilitas Perkantoran', 0, $ro2);
        $buat('akun', '532111', 'Belanja Modal Peralatan dan Mesin (Perlengkapan Komputer)', 150000000, $kompSarana);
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
