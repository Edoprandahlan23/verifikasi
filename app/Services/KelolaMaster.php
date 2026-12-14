<?php

namespace App\Services;

use App\Models\JenisPertanggungjawaban;
use App\Models\MasterDokumen;
use App\Models\Pengajuan;
use App\Models\PengajuanChecklist;
use App\Models\TemplateChecklist;
use App\Support\Peran;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Tambah / hapus jenis pertanggungjawaban dan dokumen pada daftar checklist-nya.
 *
 * Aturan "hapus":
 *  - Pengajuan yang BELUM selesai ikut diperbarui (dokumen yang dihapus dilepas dari pengajuan itu).
 *  - Bila masih dipakai pengajuan yang SUDAH selesai, data tidak dihapus melainkan
 *    dinonaktifkan (aktif = false) agar arsip pengajuan lama tetap utuh.
 */
class KelolaMaster
{
    // ---------------------------------------------------------------- Jenis

    public function tambahJenis(string $nama): JenisPertanggungjawaban
    {
        $nama = $this->rapikan($nama);

        if ($nama === '') {
            throw new DomainException('Nama jenis wajib diisi.');
        }
        if (mb_strlen($nama) > 150) {
            throw new DomainException('Nama jenis maksimal 150 karakter.');
        }

        $sudahAda = JenisPertanggungjawaban::where('aktif', true)
            ->whereRaw('LOWER(nama) = ?', [mb_strtolower($nama)])
            ->exists();
        if ($sudahAda) {
            throw new DomainException("Jenis \"{$nama}\" sudah ada.");
        }

        return JenisPertanggungjawaban::create([
            'kode' => $this->kodeUnik($nama),
            'nama' => $nama,
            'urutan' => ((int) JenisPertanggungjawaban::max('urutan')) + 1,
            'aktif' => true,
        ]);
    }

    /** @return string pesan hasil untuk ditampilkan */
    public function hapusJenis(JenisPertanggungjawaban $jenis): string
    {
        $dipakai = Pengajuan::where('jenis_id', $jenis->id)->count();

        if ($dipakai > 0) {
            $jenis->update(['aktif' => false]);

            return "Jenis \"{$jenis->nama}\" sudah dipakai {$dipakai} pengajuan, jadi disembunyikan "
                .'(tidak muncul lagi untuk pengajuan baru). Pengajuan lama tetap utuh.';
        }

        DB::transaction(function () use ($jenis) {
            TemplateChecklist::where('jenis_id', $jenis->id)->delete();
            $jenis->delete();
        });

        return "Jenis \"{$jenis->nama}\" dihapus.";
    }

    // ------------------------------------------------------------- Dokumen

    public function tambahDokumen(JenisPertanggungjawaban $jenis, string $set, string $nama, bool $wajib = true): TemplateChecklist
    {
        if (! array_key_exists($set, Peran::PASANGAN)) {
            throw new DomainException('Lembar tidak dikenal.');
        }

        $nama = $this->rapikan($nama);
        if ($nama === '') {
            throw new DomainException('Nama dokumen wajib diisi.');
        }
        if (mb_strlen($nama) > 255) {
            throw new DomainException('Nama dokumen maksimal 255 karakter.');
        }

        return DB::transaction(function () use ($jenis, $set, $nama, $wajib) {
            $dokumen = MasterDokumen::whereRaw('LOWER(nama) = ?', [mb_strtolower($nama)])->first()
                ?? MasterDokumen::create(['nama' => $nama]);

            $lama = TemplateChecklist::where('jenis_id', $jenis->id)
                ->where('set_checklist', $set)
                ->where('dokumen_id', $dokumen->id)
                ->first();

            if ($lama && $lama->aktif) {
                throw new DomainException("Dokumen \"{$dokumen->nama}\" sudah ada di ".Peran::LABEL_SET[$set].'.');
            }

            $urutan = ((int) TemplateChecklist::where('jenis_id', $jenis->id)
                ->where('set_checklist', $set)
                ->max('urutan')) + 1;

            if ($lama) {
                // pernah dihapus (nonaktif): aktifkan lagi di urutan paling bawah
                $lama->update(['aktif' => true, 'urutan' => $urutan, 'wajib' => $wajib]);
                $template = $lama;
            } else {
                $template = TemplateChecklist::create([
                    'jenis_id' => $jenis->id,
                    'set_checklist' => $set,
                    'urutan' => $urutan,
                    'dokumen_id' => $dokumen->id,
                    'wajib' => $wajib,
                    'dicek_bendahara' => true,
                    'aktif' => true,
                ]);
            }

            $this->sebarKePengajuanBerjalan($template);

            return $template;
        });
    }

    /** @return string pesan hasil untuk ditampilkan */
    public function hapusDokumen(TemplateChecklist $template): string
    {
        $nama = $template->dokumen->nama ?? 'Dokumen';

        return DB::transaction(function () use ($template, $nama) {
            // 1) lepas dari pengajuan yang belum selesai
            $belumSelesai = Pengajuan::where('jenis_id', $template->jenis_id)
                ->where('status', '!=', 'selesai')
                ->pluck('id');

            if ($belumSelesai->isNotEmpty()) {
                PengajuanChecklist::where('template_id', $template->id)
                    ->whereIn('pengajuan_id', $belumSelesai)
                    ->delete();
            }

            // 2) masih tercatat di pengajuan selesai? -> nonaktifkan saja
            if (PengajuanChecklist::where('template_id', $template->id)->exists()) {
                $template->update(['aktif' => false]);

                return "Dokumen \"{$nama}\" dihapus dari daftar. Pengajuan yang sudah selesai tetap menyimpannya sebagai arsip.";
            }

            $template->delete();

            return "Dokumen \"{$nama}\" dihapus dari daftar.";
        });
    }

    // ------------------------------------------------------------- Pembantu

    /** Dokumen baru ikut muncul di pengajuan yang belum selesai */
    private function sebarKePengajuanBerjalan(TemplateChecklist $template): void
    {
        $ids = Pengajuan::where('jenis_id', $template->jenis_id)
            ->where('status', '!=', 'selesai')
            ->pluck('id');

        $rows = [];
        foreach ($ids as $pid) {
            foreach (Peran::PASANGAN[$template->set_checklist] as $peran) {
                $rows[] = [
                    'pengajuan_id' => $pid,
                    'template_id' => $template->id,
                    'peran' => $peran,
                    'hasil' => 'belum',
                ];
            }
        }

        foreach (array_chunk($rows, 200) as $chunk) {
            DB::table('pengajuan_checklist')->insertOrIgnore($chunk);
        }
    }

    private function rapikan(string $teks): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', $teks));
    }

    private function kodeUnik(string $nama): string
    {
        $dasar = Str::slug($nama);
        $dasar = $dasar !== '' ? Str::limit($dasar, 70, '') : 'jenis';

        $kode = $dasar;
        $i = 2;
        while (JenisPertanggungjawaban::where('kode', $kode)->exists()) {
            $kode = $dasar.'-'.$i++;
        }

        return $kode;
    }
}
