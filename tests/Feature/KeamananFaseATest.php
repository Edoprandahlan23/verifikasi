<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class KeamananFaseATest extends TestCase
{
    use RefreshDatabase;

    private function buatUser(string $peran = 'ppk', bool $aktif = true): User
    {
        $user = User::factory()->create([
            'password' => Hash::make('PasswordKuat1!'),
            'aktif' => $aktif,
        ]);
        $user->peran = $peran;
        $user->save();

        return $user;
    }

    public function test_rate_limiting_login_memblokir_setelah_5_percobaan_gagal(): void
    {
        $user = $this->buatUser('ppk');

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', [
                'email' => $user->email,
                'password' => 'salah-terus',
            ])->assertSessionHasErrors('email');
        }

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'PasswordKuat1!',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertStringContainsString(
            'Terlalu banyak percobaan masuk',
            session('errors')->first('email')
        );
        $this->assertGuest();
    }

    public function test_response_memiliki_security_headers(): void
    {
        $response = $this->get('/login');

        $response->assertOk()
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=()')
            ->assertHeader('X-Permitted-Cross-Domain-Policies', 'none');

        $this->assertNotNull($response->headers->get('Content-Security-Policy'));
    }

    public function test_akun_nonaktif_dipaksa_logout_saat_mengakses_halaman_terautentikasi(): void
    {
        $user = $this->buatUser('ppk', true);

        $this->actingAs($user);
        $user->aktif = false;
        $user->save();

        $this->get('/')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_admin_menonaktifkan_akun_menghapus_sesi_dan_remember_token(): void
    {
        $admin = $this->buatUser('admin', true);
        $target = $this->buatUser('ppk', true);
        $target->setRememberToken('token-lama');
        $target->save();

        DB::table('sessions')->insert([
            'id' => 'sesi-target-1',
            'user_id' => $target->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'TestAgent',
            'payload' => base64_encode('test'),
            'last_activity' => time(),
        ]);

        $this->actingAs($admin)
            ->post('/akun/'.$target->id.'/aktif')
            ->assertRedirect();

        $target->refresh();
        $this->assertFalse((bool) $target->aktif);
        $this->assertNull($target->remember_token);
        $this->assertDatabaseMissing('sessions', ['user_id' => $target->id]);
    }

    public function test_kebijakan_password_menolak_password_lemah_saat_buat_akun(): void
    {
        $admin = $this->buatUser('admin', true);

        $this->actingAs($admin)->post('/akun', [
            'name' => 'User Lemah',
            'email' => 'lemah@verifikasi.test',
            'peran' => 'ppk',
            'password' => 'lemah123',
        ])->assertSessionHasErrors('password');
    }

    public function test_pengguna_dapat_mengubah_password_mandiri(): void
    {
        $user = $this->buatUser('ppk', true);

        $this->actingAs($user)->get('/profil/password')->assertOk();

        // Password lama salah ditolak
        $this->actingAs($user)->post('/profil/password', [
            'current_password' => 'Salah123!',
            'password' => 'PasswordBaru99!',
            'password_confirmation' => 'PasswordBaru99!',
        ])->assertSessionHasErrors('current_password');

        // Konfirmasi password tidak cocok ditolak
        $this->actingAs($user)->post('/profil/password', [
            'current_password' => 'PasswordKuat1!',
            'password' => 'PasswordBaru99!',
            'password_confirmation' => 'Berbeda99!',
        ])->assertSessionHasErrors('password');

        // Berhasil dengan password lama benar & password baru berbeda
        $this->actingAs($user)->post('/profil/password', [
            'current_password' => 'PasswordKuat1!',
            'password' => 'baru123',
            'password_confirmation' => 'baru123',
        ])->assertRedirect('/profil/password');

        $user->refresh();
        $this->assertTrue(Hash::check('baru123', $user->password));
    }

    public function test_lihat_ttd_menyertakan_header_nosniff(): void
    {
        $user = $this->buatUser('admin', true);
        $img = UploadedFile::fake()->image('ttd.png', 120, 60);

        $this->actingAs($user)->post('/profil/tanda-tangan', [
            'ttd' => $img,
        ])->assertRedirect('/profil/tanda-tangan');

        $this->actingAs($user)->get('/profil/tanda-tangan/gambar')
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff');
    }
}
