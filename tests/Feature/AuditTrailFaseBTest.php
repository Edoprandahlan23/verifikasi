<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\JenisPertanggungjawaban;
use App\Models\MasterDokumen;
use App\Models\PaketPengadaan;
use App\Models\Penyedia;
use App\Models\TemplateChecklist;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use LogicException;
use Tests\TestCase;

class AuditTrailFaseBTest extends TestCase
{
    use RefreshDatabase;

    private function buatUser(string $peran = 'admin'): User
    {
        $user = User::factory()->create([
            'password' => Hash::make('PasswordKuat1!'),
            'aktif' => true,
        ]);
        $user->peran = $peran;
        $user->save();

        return $user;
    }

    public function test_audit_logger_menyensor_kunci_sensitif_dan_bersifat_immutable(): void
    {
        $admin = $this->buatUser('admin');
        $this->actingAs($admin);

        $log = AuditLogger::catat('akun.buat', 'User', $admin->id, null, [
            'name' => 'Test',
            'password' => 'rahasia-super',
            '_token' => 'csrf-123',
        ]);

        $this->assertSame('[REDACTED]', $log->payload_sesudah['password']);
        $this->assertSame('[REDACTED]', $log->payload_sesudah['_token']);
        $this->assertSame('Test', $log->payload_sesudah['name']);

        $this->expectException(LogicException::class);
        $log->update(['aksi' => 'diubah']);
    }

    public function test_audit_log_tidak_dapat_dihapus(): void
    {
        $log = AuditLogger::catat('login.gagal', 'User', null, null, ['email' => 'x@test.id']);

        $this->expectException(LogicException::class);
        $log->delete();
    }

    public function test_login_gagal_berhasil_dan_logout_tercatat_di_audit_log(): void
    {
        $user = $this->buatUser('ppk');

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'salah',
        ]);
        $this->assertDatabaseHas('audit_logs', ['aksi' => 'login.gagal']);

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'PasswordKuat1!',
        ])->assertRedirect('/');
        $this->assertDatabaseHas('audit_logs', [
            'aksi' => 'login.berhasil',
            'user_id' => $user->id,
        ]);

        $this->post('/logout')->assertRedirect('/login');
        $this->assertDatabaseHas('audit_logs', [
            'aksi' => 'logout',
            'user_id' => $user->id,
        ]);
    }

    public function test_hanya_admin_dapat_mengakses_halaman_log_audit_dan_filter_berfungsi(): void
    {
        $ppk = $this->buatUser('ppk');
        $admin = $this->buatUser('admin');

        AuditLogger::catat('penyedia.buat', 'Penyedia', 1, null, ['nama' => 'PT Maju'], $ppk);
        AuditLogger::catat('akun.buat', 'User', 2, null, ['name' => 'Budi'], $admin);

        $this->actingAs($ppk)->get('/audit-log')->assertForbidden();

        $this->actingAs($admin)->get('/audit-log')
            ->assertOk()
            ->assertSee('penyedia.buat')
            ->assertSee('akun.buat');

        $this->actingAs($admin)->get('/audit-log?aksi=penyedia.buat')
            ->assertOk()
            ->assertSee('PT Maju')
            ->assertDontSee('Budi');
    }

    public function test_soft_deletes_aktif_pada_model_data_penting(): void
    {
        $penyedia = Penyedia::create(['nama' => 'CV Contoh']);
        $penyedia->delete();
        $this->assertSoftDeleted('penyedia', ['id' => $penyedia->id]);

        $jenis = JenisPertanggungjawaban::create(['kode' => 'LS-BRG', 'nama' => 'LS Barang', 'urutan' => 99, 'aktif' => true]);
        $dok = MasterDokumen::create(['nama' => 'Kwitansi']);
        $tpl = TemplateChecklist::create([
            'jenis_id' => $jenis->id,
            'dokumen_id' => $dok->id,
            'set_checklist' => 'ppk',
            'urutan' => 1,
            'wajib' => true,
            'aktif' => true,
        ]);

        $tpl->delete();
        $dok->delete();
        $jenis->delete();

        $this->assertSoftDeleted('template_checklist', ['id' => $tpl->id]);
        $this->assertSoftDeleted('master_dokumen', ['id' => $dok->id]);
        $this->assertSoftDeleted('jenis_pertanggungjawaban', ['id' => $jenis->id]);
        $this->assertContains('Illuminate\Database\Eloquent\SoftDeletes', class_uses_recursive(PaketPengadaan::class));
    }
}
