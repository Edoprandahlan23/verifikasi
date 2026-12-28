<?php

namespace Tests\Feature;

use App\Models\DokumenAdministrasi;
use App\Models\JenisPertanggungjawaban;
use App\Models\PaketPengadaan;
use App\Models\Pengajuan;
use App\Models\RoKro;
use App\Models\User;
use App\Services\Export\MiniQrPng;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class KeamananFaseCTest extends TestCase
{
    use RefreshDatabase;

    private function buatUser(string $peran = 'staf_ppk'): User
    {
        $user = User::factory()->create([
            'password' => Hash::make('PasswordKuat1!'),
            'aktif' => true,
        ]);
        $user->peran = $peran;
        $user->save();

        return $user;
    }

    public function test_mini_qr_png_menghasilkan_gambar_png_valid(): void
    {
        if (! extension_loaded('gd')) {
            $this->markTestSkipped('Ekstensi GD tidak tersedia.');
        }

        $path = MiniQrPng::buat('https://ifpas.kemenkum.go.id/verifikasi-dokumen/test-123');
        $this->assertFileExists($path);
        $info = @getimagesize($path);
        $this->assertNotFalse($info);
        $this->assertSame(IMAGETYPE_PNG, $info[2]);
        @unlink($path);
    }

    public function test_cetak_dokumen_menyimpan_kode_verifikasi_dan_hash_sha256_serta_dapat_diverifikasi(): void
    {
        $staf = $this->buatUser('staf_ppk');
        $ro = RoKro::create([
            'kode' => '524111',
            'nama' => 'Belanja Perjalanan Dinas',
            'level' => 'akun',
            'pagu' => 10000000,
            'status' => 'aktif',
            'dibuat_oleh' => $staf->id,
        ]);
        $paket = PaketPengadaan::create([
            'ro_kro_id' => $ro->id,
            'kode_rup' => 'RUP-UJI-001',
            'nama' => 'Paket Uji Verifikasi',
            'metode_pemilihan' => 'Pengadaan Langsung',
            'jenis_pengadaan' => 'Barang',
            'waktu_pelaksanaan' => 'Desember 2026',
            'pagu_paket' => 5000000,
            'nilai_kontrak' => 4500000,
            'tanggal_kontrak' => '2026-12-01',
            'jalur_pembayaran' => 'LS',
            'dibuat_oleh' => $staf->id,
        ]);
        $jenis = JenisPertanggungjawaban::create(['kode' => 'LS-UJI', 'nama' => 'LS Uji', 'urutan' => 1, 'aktif' => true]);
        $pengajuan = Pengajuan::create([
            'nomor' => 'PJ-2026-001',
            'jenis_id' => $jenis->id,
            'paket_id' => $paket->id,
            'uraian' => 'Uji cetak dokumen',
            'nominal' => 4500000,
            'status' => 'berjalan',
            'tahap' => 1,
            'dibuat_oleh' => $staf->id,
        ]);

        $response = $this->actingAs($staf)->post("/administrasi/{$pengajuan->id}/cetak", [
            'jenis_dokumen' => 'BAHP',
            'nomor_dokumen' => 'BAHP/001/2026',
            'tanggal' => '2026-12-15',
            'nomor_sps' => 'SPS-001',
        ]);

        $response->assertOk();

        $dok = DokumenAdministrasi::where('pengajuan_id', $pengajuan->id)->firstOrFail();
        $this->assertNotEmpty($dok->kode_verifikasi);
        $this->assertSame(64, strlen((string) $dok->hash_sha256));
        $this->assertSame('belum_tte', $dok->status_tte);

        // Halaman verifikasi publik dapat diakses tanpa login
        $this->get('/verifikasi-dokumen/'.$dok->kode_verifikasi)
            ->assertOk()
            ->assertSee('BAHP/001/2026')
            ->assertSee($dok->hash_sha256);

        // Uji cek hash dengan file berbeda -> tidak cocok
        $filePalsu = UploadedFile::fake()->create('palsu.docx', 10, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document');
        $this->post('/verifikasi-dokumen/'.$dok->kode_verifikasi.'/cek-hash', [
            'berkas' => $filePalsu,
        ])->assertRedirect('/verifikasi-dokumen/'.$dok->kode_verifikasi)
            ->assertSessionHas('hasil_cek.cocok', false);
    }

    public function test_drp_backup_dan_restore_terenkripsi_berhasil(): void
    {
        $tempDir = storage_path('framework/testing/drp-'.uniqid());
        $privateSrc = storage_path('app/private/uji-drp.txt');
        File::ensureDirectoryExists(dirname($privateSrc));
        File::put($privateSrc, 'rahasia-dokumen-uji');

        try {
            $this->artisan('drp:backup', [
                '--tujuan' => $tempDir,
                '--kunci' => 'kunci-drp-super-aman',
                '--retensi' => 7,
            ])->assertExitCode(0);

            $files = glob($tempDir.'/*.enc');
            $this->assertCount(1, $files);
            $encFile = $files[0];

            // Kunci salah ditolak oleh verifikasi HMAC
            $targetRestore = $tempDir.'/restored-private';
            $this->artisan('drp:restore', [
                'file' => $encFile,
                '--kunci' => 'kunci-salah',
                '--target-private' => $targetRestore,
                '--force' => true,
            ])->assertExitCode(1);

            // Kunci benar berhasil memulihkan file privat
            $this->artisan('drp:restore', [
                'file' => $encFile,
                '--kunci' => 'kunci-drp-super-aman',
                '--target-private' => $targetRestore,
                '--force' => true,
            ])->assertExitCode(0);

            $this->assertFileExists($targetRestore.'/uji-drp.txt');
            $this->assertSame('rahasia-dokumen-uji', File::get($targetRestore.'/uji-drp.txt'));
        } finally {
            @unlink($privateSrc);
            File::deleteDirectory($tempDir);
        }
    }
}
