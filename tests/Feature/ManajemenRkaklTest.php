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
}
