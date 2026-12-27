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

        // 2. Ambil Akun/MAK aktif dari RKAKL BHP Medan (pilih yang berpagu terbesar per kode akun)
        $akunBahan = RoKro::where('level', 'akun')->where('kode', '521211')->orderByDesc('pagu')->firstOrFail();
        $akunKonsumsi = RoKro::where('level', 'akun')->where('kode', '521811')->orderByDesc('pagu')->firstOrFail();
        $akunSewa = RoKro::where('level', 'akun')->where('kode', '522141')->orderByDesc('pagu')->firstOrFail();
        $akunPemeliharaan = RoKro::where('level', 'akun')->where('kode', '523111')->orderByDesc('pagu')->firstOrFail();
        $akunModal = RoKro::where('level', 'akun')->where('kode', '532111')->orderByDesc('pagu')->firstOrFail();

        // 3. Buat 5 Paket Pengadaan sesuai DIPA BHP Medan
        $paketBahan = PaketPengadaan::firstOrCreate(
            ['kode_rup' => 'RUP-2026-521211-01'],
            [
                'ro_kro_id' => $akunBahan->id,
                'pagu_paket' => min(25000000, (float) $akunBahan->pagu),
                'nama' => 'Belanja Bahan Pengurusan Perwalian & Pelaporan BHP',
                'metode_pemilihan' => 'Pengadaan Langsung',
                'jenis_pengadaan' => 'Barang',
                'jenis_kontrak' => 'Lumsum',
                'nilai_hps' => min(24000000, (float) $akunBahan->pagu),
                'nilai_kontrak' => min(23500000, (float) $akunBahan->pagu),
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
                'nama' => 'Belanja Barang Persediaan Konsumsi Urusan Kerumahtanggaan BHP',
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

        $paketSewa = PaketPengadaan::firstOrCreate(
            ['kode_rup' => 'RUP-2026-522141-01'],
            [
                'ro_kro_id' => $akunSewa->id,
                'pagu_paket' => 30000000,
                'nama' => 'Belanja Sewa Kendaraan Operasional & Insidentil BHP',
                'metode_pemilihan' => 'Pengadaan Langsung',
                'jenis_pengadaan' => 'Jasa Lainnya',
                'jenis_kontrak' => 'Harga Satuan',
                'nilai_hps' => 28500000,
                'nilai_kontrak' => 27000000,
                'waktu_pelaksanaan' => 'Februari 2026 – Desember 2026',
                'jalur_pembayaran' => 'UP/GU',
                'penyedia_id' => $penyedia2->id,
                'nama_penyedia' => $penyedia2->nama,
                'nomor_kontrak' => 'SPK-03/PPK/2026',
                'dibuat_oleh' => $staf->id,
            ]
        );

        $paketPemeliharaan = PaketPengadaan::firstOrCreate(
            ['kode_rup' => 'RUP-2026-523111-01'],
            [
                'ro_kro_id' => $akunPemeliharaan->id,
                'pagu_paket' => 75000000,
                'nama' => 'Pemeliharaan Gedung, Ruang Layanan & Arsip BHP Medan',
                'metode_pemilihan' => 'Pengadaan Langsung',
                'jenis_pengadaan' => 'Pekerjaan Konstruksi',
                'jenis_kontrak' => 'Lumsum',
                'nilai_hps' => 72000000,
                'nilai_kontrak' => 70000000,
                'waktu_pelaksanaan' => 'Maret 2026 – November 2026',
                'jalur_pembayaran' => 'UP/GU',
                'penyedia_id' => $penyedia2->id,
                'nama_penyedia' => $penyedia2->nama,
                'dibuat_oleh' => $staf->id,
            ]
        );

        $paketModal = PaketPengadaan::firstOrCreate(
            ['kode_rup' => 'RUP-2026-532111-01'],
            [
                'ro_kro_id' => $akunModal->id,
                'pagu_paket' => 150000000,
                'nama' => 'Pengadaan Peralatan & Mesin Operasional Pegawai BHP',
                'metode_pemilihan' => 'E-Purchasing',
                'jenis_pengadaan' => 'Barang',
                'jenis_kontrak' => 'Lumsum',
                'nilai_hps' => 145000000,
                'nilai_kontrak' => 140000000,
                'waktu_pelaksanaan' => 'Maret 2026 – Desember 2026',
                'jalur_pembayaran' => 'LS',
                'penyedia_id' => $penyedia1->id,
                'nama_penyedia' => $penyedia1->nama,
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
            ['nomor' => 'VER-2026-001', 'paket' => $paketBahan, 'nominal' => 2500000, 'uraian' => 'Pembelian ATK & Kertas A4 Pengurusan Perwalian Tahap I', 'target' => 'draft'],
            ['nomor' => 'VER-2026-002', 'paket' => $paketKonsumsi, 'nominal' => 4500000, 'uraian' => 'Pengadaan Konsumsi Rapat Evaluasi Layanan BHP Triwulan I', 'target' => 'staf_proses'],
            ['nomor' => 'VER-2026-003', 'paket' => $paketSewa, 'nominal' => 3768000, 'uraian' => 'Sewa Kendaraan Insidentil Pengawasan Perwalian Wilayah Aceh & Sumbar', 'target' => 'menunggu_ppk'],
            ['nomor' => 'VER-2026-004', 'paket' => $paketPemeliharaan, 'nominal' => 12500000, 'uraian' => 'Pemeliharaan Instalasi Listrik & AC Ruang Layanan Publik', 'target' => 'kembali_dari_ppk'],
            ['nomor' => 'VER-2026-005', 'paket' => $paketPemeliharaan, 'nominal' => 18000000, 'uraian' => 'Pengecatan & Perbaikan Ruang Arsip Berkas Harta Peninggalan', 'target' => 'menunggu_bendahara'],
            ['nomor' => 'VER-2026-006', 'paket' => $paketModal, 'nominal' => 22000000, 'uraian' => 'Pembayaran Pengadaan 4 Unit Printer & Scanner Arsip BHP', 'target' => 'menunggu_ppspm'],
            ['nomor' => 'VER-2026-007', 'paket' => $paketModal, 'nominal' => 42000000, 'uraian' => 'Pembayaran Termin I Pengadaan Laptop & Workstation Pegawai BHP', 'target' => 'selesai'],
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
                    $p->refresh()->update([
                        'nomor_kontrak' => 'KTR-05/PPK/2026',
                        'tanggal_kontrak' => '2026-03-02',
                        'nomor_bast' => 'BAST-05/PPK/2026',
                        'tanggal_bast' => '2026-03-20',
                        'nomor_spp' => 'SPP-005/2026',
                        'tanggal_spp' => '2026-03-23',
                        'nomor_spm' => 'SPM-005/2026',
                        'tanggal_spm' => '2026-03-25',
                        'nomor_sp2d' => 'SP2D-005/2026',
                        'tanggal_sp2d' => '2026-03-27',
                        'penyelesaian_diperbarui_oleh' => $bendahara->id,
                        'penyelesaian_diperbarui_pada' => now(),
                    ]);
                    break;
            }
        }
    }
}
