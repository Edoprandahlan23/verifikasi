<?php

namespace Tests\Feature;

use App\Models\JenisPertanggungjawaban;
use App\Models\MasterDokumen;
use App\Models\PaketPengadaan;
use App\Models\Pengajuan;
use App\Models\Penyedia;
use App\Models\RoKro;
use App\Models\TemplateChecklist;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ProcurementEndToEndTest extends TestCase
{
    use RefreshDatabase;

    private function buatAkun(string $peran, string $email): User
    {
        $user = User::create([
            'name' => ucfirst($peran),
            'email' => $email,
            'password' => Hash::make('password'),
        ]);
        $user->peran = $peran;
        $user->save();

        return $user;
    }

    public function test_semua_fitur_procurement_dan_verifikasi_berjalan_lancar(): void
    {
        // 1. Buat akun dummy untuk semua peran
        $anggaran = $this->buatAkun('anggaran', 'anggaran.test@verifikasi.test');
        $staf = $this->buatAkun('staf_ppk', 'staf.test@verifikasi.test');
        $ppk = $this->buatAkun('ppk', 'ppk.test@verifikasi.test');
        $bendahara = $this->buatAkun('bendahara', 'bendahara.test@verifikasi.test');
        $ppspm = $this->buatAkun('ppspm', 'ppspm.test@verifikasi.test');
        $admin = $this->buatAkun('admin', 'admin.test@verifikasi.test');

        // 2. Buat master jenis & dokumen dummy
        $jenis = JenisPertanggungjawaban::create([
            'kode' => 'PBD',
            'nama' => 'Pengadaan Barang Dummy',
            'urutan' => 1,
            'aktif' => true,
        ]);
        $dokPpk = MasterDokumen::create([
            'nama' => 'Kontrak / SPK Dummy',
        ]);
        $dokPpspm = MasterDokumen::create([
            'nama' => 'Kuitansi / Bukti Bayar Dummy',
        ]);
        TemplateChecklist::create([
            'jenis_id' => $jenis->id,
            'dokumen_id' => $dokPpk->id,
            'set_checklist' => 'ppk',
            'urutan' => 1,
            'wajib' => true,
        ]);
        TemplateChecklist::create([
            'jenis_id' => $jenis->id,
            'dokumen_id' => $dokPpspm->id,
            'set_checklist' => 'ppspm',
            'urutan' => 1,
            'wajib' => true,
        ]);

        // 3. Cek Dashboard untuk semua peran
        foreach ([$anggaran, $staf, $ppk, $bendahara, $ppspm, $admin] as $u) {
            $this->actingAs($u)->get('/')->assertOk();
        }

        // 4. Manajer Anggaran: Buat RO/KRO & Revisi Anggaran
        $this->actingAs($anggaran)->post('/rkakl', [
            'kode' => '1234.ABC.001',
            'nama' => 'Pengadaan Perangkat TI Dummy',
            'pagu' => 100000000,
        ])->assertRedirect();

        $ro = RoKro::where('kode', '1234.ABC.001')->firstOrFail();
        $this->assertEquals(100000000, (float) $ro->pagu);

        $this->actingAs($anggaran)->post('/revisi', [
            'nomor_revisi' => 1,
            'tanggal_pengesahan' => '2026-12-13',
            'item' => [
                ['ro_kro_id' => $ro->id, 'nominal_sesudah' => 120000000],
            ],
        ])->assertRedirect();

        $ro->refresh();
        $this->assertEquals(120000000, (float) $ro->pagu);

        // 5. Staff PPK: Buat Master Penyedia; peran lain hanya bisa melihat
        $this->actingAs($ppk)->post('/penyedia', [
            'nama' => 'PT Ilegal',
        ])->assertForbidden();

        $this->actingAs($staf)->post('/penyedia', [
            'nama' => 'PT Solusi Teknologi Dummy',
            'npwp' => '01.234.567.8-901.000',
            'is_pkp' => '1',
            'nama_bank' => 'Bank Mandiri',
            'nomor_rekening' => '123000999888',
            'atas_nama_rekening' => 'PT Solusi Teknologi Dummy',
        ])->assertRedirect('/penyedia');

        $penyedia = Penyedia::where('nama', 'PT Solusi Teknologi Dummy')->firstOrFail();
        $this->assertTrue($penyedia->is_pkp);
        $this->actingAs($bendahara)->get('/penyedia')->assertOk()->assertSee('PT Solusi Teknologi Dummy');

        // 6. Staff PPK: Validasi HPS > Pagu ditolak, Paket valid tersimpan dengan Jalur UP/GU & nomor dokumen
        $this->actingAs($staf)->post('/paket', [
            'ro_kro_id' => $ro->id,
            'kode_rup' => 'RUP-999',
            'nama' => 'Paket Gagal HPS',
            'metode_pemilihan' => 'Pengadaan Langsung',
            'jenis_pengadaan' => 'Barang',
            'waktu_pelaksanaan' => 'Desember 2026',
            'jalur_pembayaran' => 'LS',
            'nilai_hps' => 150000000, // melebihi pagu 120jt
        ])->assertSessionHas('error');

        $this->actingAs($staf)->post('/paket', [
            'ro_kro_id' => $ro->id,
            'kode_rup' => 'RUP-2026-001',
            'nama' => 'Pengadaan Laptop Operasional',
            'metode_pemilihan' => 'E-Purchasing',
            'jenis_pengadaan' => 'Barang',
            'jenis_kontrak' => 'Lumsum',
            'nilai_hps' => 110000000,
            'nilai_kontrak' => 105000000,
            'waktu_pelaksanaan' => 'Desember 2026',
            'jalur_pembayaran' => 'UP/GU',
            'penyedia_id' => $penyedia->id,
            'nomor_kontrak' => 'SPK-001/2026',
            'tanggal_kontrak' => '2026-12-01',
            'nomor_bast' => 'BAST-001/2026',
            'tanggal_bast' => '2026-12-10',
            'nomor_spp' => 'SPP-001/2026',
            'tanggal_spp' => '2026-12-11',
            'nomor_spm' => 'SPM-001/2026',
            'tanggal_spm' => '2026-12-12',
            'nomor_sp2d' => 'SP2D-001/2026',
            'tanggal_sp2d' => '2026-12-13',
        ])->assertRedirect('/paket');

        $paket = PaketPengadaan::where('kode_rup', 'RUP-2026-001')->firstOrFail();
        $this->assertEquals('UP/GU', $paket->jalur_pembayaran);
        $this->assertEquals('PT Solusi Teknologi Dummy', $paket->nama_penyedia);
        $this->assertEquals('SPK-001/2026', $paket->nomor_kontrak);

        // Bendahara melihat jalur pembayaran di /pembayaran
        $this->actingAs($bendahara)->get('/pembayaran')
            ->assertOk()
            ->assertSee('UP/GU')
            ->assertSee('Pengadaan Laptop Operasional');

        // 7. Staff PPK: Buat pengajuan realisasi dari paket dan jalankan alur verifikasi penuh
        $this->actingAs($staf)->post('/pengajuan', [
            'paket_id' => $paket->id,
            'jenis_id' => $jenis->id,
            'nomor' => 'VER-2026-001',
            'uraian' => 'Realisasi Termin 1 Laptop',
            'nominal' => 50000000,
            'mak' => $ro->kode,
            'pelaksana' => $penyedia->nama,
        ])->assertRedirect();

        $pengajuan = Pengajuan::where('nomor', 'VER-2026-001')->firstOrFail();
        $this->assertEquals(1, (int) $pengajuan->tahap);

        // Staff PPK kirim ke PPK
        $itemStaf = $pengajuan->checklist()->where('peran', 'staf_ppk')->firstOrFail();
        $this->actingAs($staf)->post("/pengajuan/{$pengajuan->id}/proses", [
            'keputusan' => 'setuju',
            'hasil' => [$itemStaf->id => 'ada'],
        ])->assertRedirect();

        $pengajuan->refresh();
        $this->assertEquals(2, (int) $pengajuan->tahap);

        // PPK setujui ke Bendahara
        $itemPpk = $pengajuan->checklist()->where('peran', 'ppk')->firstOrFail();
        $this->actingAs($ppk)->post("/pengajuan/{$pengajuan->id}/proses", [
            'keputusan' => 'setuju',
            'hasil' => [$itemPpk->id => 'ada'],
        ])->assertRedirect();

        $pengajuan->refresh();
        $this->assertEquals(3, (int) $pengajuan->tahap);

        // Bendahara kirim ke PPSPM
        $itemBendahara = $pengajuan->checklist()->where('peran', 'bendahara')->firstOrFail();
        $this->actingAs($bendahara)->post("/pengajuan/{$pengajuan->id}/proses", [
            'keputusan' => 'setuju',
            'hasil' => [$itemBendahara->id => 'ada'],
        ])->assertRedirect();

        $pengajuan->refresh();
        $this->assertEquals(4, (int) $pengajuan->tahap);

        // PPSPM setujui & selesaikan
        $itemPpspm = $pengajuan->checklist()->where('peran', 'ppspm')->firstOrFail();
        $this->actingAs($ppspm)->post("/pengajuan/{$pengajuan->id}/proses", [
            'keputusan' => 'setuju',
            'hasil' => [$itemPpspm->id => 'ada'],
        ])->assertRedirect();

        $pengajuan->refresh();
        $this->assertEquals('selesai', $pengajuan->status);

        // 8. Cek Dashboard Manajer Anggaran menampilkan angka realisasi selesai 50jt
        $this->actingAs($anggaran)->get('/')
            ->assertOk()
            ->assertSee('50.000.000');

        // 9. Cek Ekspor Excel & Word
        $this->actingAs($staf)->get("/pengajuan/{$pengajuan->id}/unduh/xlsx")->assertOk();
        $this->actingAs($staf)->get("/pengajuan/{$pengajuan->id}/unduh/docx/ppk")->assertOk();
        $this->actingAs($staf)->get("/pengajuan/{$pengajuan->id}/unduh/docx/ppspm")->assertOk();
    }
}
