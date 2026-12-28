<?php

namespace Tests\Feature;

use App\Models\RoKro;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ManajemenRkaklTest extends TestCase
{
    use RefreshDatabase;

    private function buatAkunAnggaran(): User
    {
        $user = User::create([
            'name' => 'Bagian Anggaran',
            'email' => 'anggaran.rkakl@verifikasi.test',
            'password' => Hash::make('password'),
        ]);
        $user->peran = 'anggaran';
        $user->save();

        return $user;
    }

    public function test_pagu_hanya_disimpan_untuk_level_akun(): void
    {
        $anggaran = $this->buatAkunAnggaran();

        $this->actingAs($anggaran)->post('/rkakl', [
            'kode' => '135.BF',
            'nama' => 'Program Penegakan dan Pelayanan Hukum',
            'level' => 'program',
            'pagu' => 999000000,
        ])->assertRedirect();

        $program = RoKro::where('kode', '135.BF')->firstOrFail();
        $this->assertEquals('program', $program->level);
        $this->assertEquals(0, (float) $program->pagu);

        $this->actingAs($anggaran)->post('/rkakl', [
            'parent_id' => $program->id,
            'kode' => '7110',
            'nama' => 'Penyelenggaraan Administrasi Hukum Umum di Wilayah',
            'level' => 'kegiatan',
            'pagu' => 500000000,
        ])->assertRedirect();

        $kegiatan = RoKro::where('kode', '7110')->where('parent_id', $program->id)->firstOrFail();
        $this->assertEquals(0, (float) $kegiatan->pagu);

        $this->actingAs($anggaran)->post('/rkakl', [
            'parent_id' => $kegiatan->id,
            'kode' => '521211',
            'nama' => 'Belanja Bahan',
            'level' => 'akun',
            'pagu' => 25000000,
        ])->assertRedirect();

        $akun = RoKro::where('kode', '521211')->where('parent_id', $kegiatan->id)->firstOrFail();
        $this->assertEquals(25000000, (float) $akun->pagu);
        $this->assertEquals(25000000, $program->fresh()->paguEfektif());
    }

    public function test_tambah_pos_mewajibkan_kode_dan_nama(): void
    {
        $anggaran = $this->buatAkunAnggaran();

        $this->actingAs($anggaran)
            ->from('/rkakl')
            ->post('/rkakl', ['level' => 'akun'])
            ->assertRedirect('/rkakl')
            ->assertSessionHasErrors(['kode', 'nama']);
    }

    public function test_error_bisnis_kode_duplikat_menempel_di_field_kode(): void
    {
        $anggaran = $this->buatAkunAnggaran();

        $this->actingAs($anggaran)->post('/rkakl', [
            'kode' => '135.BF',
            'nama' => 'Program Penegakan dan Pelayanan Hukum',
            'level' => 'program',
        ])->assertRedirect();

        $response = $this->actingAs($anggaran)
            ->from('/rkakl')
            ->post('/rkakl', [
                'kode' => '135.BF',
                'nama' => 'Program Duplikat',
                'level' => 'program',
            ]);

        $response->assertRedirect('/rkakl');
        $response->assertSessionHasErrors('kode');
        $response->assertSessionHas('error');
    }

    public function test_error_bisnis_level_induk_menempel_di_field_level(): void
    {
        $anggaran = $this->buatAkunAnggaran();

        $this->actingAs($anggaran)->post('/rkakl', [
            'kode' => '135.BF',
            'nama' => 'Program Penegakan dan Pelayanan Hukum',
            'level' => 'program',
        ])->assertRedirect();
        $program = RoKro::where('kode', '135.BF')->firstOrFail();

        $response = $this->actingAs($anggaran)
            ->from('/rkakl')
            ->post('/rkakl', [
                'parent_id' => $program->id,
                'kode' => '135.AA',
                'nama' => 'Level Salah',
                'level' => 'program',
            ]);

        $response->assertRedirect('/rkakl');
        $response->assertSessionHasErrors('level');
    }

    public function test_validasi_pagu_target_induk_dan_balance(): void
    {
        $anggaran = $this->buatAkunAnggaran();

        $this->actingAs($anggaran)->post('/rkakl', [
            'kode' => '135.BF',
            'nama' => 'Program Penegakan dan Pelayanan Hukum',
            'level' => 'program',
            'pagu_target' => 10000000,
        ])->assertRedirect();
        $program = RoKro::where('kode', '135.BF')->firstOrFail();

        $this->actingAs($anggaran)->post('/rkakl', [
            'parent_id' => $program->id,
            'kode' => '7110',
            'nama' => 'Kegiatan A',
            'level' => 'kegiatan',
            'pagu_target' => 6000000,
        ])->assertRedirect();

        $res = $this->actingAs($anggaran)
            ->from('/rkakl/'.$program->id)
            ->post('/rkakl', [
                'parent_id' => $program->id,
                'kode' => '7111',
                'nama' => 'Kegiatan B Terlalu Besar',
                'level' => 'kegiatan',
                'pagu_target' => 5000000,
            ]);

        $res->assertRedirect('/rkakl/'.$program->id);
        $res->assertSessionHasErrors('pagu_target');
        $this->assertEquals(4000000.0, $program->fresh()->sisaPaguUntukAnak());
    }

    public function test_detail_akun_belanja_rollup_otomatis_ke_pagu_induk(): void
    {
        $anggaran = $this->buatAkunAnggaran();

        $program = RoKro::create(['kode' => '135.BF', 'nama' => 'Program', 'level' => 'program', 'pagu' => 0, 'status' => 'aktif', 'dibuat_oleh' => $anggaran->id]);
        $akun = RoKro::create(['parent_id' => $program->id, 'kode' => '522141', 'nama' => 'Belanja Sewa', 'level' => 'akun', 'pagu' => 0, 'status' => 'aktif', 'dibuat_oleh' => $anggaran->id]);

        $this->actingAs($anggaran)->post('/rkakl/'.$akun->id.'/detil', [
            'tipe' => 'item',
            'uraian' => 'Sewa Kendaraan Insidentil Aceh',
            'volume' => 2,
            'satuan' => 'UH',
            'harga_satuan' => 962000,
            'keterangan' => 'SBM',
        ])->assertRedirect();

        $this->actingAs($anggaran)->post('/rkakl/'.$akun->id.'/detil', [
            'tipe' => 'item',
            'uraian' => 'Sewa Kendaraan Insidentil Sumbar',
            'volume' => 2,
            'satuan' => 'UH',
            'harga_satuan' => 922000,
            'keterangan' => 'SBM',
        ])->assertRedirect();

        $this->assertEquals(3768000.0, (float) $akun->fresh()->pagu);
        $this->assertEquals(3768000.0, $program->fresh()->paguEfektif());

        $detil = $akun->detils()->firstOrFail();
        $this->actingAs($anggaran)->delete('/rkakl/'.$akun->id.'/detil/'.$detil->id)->assertRedirect();
        $this->assertEquals(1844000.0, (float) $akun->fresh()->pagu);
    }

    public function test_filter_rkakl_berjenjang(): void
    {
        $anggaran = $this->buatAkunAnggaran();
        $p1 = RoKro::create(['kode' => '135.BF', 'nama' => 'Program BF', 'level' => 'program', 'pagu' => 0, 'status' => 'aktif', 'dibuat_oleh' => $anggaran->id]);
        $p2 = RoKro::create(['kode' => '135.WA', 'nama' => 'Program WA', 'level' => 'program', 'pagu' => 0, 'status' => 'aktif', 'dibuat_oleh' => $anggaran->id]);
        RoKro::create(['parent_id' => $p1->id, 'kode' => '7110', 'nama' => 'Kegiatan BF', 'level' => 'kegiatan', 'pagu' => 0, 'status' => 'aktif', 'dibuat_oleh' => $anggaran->id]);
        RoKro::create(['parent_id' => $p2->id, 'kode' => '6891', 'nama' => 'Kegiatan WA', 'level' => 'kegiatan', 'pagu' => 0, 'status' => 'aktif', 'dibuat_oleh' => $anggaran->id]);

        $res = $this->actingAs($anggaran)->get('/rkakl?program_id='.$p1->id);
        $res->assertOk();
        $res->assertViewHas('items', function ($items) {
            $names = $items->pluck('nama')->all();

            return in_array('Kegiatan BF', $names, true) && ! in_array('Kegiatan WA', $names, true);
        });
    }
}
