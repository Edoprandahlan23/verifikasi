<?php

namespace Tests\Feature;

use App\Models\JenisPertanggungjawaban;
use App\Models\PaketPengadaan;
use App\Models\Pengajuan;
use App\Models\Penyedia;
use App\Models\RealisasiTransaksi;
use App\Models\RiwayatVerifikasi;
use App\Models\RoKro;
use App\Models\User;
use App\Services\Export\DokumenAdministrasiData;
use App\Services\Export\DokumenAdministrasiDocx;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;
use ZipArchive;

class AdministrasiCetakTest extends TestCase
{
    use RefreshDatabase;

    private function buatAkun(string $peran, string $nama, string $email): User
    {
        $user = User::create([
            'name' => $nama,
            'email' => $email,
            'password' => Hash::make('password'),
        ]);
        $user->peran = $peran;
        $user->save();

        return $user;
    }

    /** @return array{staf: User, ppk: User, bendahara: User, admin: User, anggaran: User, pengajuan: Pengajuan} */
    private function buatData(): array
    {
        $anggaran = $this->buatAkun('anggaran', 'Bagian Anggaran', 'anggaran@test.local');
        $staf = $this->buatAkun('staf_ppk', 'Staf PPK', 'staf@test.local');
        $ppk = $this->buatAkun('ppk', 'Budi PPK', 'ppk@test.local');
        $bendahara = $this->buatAkun('bendahara', 'Siti Bendahara', 'bendahara@test.local');
        $admin = $this->buatAkun('admin', 'Admin Sistem', 'admin@test.local');

        $jenis = JenisPertanggungjawaban::create([
            'kode' => 'PBD',
            'nama' => 'Pengadaan Barang',
            'urutan' => 1,
            'aktif' => true,
        ]);

        $ro = RoKro::create([
            'kode' => '7113.EBB.951.051.532111',
            'nama' => 'Belanja Modal Peralatan dan Mesin',
            'pagu' => 100000000,
            'level' => 'akun',
            'status' => 'aktif',
            'dibuat_oleh' => $anggaran->id,
        ]);

        $penyedia = Penyedia::create([
            'nama' => 'PT Solusi Teknologi Dummy',
            'npwp' => '01.234.567.8-901.000',
            'is_pkp' => true,
            'alamat' => 'Jl. Merdeka No. 1, Medan',
            'nama_bank' => 'Bank Mandiri',
            'nomor_rekening' => '123000999888',
            'atas_nama_rekening' => 'PT Solusi Teknologi Dummy',
            'dibuat_oleh' => $staf->id,
        ]);

        $paket = PaketPengadaan::create([
            'ro_kro_id' => $ro->id,
            'kode_rup' => 'RUP-2026-001',
            'nama' => 'Pengadaan Laptop Operasional',
            'metode_pemilihan' => 'Pengadaan Langsung',
            'jenis_pengadaan' => 'Barang',
            'waktu_pelaksanaan' => 'Desember 2026',
            'dibuat_oleh' => $staf->id,
            'jalur_pembayaran' => 'LS',
            'penyedia_id' => $penyedia->id,
            'nama_penyedia' => $penyedia->nama,
            'nomor_kontrak' => 'SPK-001/2026',
            'tanggal_kontrak' => '2026-12-01',
            'nomor_bast' => 'BAST-001/2026',
            'tanggal_bast' => '2026-12-10',
            'nomor_spp' => 'SPP-001/2026',
            'nomor_spm' => 'SPM-001/2026',
            'nomor_sp2d' => 'SP2D-001/2026',
        ]);

        $pengajuan = Pengajuan::create([
            'paket_id' => $paket->id,
            'jenis_id' => $jenis->id,
            'nomor' => 'VER-2026-001',
            'uraian' => 'Realisasi Termin 1 Laptop',
            'nominal' => 50000000,
            'mak' => $ro->kode,
            'pelaksana' => $penyedia->nama,
            'tahap' => 4,
            'status' => 'selesai',
            'dibuat_oleh' => $staf->id,
        ]);

        RiwayatVerifikasi::create([
            'pengajuan_id' => $pengajuan->id,
            'dari_tahap' => 2,
            'ke_tahap' => 3,
            'peran' => 'ppk',
            'keputusan' => 'setuju',
            'oleh' => $ppk->id,
        ]);
        RiwayatVerifikasi::create([
            'pengajuan_id' => $pengajuan->id,
            'dari_tahap' => 3,
            'ke_tahap' => 4,
            'peran' => 'bendahara',
            'keputusan' => 'setuju',
            'oleh' => $bendahara->id,
        ]);

        return compact('staf', 'ppk', 'bendahara', 'admin', 'anggaran', 'pengajuan');
    }

    public function test_index_menampilkan_aksi_cetak_dan_riwayat(): void
    {
        ['staf' => $staf, 'admin' => $admin, 'anggaran' => $anggaran] = $this->buatData();

        $this->actingAs($staf)->get('/administrasi')
            ->assertOk()
            ->assertSee('admin-open', false)
            ->assertSee('Cetak Dokumen')
            ->assertSee('Belum dicetak')
            ->assertSee('Berita Acara Hasil Pekerjaan')
            ->assertSee('Berita Acara Serah Terima')
            ->assertSee('Berita Acara Pembayaran')
            ->assertSee('Riwayat Cetak Dokumen')
            ->assertSee('Pengadaan Laptop Operasional')
            ->assertSee('Selesai');

        $this->actingAs($staf)->get('/administrasi?status=selesai&q=VER-2026')
            ->assertOk()
            ->assertSee('VER-2026-001');

        $this->actingAs($staf)->get('/administrasi?status=draft')
            ->assertOk()
            ->assertDontSee('VER-2026-001')
            ->assertSee('Belum ada transaksi yang sesuai.');

        $this->actingAs($staf)->get('/administrasi?q=tidak-ada')
            ->assertOk()
            ->assertDontSee('VER-2026-001');

        $this->actingAs($admin)->get('/administrasi')
            ->assertOk()
            ->assertDontSee('admin-open', false)
            ->assertDontSee('admin-print-btn', false)
            ->assertDontSee('Cetak Dokumen Administrasi')
            ->assertDontSee('Hanya lihat');

        $this->actingAs($anggaran)->get('/administrasi')->assertForbidden();
    }

    public function test_cetak_bast_menggunakan_data_paket_dan_tercatat_di_riwayat(): void
    {
        ['staf' => $staf, 'pengajuan' => $pengajuan] = $this->buatData();

        $response = $this->actingAs($staf)->post("/administrasi/{$pengajuan->id}/cetak", [
            'pengajuan_id' => $pengajuan->id,
            'jenis_dokumen' => 'BAST',
            'nomor_dokumen' => 'BAST-001/2026',
            'tanggal' => '2026-12-10',
            'nomor_sps' => 'SPS-1/2026',
        ]);

        $response->assertOk();
        $response->assertDownload('BAST-ver-2026-001.docx');

        $this->assertDatabaseHas('dokumen_administrasi', [
            'pengajuan_id' => $pengajuan->id,
            'jenis_dokumen' => 'BAST',
            'nomor_dokumen' => 'BAST-001/2026',
            'nomor_sps' => 'SPS-1/2026',
            'dicetak_oleh' => $staf->id,
        ]);

        // Nomor dan tanggal BAST ikut tersimpan ke transaksi, bukan hanya ke riwayat cetak.
        $pengajuan->refresh();
        $this->assertEquals('BAST-001/2026', $pengajuan->nomor_bast);
        $this->assertEquals('2026-12-10', $pengajuan->tanggal_bast->format('Y-m-d'));
        $this->assertEquals($staf->id, (int) $pengajuan->penyelesaian_diperbarui_oleh);

        $this->actingAs($staf)->get('/administrasi')
            ->assertOk()
            ->assertSee('BAST-001/2026')
            ->assertSee('Staf PPK')
            ->assertSee('10/12/2026')
            ->assertSee('Terakhir: BAST');
    }

    public function test_cetak_bast_menolak_perubahan_oleh_peran_lain_dan_mengizinkan_cetak_ulang(): void
    {
        ['staf' => $staf, 'bendahara' => $bendahara, 'pengajuan' => $pengajuan] = $this->buatData();

        $this->actingAs($staf)->post("/administrasi/{$pengajuan->id}/cetak", [
            'jenis_dokumen' => 'BAST',
            'nomor_dokumen' => 'BAST-002/2026',
            'tanggal' => '2026-12-10',
            'nomor_sps' => 'SPS-1/2026',
        ])->assertOk();

        $pengajuan->refresh();
        $this->assertEquals('BAST-002/2026', $pengajuan->nomor_bast);
        $this->assertEquals('2026-12-10', $pengajuan->tanggal_bast->format('Y-m-d'));

        // Bendahara tidak berwenang mengubah nomor/tanggal BAST transaksi.
        $this->actingAs($bendahara)->post("/administrasi/{$pengajuan->id}/cetak", [
            'jenis_dokumen' => 'BAST',
            'nomor_dokumen' => 'BAST-999/2026',
            'tanggal' => '2026-12-10',
            'nomor_sps' => 'SPS-1/2026',
        ])->assertSessionHasErrors('nomor_dokumen');
        $this->assertEquals('BAST-002/2026', $pengajuan->fresh()->nomor_bast);

        // Namun boleh mencetak ulang BAST yang sudah tercatat dengan nomor/tanggal yang sama.
        $this->actingAs($bendahara)->post("/administrasi/{$pengajuan->id}/cetak", [
            'jenis_dokumen' => 'BAST',
            'nomor_dokumen' => 'BAST-002/2026',
            'tanggal' => '2026-12-10',
            'nomor_sps' => 'SPS-1/2026',
        ])->assertOk()->assertDownload('BAST-ver-2026-001.docx');

        $this->assertDatabaseCount('dokumen_administrasi', 2);
    }

    public function test_nomor_dokumen_tidak_boleh_dipakai_transaksi_lain(): void
    {
        ['staf' => $staf, 'pengajuan' => $pengajuan] = $this->buatData();

        $this->actingAs($staf)->post("/administrasi/{$pengajuan->id}/cetak", [
            'jenis_dokumen' => 'BAST',
            'nomor_dokumen' => 'BAST-003/2026',
            'tanggal' => '2026-12-10',
            'nomor_sps' => 'SPS-1/2026',
        ])->assertOk();

        $lain = $pengajuan->replicate();
        $lain->nomor = 'VER-2026-002';
        $lain->save();

        $this->actingAs($staf)->post("/administrasi/{$lain->id}/cetak", [
            'jenis_dokumen' => 'BAST',
            'nomor_dokumen' => 'BAST-003/2026',
            'tanggal' => '2026-12-10',
            'nomor_sps' => 'SPS-1/2026',
        ])->assertSessionHasErrors('nomor_dokumen');

        $this->assertDatabaseCount('dokumen_administrasi', 1);
    }

    public function test_bap_diblokir_sampai_selesai_dan_nomor_spp_spm_sp2d_lengkap(): void
    {
        ['staf' => $staf, 'pengajuan' => $pengajuan] = $this->buatData();

        $pengajuan->update(['status' => 'proses']);
        $this->actingAs($staf)->post("/administrasi/{$pengajuan->id}/cetak", [
            'jenis_dokumen' => 'BAP',
            'nomor_dokumen' => 'BAP-001/2026',
            'tanggal' => '2026-12-11',
            'nomor_sps' => 'SPS-1/2026',
        ])->assertSessionHasErrors('jenis_dokumen');

        $pengajuan->update(['status' => 'selesai']);
        $pengajuan->paket->update([
            'nomor_spp' => null,
            'nomor_spm' => null,
            'nomor_sp2d' => null,
        ]);
        $this->actingAs($staf)->post("/administrasi/{$pengajuan->id}/cetak", [
            'jenis_dokumen' => 'BAP',
            'nomor_dokumen' => 'BAP-001/2026',
            'tanggal' => '2026-12-11',
            'nomor_sps' => 'SPS-1/2026',
        ])->assertSessionHasErrors('jenis_dokumen');
        $this->assertDatabaseCount('dokumen_administrasi', 0);

        $pengajuan->update([
            'nomor_spp' => 'SPP-001/2026',
            'nomor_spm' => 'SPM-001/2026',
            'nomor_sp2d' => 'SP2D-001/2026',
        ]);

        // Tanggal BAP tidak boleh sebelum BAST (paket memiliki tanggal BAST 2026-12-10).
        $this->actingAs($staf)->post("/administrasi/{$pengajuan->id}/cetak", [
            'jenis_dokumen' => 'BAP',
            'nomor_dokumen' => 'BAP-001/2026',
            'tanggal' => '2026-12-05',
            'nomor_sps' => 'SPS-1/2026',
        ])->assertSessionHasErrors('tanggal');

        $this->actingAs($staf)->post("/administrasi/{$pengajuan->id}/cetak", [
            'jenis_dokumen' => 'BAP',
            'nomor_dokumen' => 'BAP-001/2026',
            'tanggal' => '2026-12-11',
            'nomor_sps' => 'SPS-1/2026',
        ])->assertOk()->assertDownload('BAP-ver-2026-001.docx');

        $this->assertDatabaseHas('dokumen_administrasi', [
            'pengajuan_id' => $pengajuan->id,
            'jenis_dokumen' => 'BAP',
            'nomor_dokumen' => 'BAP-001/2026',
        ]);
    }

    public function test_tanggal_dokumen_di_masa_depan_ditolak(): void
    {
        ['staf' => $staf, 'pengajuan' => $pengajuan] = $this->buatData();

        $this->actingAs($staf)->post("/administrasi/{$pengajuan->id}/cetak", [
            'jenis_dokumen' => 'BAHP',
            'nomor_dokumen' => 'BAHP-001/2026',
            'tanggal' => now()->addDay()->toDateString(),
            'nomor_sps' => 'SPS-1/2026',
        ])->assertSessionHasErrors('tanggal');

        $this->assertDatabaseCount('dokumen_administrasi', 0);
    }

    public function test_validasi_dan_hak_akses_cetak(): void
    {
        ['staf' => $staf, 'admin' => $admin, 'pengajuan' => $pengajuan] = $this->buatData();

        $this->actingAs($staf)->post("/administrasi/{$pengajuan->id}/cetak", [
            'jenis_dokumen' => 'BAST',
            'nomor_dokumen' => '',
            'tanggal' => '2026-12-10',
            'nomor_sps' => 'SPS-1/2026',
        ])->assertSessionHasErrors('nomor_dokumen');

        $this->actingAs($staf)->post("/administrasi/{$pengajuan->id}/cetak", [
            'jenis_dokumen' => 'LAINNYA',
            'nomor_dokumen' => 'X-1',
            'tanggal' => '2026-12-10',
            'nomor_sps' => 'SPS-1/2026',
        ])->assertSessionHasErrors('jenis_dokumen');

        $this->actingAs($admin)->post("/administrasi/{$pengajuan->id}/cetak", [
            'jenis_dokumen' => 'BAST',
            'nomor_dokumen' => 'BAST-001/2026',
            'tanggal' => '2026-12-10',
            'nomor_sps' => 'SPS-1/2026',
        ])->assertForbidden();

        $this->assertDatabaseCount('dokumen_administrasi', 0);
    }

    public function test_dokumen_docx_berisi_konten_sesuai_jenis(): void
    {
        ['pengajuan' => $pengajuan] = $this->buatData();

        $harapan = [
            'BAHP' => 'BERITA ACARA HASIL PEKERJAAN (BAHP)',
            'BAST' => 'BERITA ACARA SERAH TERIMA (BAST)',
            'BAP' => 'BERITA ACARA PEMBAYARAN / KUITANSI PEMBAYARAN (BAP)',
        ];

        foreach ($harapan as $jenis => $judul) {
            $data = DokumenAdministrasiData::dari($pengajuan->fresh(), [
                'jenis_dokumen' => $jenis,
                'nomor_dokumen' => $jenis.'-009/2026',
                'tanggal' => '2026-12-10',
                'nomor_sps' => 'SPS-77/2026',
            ]);

            $path = DokumenAdministrasiDocx::buat($data);
            $zip = new ZipArchive();
            $this->assertTrue($zip->open($path) === true);
            $xml = $zip->getFromName('word/document.xml');
            $zip->close();
            @unlink($path);

            $this->assertStringContainsString($judul, $xml);
            $this->assertStringContainsString($jenis.'-009/2026', $xml);
            $this->assertStringContainsString('SPK-001/2026', $xml);
            $this->assertStringContainsString('Realisasi Termin 1 Laptop', $xml);
            $this->assertStringContainsString('Rp 50.000.000', $xml);
            $this->assertStringContainsString('Lima puluh juta rupiah', $xml);
            $this->assertStringContainsString('PT Solusi Teknologi Dummy', $xml);
            $this->assertStringContainsString('10 Desember 2026', $xml);
            $this->assertStringNotContainsString('DOKUMEN BELUM FINAL', $xml);

            if ($jenis !== 'BAP') {
                $this->assertStringContainsString('Budi PPK', $xml);
                $this->assertStringContainsString('Pejabat Pembuat Komitmen', $xml);
            }

            if ($jenis === 'BAP') {
                $this->assertStringContainsString('SPP-001/2026', $xml);
                $this->assertStringContainsString('SPM-001/2026', $xml);
                $this->assertStringContainsString('SP2D-001/2026', $xml);
                $this->assertStringContainsString('Bank Mandiri', $xml);
                $this->assertStringContainsString('Siti Bendahara', $xml);
                $this->assertStringContainsString('Bendahara Pengeluaran Pembantu', $xml);
            }
        }
    }

    public function test_dokumen_belum_final_diberi_penanda_dan_bahp_tanpa_kontrak_memakai_redaksi_paket(): void
    {
        ['pengajuan' => $pengajuan] = $this->buatData();

        $pengajuan->update(['status' => 'proses']);
        $pengajuan->paket->update([
            'nomor_kontrak' => null,
            'tanggal_kontrak' => null,
        ]);

        $data = DokumenAdministrasiData::dari($pengajuan->fresh(), [
            'jenis_dokumen' => 'BAHP',
            'nomor_dokumen' => 'BAHP-001/2026',
            'tanggal' => '2026-12-10',
            'nomor_sps' => 'SPS-1/2026',
            'draft' => true,
        ]);
        $xml = $this->xmlDokumen($data);

        $this->assertStringContainsString('DOKUMEN BELUM FINAL', $xml);
        $this->assertStringContainsString('PIHAK KEDUA telah melaksanakan pekerjaan sebagaimana Paket', $xml);
        $this->assertStringNotContainsString('Berdasarkan Kontrak/SPK', $xml);

        $data['draft'] = false;
        $xml = $this->xmlDokumen($data);
        $this->assertStringNotContainsString('DOKUMEN BELUM FINAL', $xml);
    }

    public function test_default_filter_hanya_menampilkan_perlu_bast_dan_tambah_manual_lsk_lsnk(): void
    {
        ['staf' => $staf, 'pengajuan' => $pengajuan] = $this->buatData();

        $jenisLsk = JenisPertanggungjawaban::create([
            'kode' => 'LSK',
            'nama' => 'LS Kontraktual',
            'prefix_kode' => 'LSK',
            'urutan' => 2,
            'aktif' => true,
        ]);

        $jenisGup = JenisPertanggungjawaban::create([
            'kode' => 'GUP',
            'nama' => 'GUP',
            'prefix_kode' => 'GUP',
            'urutan' => 3,
            'aktif' => true,
        ]);

        $pengajuan->update(['jenis_id' => $jenisLsk->id]);

        $rtLsk = RealisasiTransaksi::create([
            'nomor_transaksi' => 'LSK - 001',
            'tanggal_transaksi' => '2026-12-10',
            'jenis_id' => $jenisLsk->id,
            'paket_id' => $pengajuan->paket_id,
            'nama_transaksi' => 'Realisasi LSK Tanpa BAST Awal',
            'nominal' => 50000000,
            'perlu_lembar_verifikasi' => true,
            'perlu_dokumen_bast' => false,
            'pengajuan_id' => $pengajuan->id,
            'dibuat_oleh' => $staf->id,
        ]);

        $rtGup = RealisasiTransaksi::create([
            'nomor_transaksi' => 'GUP - 001',
            'tanggal_transaksi' => '2026-12-10',
            'jenis_id' => $jenisGup->id,
            'paket_id' => $pengajuan->paket_id,
            'nama_transaksi' => 'Realisasi GUP Tanpa BAST',
            'nominal' => 1000000,
            'perlu_lembar_verifikasi' => false,
            'perlu_dokumen_bast' => false,
            'dibuat_oleh' => $staf->id,
        ]);

        // Default disembunyikan karena perlu_dokumen_bast = false
        $this->actingAs($staf)->get('/administrasi')
            ->assertOk()
            ->assertSee('Cetak BAST, BAHP, BAP')
            ->assertSee('Tambah BAST/BAHP/BAP')
            ->assertSee('LSK - 001') // tampil di opsi modal tambah manual
            ->assertDontSee('VER-2026-001');

        // Saat scope=semua, transaksi tampil kembali
        $this->actingAs($staf)->get('/administrasi?scope=semua')
            ->assertOk()
            ->assertSee('VER-2026-001');

        // Non-LSK/LSNK ditolak
        $this->actingAs($staf)->post('/administrasi/tambah-bast', [
            'realisasi_id' => $rtGup->id,
        ])->assertSessionHasErrors('realisasi_id');
        $this->assertFalse($rtGup->fresh()->perlu_dokumen_bast);

        // LSK diaktifkan secara manual -> langsung tampil di daftar default
        $this->actingAs($staf)->post('/administrasi/tambah-bast', [
            'realisasi_id' => $rtLsk->id,
        ])->assertRedirect(route('administrasi.index'));

        $this->assertTrue($rtLsk->fresh()->perlu_dokumen_bast);

        $this->actingAs($staf)->get('/administrasi')
            ->assertOk()
            ->assertSee('VER-2026-001');
    }

    private function xmlDokumen(array $data): string
    {
        $path = DokumenAdministrasiDocx::buat($data);
        $zip = new ZipArchive();
        $this->assertTrue($zip->open($path) === true);
        $xml = (string) $zip->getFromName('word/document.xml');
        $zip->close();
        @unlink($path);

        return $xml;
    }
}
