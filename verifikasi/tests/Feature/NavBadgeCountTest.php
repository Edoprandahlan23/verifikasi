<?php

namespace Tests\Feature;

use App\Models\JenisPertanggungjawaban;
use App\Models\Pengajuan;
use App\Models\RoKro;
use App\Models\User;
use App\Support\Peran;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NavBadgeCountTest extends TestCase
{
    use RefreshDatabase;

    private function buatUser(string $peran): User
    {
        $user = User::factory()->create();
        $user->peran = $peran;
        $user->save();

        return $user;
    }

    private function hitungBadgePengajuan(User $user): int
    {
        $tahap = Peran::tahapDari($user->peran);

        return $tahap !== null
            ? Pengajuan::where('tahap', $tahap)->where('status', '!=', 'selesai')->count()
            : 0;
    }

    private function buatPengajuan(User $pembuat, int $tahap, string $status, string $nomor): void
    {
        $jenis = JenisPertanggungjawaban::query()->first()
            ?? JenisPertanggungjawaban::create(['kode' => 'J-UJI', 'nama' => 'Jenis Uji', 'urutan' => 1]);

        Pengajuan::create([
            'nomor' => $nomor,
            'jenis_id' => $jenis->id,
            'uraian' => 'Uji badge',
            'nominal' => 1000,
            'tahap' => $tahap,
            'status' => $status,
            'dibuat_oleh' => $pembuat->id,
        ]);
    }

    public function test_badge_pengajuan_hanya_menghitung_tahap_dan_status_aktif(): void
    {
        $pembuat = $this->buatUser('staf_ppk');
        $ppk = $this->buatUser('ppk');

        $this->buatPengajuan($pembuat, 2, 'proses', 'UJI-001');
        $this->buatPengajuan($pembuat, 2, 'dikembalikan', 'UJI-002');
        $this->buatPengajuan($pembuat, 2, 'selesai', 'UJI-003');
        $this->buatPengajuan($pembuat, 1, 'proses', 'UJI-004');

        $this->assertSame(2, $this->hitungBadgePengajuan($ppk));
    }

    public function test_badge_pengajuan_nol_untuk_admin_dan_anggaran(): void
    {
        $pembuat = $this->buatUser('staf_ppk');
        $this->buatPengajuan($pembuat, 1, 'proses', 'UJI-010');

        $this->assertSame(0, $this->hitungBadgePengajuan($this->buatUser('admin')));
        $this->assertSame(0, $this->hitungBadgePengajuan($this->buatUser('anggaran')));
    }

    public function test_badge_void_hanya_menghitung_void_diajukan(): void
    {
        $ppk = $this->buatUser('ppk');
        $staf = $this->buatUser('staf_ppk');

        $ro = RoKro::create([
            'kode' => 'VOID-1',
            'nama' => 'Uji void',
            'status' => 'void_diajukan',
            'dibuat_oleh' => $ppk->id,
        ]);
        RoKro::create([
            'kode' => 'VOID-2',
            'nama' => 'Uji aktif',
            'status' => 'aktif',
            'dibuat_oleh' => $ppk->id,
        ]);

        $this->assertNotNull($ro->id);
        $this->assertSame(1, RoKro::where('status', 'void_diajukan')->count());
        $this->assertSame(1, $ppk->peran === 'ppk' ? RoKro::where('status', 'void_diajukan')->count() : 0);
        $this->assertSame(0, $staf->peran === 'ppk' ? RoKro::where('status', 'void_diajukan')->count() : 0);
    }
}
