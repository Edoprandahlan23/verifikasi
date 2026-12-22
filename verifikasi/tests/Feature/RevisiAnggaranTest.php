<?php

namespace Tests\Feature;

use App\Models\PaketPengadaan;
use App\Models\RoKro;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RevisiAnggaranTest extends TestCase
{
    use RefreshDatabase;

    private function buatBagianAnggaran(): User
    {
        $user = User::create([
            'name' => 'Bagian Anggaran',
            'email' => 'anggaran.revisi@verifikasi.test',
            'password' => Hash::make('password'),
        ]);
        $user->peran = 'anggaran';
        $user->save();

        return $user;
    }

    private function buatAkunDenganPagu(User $anggaran, float $pagu = 100000000): RoKro
    {
        $this->actingAs($anggaran)->post('/rkakl', [
            'kode' => '7113.EBB.951',
            'nama' => 'Layanan Sarana Internal',
            'level' => 'ro',
        ])->assertRedirect();

        $roNode = RoKro::where('kode', '7113.EBB.951')->firstOrFail();

        $this->actingAs($anggaran)->post('/rkakl', [
            'parent_id' => $roNode->id,
            'kode' => '051',
            'nama' => 'Pengadaan Peralatan Perkantoran',
            'level' => 'komponen',
        ])->assertRedirect();

        $komponen = RoKro::where('kode', '051')->where('parent_id', $roNode->id)->firstOrFail();

        $this->actingAs($anggaran)->post('/rkakl', [
            'parent_id' => $komponen->id,
            'kode' => '532111',
            'nama' => 'Belanja Modal Peralatan dan Mesin',
            'level' => 'akun',
            'pagu' => $pagu,
        ])->assertRedirect();

        return RoKro::where('kode', '532111')->where('parent_id', $komponen->id)->firstOrFail();
    }

    public function test_form_revisi_baru_menampilkan_panduan_dan_tanggal_default(): void
    {
        $anggaran = $this->buatBagianAnggaran();
        $akun = $this->buatAkunDenganPagu($anggaran);

        $this->actingAs($anggaran)
            ->get('/revisi/baru')
            ->assertOk()
            ->assertSee('id="cari-info"', false)
            ->assertSee('revisi-item-head', false)
            ->assertSee('name="item[0][nominal_sesudah]"', false)
            ->assertSee('data-minimal="0"', false)
            ->assertSee('value="'.now()->toDateString().'"', false)
            ->assertSee($akun->kodeLengkap());
    }

    public function test_form_revisi_baru_menampilkan_batas_minimal_dari_pagu_paket(): void
    {
        $anggaran = $this->buatBagianAnggaran();
        $akun = $this->buatAkunDenganPagu($anggaran, 100000000);

        PaketPengadaan::forceCreate([
            'ro_kro_id' => $akun->id,
            'pagu_paket' => 80000000,
            'kode_rup' => 'RUP-2026-001',
            'nama' => 'Pengadaan Laptop Operasional',
            'metode_pemilihan' => 'E-Purchasing',
            'jenis_pengadaan' => 'Barang',
            'waktu_pelaksanaan' => 'Desember 2026',
            'dibuat_oleh' => $anggaran->id,
        ]);

        $this->actingAs($anggaran)
            ->get('/revisi/baru')
            ->assertOk()
            ->assertSee('data-minimal="80000000"', false);
    }

    public function test_error_validasi_item_tampil_per_baris_dan_input_lama_dipertahankan(): void
    {
        $anggaran = $this->buatBagianAnggaran();

        $this->actingAs($anggaran)
            ->from('/revisi/baru')
            ->followingRedirects()
            ->post('/revisi', [
                'nomor_revisi' => '',
                'tanggal_pengesahan' => '',
                'item' => [
                    ['ro_kro_id' => '', 'nominal_sesudah' => ''],
                ],
            ])
            ->assertOk()
            ->assertSee('data-server-invalid="1"', false)
            ->assertSee('is-invalid', false);
    }

    public function test_error_bisnis_nominal_di_bawah_pagu_paket_menempel_di_field(): void
    {
        $anggaran = $this->buatBagianAnggaran();
        $akun = $this->buatAkunDenganPagu($anggaran, 100000000);

        PaketPengadaan::forceCreate([
            'ro_kro_id' => $akun->id,
            'pagu_paket' => 80000000,
            'kode_rup' => 'RUP-2026-001',
            'nama' => 'Pengadaan Laptop Operasional',
            'metode_pemilihan' => 'E-Purchasing',
            'jenis_pengadaan' => 'Barang',
            'waktu_pelaksanaan' => 'Desember 2026',
            'dibuat_oleh' => $anggaran->id,
        ]);

        $response = $this->actingAs($anggaran)
            ->from('/revisi/baru')
            ->post('/revisi', [
                'nomor_revisi' => 1,
                'tanggal_pengesahan' => now()->toDateString(),
                'item' => [
                    ['ro_kro_id' => $akun->id, 'nominal_sesudah' => 70000000],
                ],
            ]);

        $response->assertRedirect('/revisi/baru');
        $response->assertSessionHasErrors('item.0.nominal_sesudah');
        $response->assertSessionHas('error');
    }
}
