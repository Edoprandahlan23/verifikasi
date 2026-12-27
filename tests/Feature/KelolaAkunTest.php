<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KelolaAkunTest extends TestCase
{
    use RefreshDatabase;

    private function buatUser(string $peran): User
    {
        $user = User::factory()->create();
        $user->peran = $peran;
        $user->save();

        return $user;
    }

    public function test_hanya_admin_yang_dapat_membuka_kelola_akun(): void
    {
        $this->actingAs($this->buatUser('ppk'))->get('/akun')->assertForbidden();
        $this->actingAs($this->buatUser('admin'))->get('/akun')->assertOk();
    }

    public function test_admin_dapat_membuat_akun_dengan_password_ter_hash(): void
    {
        $admin = $this->buatUser('admin');

        $this->actingAs($admin)->post('/akun', [
            'name' => 'Staf Baru',
            'email' => 'baru@verifikasi.test',
            'peran' => 'staf_ppk',
            'password' => 'Rahasia123!',
        ])->assertRedirect('/akun');

        $akun = User::where('email', 'baru@verifikasi.test')->firstOrFail();
        $this->assertSame('staf_ppk', $akun->peran);
        $this->assertTrue((bool) $akun->aktif);
        $this->assertTrue(password_verify('Rahasia123!', $akun->password));
    }

    public function test_password_kosong_saat_ubah_tidak_mengganti_password(): void
    {
        $admin = $this->buatUser('admin');
        $akun = $this->buatUser('ppk');
        $hashLama = $akun->password;

        $this->actingAs($admin)->put('/akun/'.$akun->id, [
            'name' => 'Nama Baru',
            'email' => $akun->email,
            'peran' => 'ppk',
            'password' => '',
        ])->assertRedirect('/akun');

        $akun->refresh();
        $this->assertSame('Nama Baru', $akun->name);
        $this->assertSame($hashLama, $akun->password);
    }

    public function test_admin_tidak_dapat_menonaktifkan_akun_sendiri(): void
    {
        $admin = $this->buatUser('admin');

        $this->actingAs($admin)->post('/akun/'.$admin->id.'/aktif')->assertSessionHas('error');

        $this->assertTrue((bool) $admin->fresh()->aktif);
    }

    public function test_akun_nonaktif_tidak_dapat_login(): void
    {
        $akun = User::factory()->create(['aktif' => false]);
        $akun->peran = 'ppk';
        $akun->save();

        $this->post('/login', ['email' => $akun->email, 'password' => 'password'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }
}
