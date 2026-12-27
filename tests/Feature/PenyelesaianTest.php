<?php

namespace Tests\Feature;

use App\Models\JenisPertanggungjawaban;
use App\Models\PaketPengadaan;
use App\Models\Pengajuan;
use App\Models\Penyedia;
use App\Models\RoKro;
use App\Models\User;
use App\Services\Export\DokumenAdministrasiData;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PenyelesaianTest extends TestCase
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

    /** @return array<string, mixed> */
    private function buatData(): array
    {
        $anggaran = $this->buatAkun('anggaran', 'Bagian Anggaran', 'anggaran@test.local');
        $staf = $this->buatAkun('staf_ppk', 'Staf PPK', 'staf@test.local');
        $ppk = $this->buatAkun('ppk', 'Budi PPK', 'ppk@test.local');
        $bendahara = $this->buatAkun('bendahara', 'Siti Bendahara', 'bendahara@test.local');
        $ppspm = $this->buatAkun('ppspm', 'Dedi PPSPM', 'ppspm@test.local');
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
            'nomor_kontrak' => 'SPK-PAKET/2026',
            'tanggal_kontrak' => '2026-12-01',
            'nomor_spp' => 'SPP-PAKET/2026',
            'nomor_spm' => 'SPM-PAKET/2026',
            'nomor_sp2d' => 'SP2D-PAKET/2026',
        ]);

        $selesai = Pengajuan::create([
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

        $selesaiLain = Pengajuan::create([
            'paket_id' => $paket->id,
            'jenis_id' => $jenis->id,
            'nomor' => 'VER-2026-002',
            'uraian' => 'Realisasi Termin 2 Laptop',
            'nominal' => 20000000,
            'mak' => $ro->kode,
            'pelaksana' => $penyedia->nama,
            'tahap' => 4,
            'status' => 'selesai',
            'dibuat_oleh' => $staf->id,
        ]);

        $proses = Pengajuan::create([
            'paket_id' => $paket->id,
            'jenis_id' => $jenis->id,
            'nomor' => 'VER-2026-003',
            'uraian' => 'Realisasi Masih Diproses',
            'nominal' => 10000000,
            'mak' => $ro->kode,
            'pelaksana' => $penyedia->nama,
            'tahap' => 2,
            'status' => 'proses',
            'dibuat_oleh' => $staf->id,
        ]);

        return compact(
            'anggaran', 'staf', 'ppk', 'bendahara', 'ppspm', 'admin',
            'jenis', 'ro', 'penyedia', 'paket', 'selesai', 'selesaiLain', 'proses'
        );
    }

    public function test_index_hanya_menampilkan_transaksi_selesai_dan_bisa_dicari(): void
    {
        ['staf' => $staf, 'selesai' => $selesai] = $this->buatData();

        $selesai->update([
            'nomor_kontrak' => 'SPK-001/2026',
            'nomor_spp' => 'SPP-001/2026',
            'penyelesaian_diperbarui_oleh' => $staf->id,
            'penyelesaian_diperbarui_pada' => now(),
        ]);

        $this->actingAs($staf)->get('/penyelesaian')
            ->assertOk()
            ->assertSee('VER-2026-001')
            ->assertSee('VER-2026-002')
            ->assertDontSee('VER-2026-003')
            ->assertSee('SPK-001/2026')
            ->assertSee('Catat Administrasi')
            ->assertSee('Ubah Administrasi');

        $this->actingAs($staf)->get('/penyelesaian?q=SPK-001')
            ->assertOk()
            ->assertSee('VER-2026-001')
            ->assertDontSee('VER-2026-002');

        $this->actingAs($staf)->get('/penyelesaian?q=tidak-ada')
            ->assertOk()
            ->assertDontSee('VER-2026-001')
            ->assertSee('Belum ada transaksi yang sesuai.');
    }

    public function test_simpan_menyimpan_data_di_pengajuan_dan_mencatat_audit(): void
    {
        [
            'staf' => $staf, 'ppk' => $ppk, 'bendahara' => $bendahara, 'ppspm' => $ppspm,
            'paket' => $paket, 'selesai' => $selesai, 'selesaiLain' => $selesaiLain,
        ] = $this->buatData();

        // Kontrak/BAST/SPP diisi Staf PPK.
        $this->actingAs($staf)->post("/penyelesaian/{$selesai->id}", [
            'nomor_kontrak' => 'SPK-001/2026',
            'tanggal_kontrak' => '2026-12-01',
            'nomor_bast' => 'BAST-001/2026',
            'tanggal_bast' => '2026-12-10',
            'nomor_spp' => 'SPP-001/2026',
            'tanggal_spp' => '2026-12-11',
        ])->assertRedirect()->assertSessionHas('ok');
        $this->assertEquals($staf->id, (int) $selesai->fresh()->penyelesaian_diperbarui_oleh);

        // SPM diisi PPSPM; data kontrak/BAST/SPP tidak tertimpa.
        $this->actingAs($ppspm)->post("/penyelesaian/{$selesai->id}", [
            'nomor_spm' => 'SPM-001/2026',
            'tanggal_spm' => '2026-12-12',
        ])->assertRedirect()->assertSessionHas('ok');

        // SP2D diisi Bendahara; data lain tetap.
        $this->actingAs($bendahara)->post("/penyelesaian/{$selesai->id}", [
            'nomor_sp2d' => 'SP2D-001/2026',
            'tanggal_sp2d' => '2026-12-13',
        ])->assertRedirect()->assertSessionHas('ok');

        $selesai->refresh();
        $this->assertEquals('SPK-001/2026', $selesai->nomor_kontrak);
        $this->assertEquals('2026-12-01', $selesai->tanggal_kontrak->format('Y-m-d'));
        $this->assertEquals('BAST-001/2026', $selesai->nomor_bast);
        $this->assertEquals('SPP-001/2026', $selesai->nomor_spp);
        $this->assertEquals('SPM-001/2026', $selesai->nomor_spm);
        $this->assertEquals('SP2D-001/2026', $selesai->nomor_sp2d);
        $this->assertEquals('2026-12-13', $selesai->tanggal_sp2d->format('Y-m-d'));
        $this->assertEquals($bendahara->id, (int) $selesai->penyelesaian_diperbarui_oleh);
        $this->assertNotNull($selesai->penyelesaian_diperbarui_pada);

        // PPK juga berwenang memperbarui SPP tanpa menghapus data lain.
        $this->actingAs($ppk)->post("/penyelesaian/{$selesai->id}", [
            'nomor_spp' => 'SPP-001A/2026',
            'tanggal_spp' => '2026-12-11',
        ])->assertRedirect()->assertSessionHas('ok');
        $selesai->refresh();
        $this->assertEquals('SPP-001A/2026', $selesai->nomor_spp);
        $this->assertEquals('SPK-001/2026', $selesai->nomor_kontrak);
        $this->assertEquals('SP2D-001/2026', $selesai->nomor_sp2d);
        $this->assertEquals($ppk->id, (int) $selesai->penyelesaian_diperbarui_oleh);

        // Transaksi lain pada paket yang sama tidak ikut berubah; data paket juga tidak disentuh.
        $selesaiLain->refresh();
        $this->assertNull($selesaiLain->nomor_kontrak);
        $this->assertNull($selesaiLain->nomor_spp);
        $paket->refresh();
        $this->assertEquals('SPK-PAKET/2026', $paket->nomor_kontrak);

        // Field opsional boleh dikosongkan kembali (berpasangan) oleh peran yang berwenang.
        $this->actingAs($staf)->post("/penyelesaian/{$selesai->id}", [
            'nomor_kontrak' => '',
            'tanggal_kontrak' => '',
            'nomor_bast' => '',
            'tanggal_bast' => '',
        ])->assertRedirect();
        $selesai->refresh();
        $this->assertNull($selesai->nomor_kontrak);
        $this->assertNull($selesai->nomor_bast);
        $this->assertEquals('SPP-001A/2026', $selesai->nomor_spp);
        $this->assertEquals('SP2D-001/2026', $selesai->nomor_sp2d);
    }

    public function test_simpan_menolak_pengajuan_yang_belum_selesai(): void
    {
        ['staf' => $staf, 'proses' => $proses] = $this->buatData();

        $this->actingAs($staf)->post("/penyelesaian/{$proses->id}", [
            'nomor_kontrak' => 'SPK-ILLEGAL/2026',
            'tanggal_kontrak' => '2026-12-01',
        ])->assertForbidden();

        $this->assertNull($proses->fresh()->nomor_kontrak);
    }

    public function test_validasi_tanggal_dan_panjang_nomor(): void
    {
        ['staf' => $staf, 'selesai' => $selesai] = $this->buatData();

        $this->actingAs($staf)->post("/penyelesaian/{$selesai->id}", [
            'nomor_kontrak' => str_repeat('A', 101),
            'tanggal_kontrak' => 'bukan-tanggal',
        ])->assertSessionHasErrors(['nomor_kontrak', 'tanggal_kontrak']);

        $this->assertNull($selesai->fresh()->nomor_kontrak);
    }

    public function test_validasi_pasangan_dan_urutan_tanggal(): void
    {
        [
            'staf' => $staf, 'bendahara' => $bendahara, 'ppspm' => $ppspm, 'selesai' => $selesai,
        ] = $this->buatData();

        // Nomor tanpa tanggal (dan sebaliknya) ditolak.
        $this->actingAs($staf)->post("/penyelesaian/{$selesai->id}", [
            'nomor_kontrak' => 'SPK-001/2026',
        ])->assertSessionHasErrors('tanggal_kontrak');

        $this->actingAs($staf)->post("/penyelesaian/{$selesai->id}", [
            'tanggal_bast' => '2026-12-10',
        ])->assertSessionHasErrors('nomor_bast');

        // Tanggal di masa depan ditolak.
        $this->actingAs($staf)->post("/penyelesaian/{$selesai->id}", [
            'nomor_kontrak' => 'SPK-001/2026',
            'tanggal_kontrak' => now()->addDay()->toDateString(),
        ])->assertSessionHasErrors('tanggal_kontrak');

        // Kontrak tidak boleh setelah BAST.
        $this->actingAs($staf)->post("/penyelesaian/{$selesai->id}", [
            'nomor_kontrak' => 'SPK-001/2026',
            'tanggal_kontrak' => '2026-12-10',
            'nomor_bast' => 'BAST-001/2026',
            'tanggal_bast' => '2026-12-05',
        ])->assertSessionHasErrors('tanggal_kontrak');

        // Urutan SPP <= SPM <= SP2D.
        $this->actingAs($staf)->post("/penyelesaian/{$selesai->id}", [
            'nomor_spp' => 'SPP-001/2026',
            'tanggal_spp' => '2026-12-12',
        ])->assertRedirect();

        $this->actingAs($ppspm)->post("/penyelesaian/{$selesai->id}", [
            'nomor_spm' => 'SPM-001/2026',
            'tanggal_spm' => '2026-12-11',
        ])->assertSessionHasErrors('tanggal_spm');
        $this->assertNull($selesai->fresh()->nomor_spm);

        $this->actingAs($ppspm)->post("/penyelesaian/{$selesai->id}", [
            'nomor_spm' => 'SPM-001/2026',
            'tanggal_spm' => '2026-12-12',
        ])->assertRedirect();

        $this->actingAs($bendahara)->post("/penyelesaian/{$selesai->id}", [
            'nomor_sp2d' => 'SP2D-001/2026',
            'tanggal_sp2d' => '2026-12-11',
        ])->assertSessionHasErrors('tanggal_sp2d');
        $this->assertNull($selesai->fresh()->nomor_sp2d);

        $this->assertNull($selesai->fresh()->nomor_kontrak);
    }

    public function test_hak_akses_dan_pemisahan_field_per_peran(): void
    {
        [
            'anggaran' => $anggaran, 'admin' => $admin, 'selesai' => $selesai,
            'staf' => $staf, 'ppk' => $ppk, 'bendahara' => $bendahara, 'ppspm' => $ppspm,
        ] = $this->buatData();

        $this->actingAs($anggaran)->get('/penyelesaian')->assertForbidden();
        $this->actingAs($anggaran)->post("/penyelesaian/{$selesai->id}", ['nomor_spp' => 'X'])->assertForbidden();

        // Admin hanya dapat melihat (tanpa tombol/form pencatatan).
        $this->actingAs($admin)->get('/penyelesaian')
            ->assertOk()
            ->assertSee('VER-2026-001')
            ->assertDontSee('penyelesaian-open', false)
            ->assertDontSee('Catat Administrasi')
            ->assertDontSee('Ubah Administrasi');
        $this->actingAs($admin)->post("/penyelesaian/{$selesai->id}", [
            'nomor_sp2d' => 'ILEGAL-ADMIN',
            'tanggal_sp2d' => '2026-12-13',
        ])->assertForbidden();
        $this->assertNull($selesai->fresh()->nomor_sp2d);

        // Empat peran dapat membuka halaman dan melihat tombol pencatatan.
        foreach ([$staf, $ppk, $bendahara, $ppspm] as $user) {
            $this->actingAs($user)->get('/penyelesaian')
                ->assertOk()
                ->assertSee('penyelesaian-open', false);
        }

        // Field di luar kewenangan ditolak (403), bukan diabaikan diam-diam.
        $this->actingAs($staf)->post("/penyelesaian/{$selesai->id}", [
            'nomor_sp2d' => 'SP2D-STAF', 'tanggal_sp2d' => '2026-12-13',
        ])->assertForbidden();
        $this->actingAs($bendahara)->post("/penyelesaian/{$selesai->id}", [
            'nomor_kontrak' => 'SPK-BENDAHARA', 'tanggal_kontrak' => '2026-12-01',
        ])->assertForbidden();
        $this->actingAs($ppspm)->post("/penyelesaian/{$selesai->id}", [
            'nomor_spp' => 'SPP-PPSPM', 'tanggal_spp' => '2026-12-11',
        ])->assertForbidden();
        $this->actingAs($ppk)->post("/penyelesaian/{$selesai->id}", [
            'nomor_spm' => 'SPM-PPK', 'tanggal_spm' => '2026-12-12',
        ])->assertForbidden();
        $this->assertNull($selesai->fresh()->nomor_sp2d);
        $this->assertNull($selesai->fresh()->nomor_kontrak);

        // Masing-masing peran berhasil mengisi field yang menjadi kewenangannya.
        $this->actingAs($staf)->post("/penyelesaian/{$selesai->id}", [
            'nomor_kontrak' => 'SPK-001/2026', 'tanggal_kontrak' => '2026-12-01',
            'nomor_bast' => 'BAST-001/2026', 'tanggal_bast' => '2026-12-10',
            'nomor_spp' => 'SPP-001/2026', 'tanggal_spp' => '2026-12-11',
        ])->assertRedirect();
        $this->actingAs($ppspm)->post("/penyelesaian/{$selesai->id}", [
            'nomor_spm' => 'SPM-001/2026', 'tanggal_spm' => '2026-12-12',
        ])->assertRedirect();
        $this->actingAs($bendahara)->post("/penyelesaian/{$selesai->id}", [
            'nomor_sp2d' => 'SP2D-001/2026', 'tanggal_sp2d' => '2026-12-13',
        ])->assertRedirect();

        $selesai->refresh();
        $this->assertEquals('SPK-001/2026', $selesai->nomor_kontrak);
        $this->assertEquals('SPM-001/2026', $selesai->nomor_spm);
        $this->assertEquals('SP2D-001/2026', $selesai->nomor_sp2d);
        $this->assertEquals($bendahara->id, (int) $selesai->penyelesaian_diperbarui_oleh);
    }

    public function test_setiap_simpan_dicatat_per_field_di_riwayat(): void
    {
        ['staf' => $staf, 'selesai' => $selesai] = $this->buatData();

        $this->actingAs($staf)->post("/penyelesaian/{$selesai->id}", [
            'nomor_kontrak' => 'SPK-001/2026', 'tanggal_kontrak' => '2026-12-01',
        ])->assertRedirect();
        $this->actingAs($staf)->post("/penyelesaian/{$selesai->id}", [
            'nomor_kontrak' => 'SPK-002/2026', 'tanggal_kontrak' => '2026-12-01',
        ])->assertRedirect();

        $log = \App\Models\PenyelesaianLog::where('pengajuan_id', $selesai->id)
            ->where('field', 'nomor_kontrak')
            ->orderBy('id')
            ->get();

        $this->assertCount(2, $log);
        $this->assertNull($log[0]->nilai_lama);
        $this->assertSame('SPK-001/2026', $log[0]->nilai_baru);
        $this->assertSame('SPK-001/2026', $log[1]->nilai_lama);
        $this->assertSame('SPK-002/2026', $log[1]->nilai_baru);
        $this->assertEquals($staf->id, $log[1]->diubah_oleh);

        // Field yang tidak berubah tidak menghasilkan log baru.
        $this->assertSame(0, \App\Models\PenyelesaianLog::where('pengajuan_id', $selesai->id)
            ->where('field', 'tanggal_kontrak')->count() - 1);

        $this->actingAs($staf)->get("/penyelesaian/{$selesai->id}/riwayat")
            ->assertOk()
            ->assertSee('SPK-002/2026')
            ->assertSee('Staf PPK');
    }

    public function test_finalisasi_hanya_oleh_ppspm_dan_mengunci_data(): void
    {
        [
            'staf' => $staf, 'ppspm' => $ppspm, 'selesai' => $selesai,
        ] = $this->buatData();

        $this->actingAs($staf)->post("/penyelesaian/{$selesai->id}/finalisasi")->assertForbidden();

        $this->actingAs($ppspm)->post("/penyelesaian/{$selesai->id}/finalisasi")->assertRedirect();
        $selesai->refresh();
        $this->assertNotNull($selesai->penyelesaian_final_pada);
        $this->assertEquals($ppspm->id, (int) $selesai->penyelesaian_final_oleh);

        $this->actingAs($staf)->post("/penyelesaian/{$selesai->id}", [
            'nomor_kontrak' => 'SETELAH-KUNCI', 'tanggal_kontrak' => '2026-12-01',
        ])->assertForbidden();
        $this->assertNull($selesai->fresh()->nomor_kontrak);

        $this->actingAs($ppspm)->post("/penyelesaian/{$selesai->id}/finalisasi")->assertForbidden();
    }

    public function test_form_pengajuan_membatasi_sisa_pada_nilai_kontrak(): void
    {
        ['staf' => $staf, 'paket' => $paket] = $this->buatData();

        // Pagu 100 juta, nilai kontrak 30 juta. Realisasi fixture 80 juta, jadi sisa batas 0.
        // Kode lama memakai pagu (sisa 20 juta), sehingga nilai itu tidak boleh muncul.
        $paket->update(['nilai_kontrak' => 30000000]);

        $this->actingAs($staf)->get('/pengajuan/create')
            ->assertOk()
            ->assertSee('data-sisa="0"', false)
            ->assertDontSee('data-sisa="20000000"', false);
    }

    public function test_dokumen_administrasi_mengutamakan_data_penyelesaian_pengajuan(): void
    {
        ['selesai' => $selesai] = $this->buatData();

        // Tanpa data di pengajuan, dokumen memakai data lama pada paket (fallback).
        $data = DokumenAdministrasiData::dari($selesai->fresh(), [
            'jenis_dokumen' => 'BAST',
            'nomor_dokumen' => 'BAST-009/2026',
            'tanggal' => '2026-12-10',
            'nomor_sps' => 'SPS-1/2026',
        ]);
        $this->assertEquals('SPK-PAKET/2026', $data['nomor_kontrak']);
        $this->assertEquals('01 Desember 2026', $data['tanggal_kontrak_teks']);
        $this->assertEquals('SPP-PAKET/2026', $data['nomor_spp']);

        // Data pada pengajuan (modul Penyelesaian) diutamakan.
        $selesai->update([
            'nomor_kontrak' => 'KTR-PENYELESAIAN/2026',
            'tanggal_kontrak' => '2026-12-05',
            'nomor_spp' => 'SPP-PENYELESAIAN/2026',
            'nomor_spm' => 'SPM-PENYELESAIAN/2026',
            'nomor_sp2d' => 'SP2D-PENYELESAIAN/2026',
        ]);

        $data = DokumenAdministrasiData::dari($selesai->fresh(), [
            'jenis_dokumen' => 'BAP',
            'nomor_dokumen' => 'BAP-009/2026',
            'tanggal' => '2026-12-10',
            'nomor_sps' => 'SPS-1/2026',
        ]);
        $this->assertEquals('KTR-PENYELESAIAN/2026', $data['nomor_kontrak']);
        $this->assertEquals('05 Desember 2026', $data['tanggal_kontrak_teks']);
        $this->assertEquals('SPP-PENYELESAIAN/2026', $data['nomor_spp']);
        $this->assertEquals('SPM-PENYELESAIAN/2026', $data['nomor_spm']);
        $this->assertEquals('SP2D-PENYELESAIAN/2026', $data['nomor_sp2d']);
    }
}
