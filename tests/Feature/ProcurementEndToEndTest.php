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

        // 4. Manajer Anggaran: Buat hierarki RKAKL standar SAKTI BHP (RO -> Komponen -> Akun 532111) & Revisi Anggaran
        $this->assertEquals('ro', RoKro::deteksiLevel('7113.EBA.Z03'));
        $this->assertEquals('ro', RoKro::deteksiLevel('7113.EBD.Z27'));

        $this->actingAs($anggaran)->post('/rkakl', [
            'kode' => '7113.EBB.951',
            'nama' => 'Layanan Sarana Internal',
            'level' => 'ro',
        ])->assertRedirect();

        $roNode = RoKro::where('kode', '7113.EBB.951')->firstOrFail();
        $this->assertEquals('ro', $roNode->level);

        $this->actingAs($anggaran)->post('/rkakl', [
            'parent_id' => $roNode->id,
            'kode' => '051',
            'nama' => 'Pengadaan Peralatan Perkantoran',
            'level' => 'komponen',
        ])->assertRedirect();

        $komp = RoKro::where('kode', '051')->where('parent_id', $roNode->id)->firstOrFail();

        $this->actingAs($anggaran)->post('/rkakl', [
            'parent_id' => $komp->id,
            'kode' => '532111',
            'nama' => 'Belanja Modal Peralatan dan Mesin',
            'level' => 'akun',
            'pagu' => 100000000,
        ])->assertRedirect();

        $ro = RoKro::where('kode', '532111')->where('parent_id', $komp->id)->firstOrFail();
        $this->assertEquals(100000000, (float) $ro->pagu);
        $this->assertEquals('7113.EBB.951.051.532111', $ro->kodeLengkap());
        $this->assertEquals(100000000, $roNode->fresh()->paguEfektif());

        // Kode akun sama (532111) di bawah komponen berbeda diperbolehkan, sedangkan di induk sama ditolak
        $this->actingAs($anggaran)->post('/rkakl', [
            'parent_id' => $komp->id,
            'kode' => '532111',
            'nama' => 'Duplikat di induk sama',
            'level' => 'akun',
            'pagu' => 10000000,
        ])->assertSessionHas('error');

        $this->actingAs($anggaran)->post('/rkakl', [
            'parent_id' => $roNode->id,
            'kode' => '052',
            'nama' => 'Komponen Kedua',
            'level' => 'komponen',
        ])->assertRedirect();
        $komp2 = RoKro::where('kode', '052')->where('parent_id', $roNode->id)->firstOrFail();
        $this->actingAs($anggaran)->post('/rkakl', [
            'parent_id' => $komp2->id,
            'kode' => '532111',
            'nama' => 'Belanja Modal Komponen Kedua',
            'level' => 'akun',
            'pagu' => 25000000,
        ])->assertRedirect();
        $this->assertEquals(125000000, $roNode->fresh()->paguEfektif());

        // Revisi pada level non-Akun (RO) harus ditolak
        $this->actingAs($anggaran)->post('/revisi', [
            'nomor_revisi' => 1,
            'tanggal_pengesahan' => '2026-12-13',
            'item' => [
                ['ro_kro_id' => $roNode->id, 'nominal_sesudah' => 200000000],
            ],
        ])->assertSessionHas('error');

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

        // 6. Staff PPK: Paket di level RO (non-Akun) ditolak; HPS > Pagu Paket ditolak; Multi-paket pada 1 Akun berhasil
        $this->actingAs($staf)->post('/paket', [
            'ro_kro_id' => $roNode->id,
            'kode_rup' => 'RUP-NON-AKUN',
            'nama' => 'Paket Salah Level',
            'metode_pemilihan' => 'Pengadaan Langsung',
            'jenis_pengadaan' => 'Barang',
            'waktu_pelaksanaan' => 'Desember 2026',
            'jalur_pembayaran' => 'LS',
        ])->assertSessionHas('error');

        $this->actingAs($staf)->post('/paket', [
            'ro_kro_id' => $ro->id,
            'pagu_paket' => 80000000,
            'kode_rup' => 'RUP-999',
            'nama' => 'Paket Gagal HPS',
            'metode_pemilihan' => 'Pengadaan Langsung',
            'jenis_pengadaan' => 'Barang',
            'waktu_pelaksanaan' => 'Desember 2026',
            'jalur_pembayaran' => 'LS',
            'nilai_hps' => 90000000, // melebihi pagu paket 80jt
        ])->assertSessionHas('error');

        $this->actingAs($staf)->post('/paket', [
            'ro_kro_id' => $ro->id,
            'pagu_paket' => 80000000,
            'kode_rup' => 'RUP-2026-001',
            'nama' => 'Pengadaan Laptop Operasional',
            'metode_pemilihan' => 'E-Purchasing',
            'jenis_pengadaan' => 'Barang',
            'jenis_kontrak' => 'Lumsum',
            'nilai_hps' => 78000000,
            'nilai_kontrak' => 75000000,
            'waktu_pelaksanaan' => 'Desember 2026',
            'jalur_pembayaran' => 'UP/GU',
            'penyedia_id' => $penyedia->id,
        ])->assertRedirect('/paket');

        // Paket kedua pada Akun yang sama (sisa 40jt dari 120jt) harus diterima, sedangkan > 40jt ditolak
        $this->actingAs($staf)->post('/paket', [
            'ro_kro_id' => $ro->id,
            'pagu_paket' => 50000000,
            'kode_rup' => 'RUP-2026-OVER',
            'nama' => 'Paket Melebihi Sisa Akun',
            'metode_pemilihan' => 'Pengadaan Langsung',
            'jenis_pengadaan' => 'Barang',
            'waktu_pelaksanaan' => 'Desember 2026',
            'jalur_pembayaran' => 'LS',
        ])->assertSessionHas('error');

        $this->actingAs($staf)->post('/paket', [
            'ro_kro_id' => $ro->id,
            'pagu_paket' => 40000000,
            'kode_rup' => 'RUP-2026-002',
            'nama' => 'Pengadaan Printer & Scanner',
            'metode_pemilihan' => 'E-Purchasing',
            'jenis_pengadaan' => 'Barang',
            'waktu_pelaksanaan' => 'Desember 2026',
            'jalur_pembayaran' => 'LS',
        ])->assertRedirect('/paket');

        $paket = PaketPengadaan::where('kode_rup', 'RUP-2026-001')->firstOrFail();
        $this->assertEquals(80000000, $paket->totalPagu());
        $this->assertEquals('UP/GU', $paket->jalur_pembayaran);
        $this->assertEquals('PT Solusi Teknologi Dummy', $paket->nama_penyedia);

        // Bendahara melihat jalur pembayaran di /pembayaran
        $this->actingAs($bendahara)->get('/pembayaran')
            ->assertOk()
            ->assertSee('UP/GU')
            ->assertSee('Pengadaan Laptop Operasional');

        // 7. Staff PPK: Realisasi melebihi nilai kontrak (75jt) ditolak meski di bawah pagu paket (80jt)
        $this->actingAs($staf)->post('/pengajuan', [
            'paket_id' => $paket->id,
            'jenis_id' => $jenis->id,
            'nomor' => 'VER-2026-OVER',
            'uraian' => 'Realisasi Melebihi Kontrak',
            'nominal' => 78000000,
            'mak' => $ro->kodeLengkap(),
            'pelaksana' => $penyedia->nama,
        ])->assertSessionHas('error');

        // Buat pengajuan realisasi valid dari paket dan jalankan alur verifikasi penuh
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

        // Pencatatan administrasi pada modul Penyelesaian tersimpan di transaksi (bukan paket)
        // dan dipisah per kewenangan peran: Staf PPK (kontrak/BAST/SPP), PPSPM (SPM), Bendahara (SP2D).
        $this->actingAs($staf)->post("/penyelesaian/{$pengajuan->id}", [
            'nomor_kontrak' => 'SPK-001/2026',
            'tanggal_kontrak' => '2026-12-01',
            'nomor_bast' => 'BAST-001/2026',
            'tanggal_bast' => '2026-12-10',
            'nomor_spp' => 'SPP-001/2026',
            'tanggal_spp' => '2026-12-11',
        ])->assertRedirect();
        $this->actingAs($ppspm)->post("/penyelesaian/{$pengajuan->id}", [
            'nomor_spm' => 'SPM-001/2026',
            'tanggal_spm' => '2026-12-12',
        ])->assertRedirect();
        $this->actingAs($bendahara)->post("/penyelesaian/{$pengajuan->id}", [
            'nomor_sp2d' => 'SP2D-001/2026',
            'tanggal_sp2d' => '2026-12-13',
        ])->assertRedirect();

        $pengajuan->refresh();
        $this->assertEquals('SPK-001/2026', $pengajuan->nomor_kontrak);
        $this->assertEquals('SPM-001/2026', $pengajuan->nomor_spm);
        $this->assertEquals('SP2D-001/2026', $pengajuan->nomor_sp2d);
        $this->assertEquals($bendahara->id, (int) $pengajuan->penyelesaian_diperbarui_oleh);
        $this->assertNull($paket->fresh()->nomor_kontrak);
        $this->actingAs($bendahara)->get('/penyelesaian')->assertOk()->assertSee('SPK-001/2026');

        // Revisi turun di bawah total pagu paket yang sudah dialokasikan (120jt) harus ditolak
        $this->actingAs($anggaran)->post('/revisi', [
            'nomor_revisi' => 2,
            'tanggal_pengesahan' => '2026-12-14',
            'item' => [
                ['ro_kro_id' => $ro->id, 'nominal_sesudah' => 100000000],
            ],
        ])->assertSessionHas('error');

        // 8. Cek Dashboard Manajer Anggaran menampilkan angka realisasi selesai 50jt & halaman RKAKL/Paket/Revisi render bersih
        $this->actingAs($anggaran)->get('/')
            ->assertOk()
            ->assertSee('50.000.000');

        $this->actingAs($anggaran)->get('/rkakl?level=akun')
            ->assertOk()
            ->assertSee('7113.EBB.951')
            ->assertSee('7113.EBB.951.051.532111');

        $this->actingAs($anggaran)->get("/rkakl/{$ro->id}")
            ->assertOk()
            ->assertSee('Pengadaan Laptop Operasional')
            ->assertSee('Pengadaan Printer');

        $this->actingAs($anggaran)->get('/revisi/baru')
            ->assertOk()
            ->assertSee('7113.EBB.951.051.532111');

        $this->actingAs($staf)->get('/paket')
            ->assertOk()
            ->assertSee('7113.EBB.951.051.532111');

        $this->actingAs($staf)->get('/paket/baru')->assertOk();

        // Pemisahan tugas: Staf PPK hanya read-only di RKAKL; Anggaran dilarang akses Penyelesaian/Administrasi; Admin read-only di Penyelesaian
        $this->actingAs($staf)->get('/rkakl')->assertOk();
        $this->actingAs($staf)->post('/rkakl', [
            'kode' => '521211',
            'nama' => 'Ilegal oleh Staf PPK',
            'pagu' => 1000000,
        ])->assertForbidden();
        $this->actingAs($anggaran)->get('/penyelesaian')->assertForbidden();
        $this->actingAs($anggaran)->get('/administrasi')->assertForbidden();
        $this->actingAs($admin)->post("/penyelesaian/{$pengajuan->id}", [
            'nomor_sp2d' => 'ILEGAL-ADMIN',
        ])->assertForbidden();

        // PPK: read-only di RUP (/paket), Manajemen RKAKL (/rkakl), dan akses Validasi Void
        $this->actingAs($ppk)->get('/paket')->assertOk()->assertSee('Pengadaan Laptop Operasional');
        $this->actingAs($ppk)->get('/rkakl?level=akun')->assertOk()->assertSee('7113.EBB.951.051.532111');
        $this->actingAs($ppk)->get('/validasi-void')->assertOk();
        $this->actingAs($ppk)->post('/paket', ['kode_rup' => 'ILEGAL-PPK'])->assertForbidden();
        $this->actingAs($ppk)->post('/rkakl', ['kode' => '521211', 'nama' => 'Ilegal'])->assertForbidden();

        // PPSPM: read-only di Manajemen RKAKL untuk pengujian pembebanan MAK & pagu DIPA
        $this->actingAs($ppspm)->get('/rkakl?level=akun')->assertOk()->assertSee('7113.EBB.951.051.532111');
        $this->actingAs($ppspm)->post('/rkakl', ['kode' => '521211', 'nama' => 'Ilegal PPSPM'])->assertForbidden();

        // 9. Cek Ekspor Excel & Word
        $this->actingAs($staf)->get("/pengajuan/{$pengajuan->id}/unduh/xlsx")->assertOk();
        $this->actingAs($staf)->get("/pengajuan/{$pengajuan->id}/unduh/docx/ppk")->assertOk();
        $this->actingAs($staf)->get("/pengajuan/{$pengajuan->id}/unduh/docx/ppspm")->assertOk();
    }
}
