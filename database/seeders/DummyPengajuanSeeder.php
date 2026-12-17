<?php

namespace Database\Seeders;

use App\Models\JenisPertanggungjawaban;
use App\Models\PaketPengadaan;
use App\Models\Pengajuan;
use App\Models\Penyedia;
use App\Models\RoKro;
use App\Models\User;
use App\Services\AlurPengajuan;
use Illuminate\Database\Seeder;

class DummyPengajuanSeeder extends Seeder
{
    public function run(): void
    {
        $staf = User::where('peran', 'staf_ppk')->firstOrFail();
        $ppk = User::where('peran', 'ppk')->firstOrFail();
        $bendahara = User::where('peran', 'bendahara')->firstOrFail();
        $ppspm = User::where('peran', 'ppspm')->firstOrFail();

        // 1. Seed 3 Penyedia contoh
        $penyedia1 = Penyedia::firstOrCreate(
            ['nama' => 'PT Nusantara Teknologi Mandiri'],
            [
                'npwp' => '01.234.567.8-121.000',
                'is_pkp' => true,
                'alamat' => 'Jl. Diponegoro No. 45, Medan',
                'nama_bank' => 'Bank Mandiri',
                'nomor_rekening' => '1050008899112',
                'atas_nama_rekening' => 'PT Nusantara Teknologi Mandiri',
                'kontak' => '0812-6000-1122',
                'dibuat_oleh' => $staf->id,
            ]
        );
        $penyedia2 = Penyedia::firstOrCreate(
            ['nama' => 'CV Medan Karya Sejahtera'],
            [
                'npwp' => '02.345.678.9-121.000',
                'is_pkp' => true,
                'alamat' => 'Jl. Gatot Subroto No. 88, Medan',
                'nama_bank' => 'BRI',
                'nomor_rekening' => '005301004455301',
                'atas_nama_rekening' => 'CV Medan Karya Sejahtera',
                'kontak' => '0813-7000-3344',
                'dibuat_oleh' => $staf->id,
            ]
        );
        $penyedia3 = Penyedia::firstOrCreate(
            ['nama' => 'UD Prima Konsumsi Abadi'],
            [
                'npwp' => '03.456.789.0-121.000',
                'is_pkp' => false,
                'alamat' => 'Jl. Sisingamangaraja No. 12, Medan',
                'nama_bank' => 'BNI',
                'nomor_rekening' => '0221144556',
                'atas_nama_rekening' => 'UD Prima Konsumsi Abadi',
                'kontak' => '0852-8000-5566',
                'dibuat_oleh' => $staf->id,
            ]
        );

        // 2. Ambil Akun/MAK aktif dari RKAKL
        $akunBahan = RoKro::where('level', 'akun')->where('kode', '521211')->firstOrFail();
        $akunKonsumsi = RoKro::where('level', 'akun')->where('kode', '521811')->firstOrFail();
        $akunModal = RoKro::where('level', 'akun')->where('kode', '532111')->firstOrFail();

        // 3. Buat 4 Paket Pengadaan (termasuk multi-paket pada 532111)
        $paketBahan = PaketPengadaan::firstOrCreate(
            ['kode_rup' => 'RUP-2026-521211-01'],
            [
                'ro_kro_id' => $akunBahan->id,
                'pagu_paket' => 25000000,
                'nama' => 'Belanja Bahan Operasional & ATK Sumpah Kewarganegaraan',
                'metode_pemilihan' => 'Pengadaan Langsung',
                'jenis_pengadaan' => 'Barang',
                'jenis_kontrak' => 'Lumsum',
                'nilai_hps' => 24000000,
                'nilai_kontrak' => 23500000,
                'waktu_pelaksanaan' => 'Januari 2026 – Desember 2026',
                'jalur_pembayaran' => 'UP/GU',
                'penyedia_id' => $penyedia2->id,
                'nama_penyedia' => $penyedia2->nama,
                'nomor_kontrak' => 'SPK-01/PPK/2026',
                'dibuat_oleh' => $staf->id,
            ]
        );

        $paketKonsumsi = PaketPengadaan::firstOrCreate(
            ['kode_rup' => 'RUP-2026-521811-01'],
            [
                'ro_kro_id' => $akunKonsumsi->id,
                'pagu_paket' => 40000000,
                'nama' => 'Belanja Barang Persediaan Konsumsi Layanan Publik',
                'metode_pemilihan' => 'E-Purchasing',
                'jenis_pengadaan' => 'Barang',
                'jenis_kontrak' => 'Harga Satuan',
                'nilai_hps' => 39000000,
                'nilai_kontrak' => 38000000,
                'waktu_pelaksanaan' => 'Januari 2026 – Desember 2026',
                'jalur_pembayaran' => 'UP/GU',
                'penyedia_id' => $penyedia3->id,
                'nama_penyedia' => $penyedia3->nama,
                'nomor_kontrak' => 'SPK-02/PPK/2026',
                'dibuat_oleh' => $staf->id,
            ]
        );

        $paketLaptop = PaketPengadaan::firstOrCreate(
            ['kode_rup' => 'RUP-2026-532111-01'],
            [
                'ro_kro_id' => $akunModal->id,
                'pagu_paket' => 90000000,
                'nama' => 'Pengadaan Laptop & Workstation Pegawai',
                'metode_pemilihan' => 'E-Purchasing',
                'jenis_pengadaan' => 'Barang',
                'jenis_kontrak' => 'Lumsum',
                'nilai_hps' => 88000000,
                'nilai_kontrak' => 86000000,
                'waktu_pelaksanaan' => 'Maret 2026 – November 2026',
                'jalur_pembayaran' => 'LS',
                'penyedia_id' => $penyedia1->id,
                'nama_penyedia' => $penyedia1->nama,
                'nomor_kontrak' => 'KTR-03/PPK/2026',
                'nomor_bast' => 'BAST-03/PPK/2026',
                'nomor_spp' => 'SPP-003/2026',
                'nomor_spm' => 'SPM-003/2026',
                'nomor_sp2d' => 'SP2D-003/2026',
                'dibuat_oleh' => $staf->id,
            ]
        );

        $paketPrinter = PaketPengadaan::firstOrCreate(
            ['kode_rup' => 'RUP-2026-532111-02'],
            [
                'ro_kro_id' => $akunModal->id,
                'pagu_paket' => 60000000,
                'nama' => 'Pengadaan Printer & Scanner Dokumen Arsip',
                'metode_pemilihan' => 'E-Purchasing',
                'jenis_pengadaan' => 'Barang',
                'jenis_kontrak' => 'Lumsum',
                'nilai_hps' => 58000000,
                'nilai_kontrak' => 55000000,
                'waktu_pelaksanaan' => 'April 2026 – Desember 2026',
                'jalur_pembayaran' => 'LS',
                'penyedia_id' => $penyedia1->id,
                'nama_penyedia' => $penyedia1->nama,
                'nomor_kontrak' => 'KTR-04/PPK/2026',
                'dibuat_oleh' => $staf->id,
            ]
        );

        $jenisList = JenisPertanggungjawaban::has('templates')->orderBy('urutan')->get();
        $alur = app(AlurPengajuan::class);

        $centangPeran = function (Pengajuan $p, User $user): void {
            $p->checklist()->where('peran', $user->peran)->update([
                'hasil' => 'ada',
                'diperiksa_oleh' => $user->id,
                'diperiksa_at' => now(),
            ]);
        };

        $skenario = [
            ['nomor' => 'VER-2026-001', 'paket' => $paketBahan, 'nominal' => 2500000, 'uraian' => 'Pembelian ATK & Kertas A4 Tahap I', 'target' => 'draft'],
            ['nomor' => 'VER-2026-002', 'paket' => $paketKonsumsi, 'nominal' => 4500000, 'uraian' => 'Pengadaan Konsumsi Rapat Evaluasi Triwulan I', 'target' => 'staf_proses'],
            ['nomor' => 'VER-2026-003', 'paket' => $paketBahan, 'nominal' => 3200000, 'uraian' => 'Belanja Bahan Cetak Sertifikat Kewarganegaraan', 'target' => 'menunggu_ppk'],
            ['nomor' => 'VER-2026-004', 'paket' => $paketKonsumsi, 'nominal' => 5000000, 'uraian' => 'Belanja Konsumsi Kegiatan Sosialisasi Hukum', 'target' => 'kembali_dari_ppk'],
            ['nomor' => 'VER-2026-005', 'paket' => $paketPrinter, 'nominal' => 18000000, 'uraian' => 'Pembayaran Pengadaan 3 Unit Scanner Arsip', 'target' => 'menunggu_bendahara'],
            ['nomor' => 'VER-2026-006', 'paket' => $paketBahan, 'nominal' => 4000000, 'uraian' => 'Pengadaan Map & Materai Operasional Pelayanan', 'target' => 'kembali_dari_bendahara'],
            ['nomor' => 'VER-2026-007', 'paket' => $paketPrinter, 'nominal' => 22000000, 'uraian' => 'Pembayaran Pengadaan 4 Unit Printer Laser', 'target' => 'menunggu_ppspm'],
            ['nomor' => 'VER-2026-008', 'paket' => $paketKonsumsi, 'nominal' => 6500000, 'uraian' => 'Pengadaan Persediaan Konsumsi Layanan Triwulan II', 'target' => 'kembali_dari_ppspm'],
            ['nomor' => 'VER-2026-009', 'paket' => $paketLaptop, 'nominal' => 42000000, 'uraian' => 'Pembayaran Termin I Pengadaan 3 Unit Laptop Operasional', 'target' => 'selesai'],
            ['nomor' => 'VER-2026-010', 'paket' => $paketLaptop, 'nominal' => 38000000, 'uraian' => 'Pembayaran Termin II Pengadaan 2 Unit Workstation', 'target' => 'selesai'],
        ];

        foreach ($skenario as $idx => $s) {
            if (Pengajuan::where('nomor', $s['nomor'])->exists()) {
                continue;
            }

            $jenis = $jenisList[$idx % $jenisList->count()];
            $paket = $s['paket'];

            $p = $alur->buat(
                $staf,
                $jenis->id,
                $s['nomor'],
                $s['uraian'],
                (float) $s['nominal'],
                $paket->roKro->teksMak(),
                $paket->nama_penyedia,
                $paket->id,
            );

            switch ($s['target']) {
                case 'draft':
                    break;

                case 'staf_proses':
                    $p->update(['status' => 'proses']);
                    break;

                case 'menunggu_ppk':
                    $centangPeran($p, $staf);
                    $alur->proses($staf, $p->id, 'setuju');
                    break;

                case 'kembali_dari_ppk':
                    $centangPeran($p, $staf);
                    $alur->proses($staf, $p->id, 'setuju');
                    $alur->proses($ppk, $p->id, 'tolak', 'Kuitansi dan faktur pajak belum dilampirkan lengkap.');
                    break;

                case 'menunggu_bendahara':
                    $centangPeran($p, $staf);
                    $alur->proses($staf, $p->id, 'setuju');
                    $centangPeran($p, $ppk);
                    $alur->proses($ppk, $p->id, 'setuju');
                    break;

                case 'kembali_dari_bendahara':
                    $centangPeran($p, $staf);
                    $alur->proses($staf, $p->id, 'setuju');
                    $centangPeran($p, $ppk);
                    $alur->proses($ppk, $p->id, 'setuju');
                    $alur->proses($bendahara, $p->id, 'tolak', 'Nomor rekening penyedia pada SPK perlu diverifikasi ulang.');
                    break;

                case 'menunggu_ppspm':
                    $centangPeran($p, $staf);
                    $alur->proses($staf, $p->id, 'setuju');
                    $centangPeran($p, $ppk);
                    $alur->proses($ppk, $p->id, 'setuju');
                    $centangPeran($p, $bendahara);
                    $alur->proses($bendahara, $p->id, 'setuju');
                    break;

                case 'kembali_dari_ppspm':
                    $centangPeran($p, $staf);
                    $alur->proses($staf, $p->id, 'setuju');
                    $centangPeran($p, $ppk);
                    $alur->proses($ppk, $p->id, 'setuju');
                    $centangPeran($p, $bendahara);
                    $alur->proses($bendahara, $p->id, 'setuju');
                    $alur->proses($ppspm, $p->id, 'tolak', 'Lampiran SSP PPN belum ditandatangani Bendahara.');
                    break;

                case 'selesai':
                    $centangPeran($p, $staf);
                    $alur->proses($staf, $p->id, 'setuju');
                    $centangPeran($p, $ppk);
                    $alur->proses($ppk, $p->id, 'setuju');
                    $centangPeran($p, $bendahara);
                    $alur->proses($bendahara, $p->id, 'setuju');
                    $centangPeran($p, $ppspm);
                    $alur->proses($ppspm, $p->id, 'setuju');
                    break;
            }
        }
    }
}
