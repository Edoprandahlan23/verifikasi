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

    /** RO/KRO contoh agar modul Paket dan Realisasi bisa langsung dicoba. HAPUS sebelum dipakai sungguhan. */
    private function seedAnggaranContoh(): void
    {
        $anggaran = DB::table('users')->where('peran', 'anggaran')->value('id');

        foreach ([
            ['521211', 'Belanja Bahan', 25000000],
            ['521811', 'Belanja Barang Persediaan Konsumsi', 40000000],
            ['532111', 'Belanja Modal Peralatan dan Mesin (Perlengkapan Komputer)', 150000000],
        ] as [$kode, $nama, $pagu]) {
            DB::table('ro_kro')->insert([
                'kode' => $kode, 'nama' => $nama, 'pagu' => $pagu, 'status' => 'aktif',
                'dibuat_oleh' => $anggaran, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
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
