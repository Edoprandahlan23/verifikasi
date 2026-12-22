<?php

namespace App\Services;

use App\Models\JenisPertanggungjawaban;
use App\Models\PaketPengadaan;
use App\Models\Pengajuan;
use App\Models\PengajuanChecklist;
use App\Models\RiwayatVerifikasi;
use App\Models\TemplateChecklist;
use App\Models\User;
use App\Support\Peran;
use DomainException;
use Illuminate\Support\Facades\DB;

/**
 * Mesin alur: Staf PPK -> PPK -> Bendahara -> PPSPM -> Selesai.
 * Setuju = maju satu tahap. Kembalikan = mundur satu tahap (alasan wajib).
 */
class AlurPengajuan
{
    /** Buat pengajuan baru (tahap 1, draft) beserta baris checklist tiap peran */
    public function buat(
        User $user,
        int $jenisId,
        string $nomor,
        string $uraian,
        float $nominal,
        ?string $mak = null,
        ?string $pelaksana = null,
        ?int $paketId = null,
    ): Pengajuan {
        if ($user->peran !== 'staf_ppk') {
            throw new DomainException('Hanya Staf PPK yang dapat membuat pengajuan.');
        }

        return DB::transaction(function () use ($user, $jenisId, $nomor, $uraian, $nominal, $mak, $pelaksana, $paketId) {
            // Realisasi harus berasal dari paket pengadaan yang RO/KRO-nya masih aktif
            $paket = null;
            if ($paketId !== null) {
                $paket = PaketPengadaan::with('roKro')->lockForUpdate()->find($paketId);
                if (! $paket) {
                    throw new DomainException('Paket pengadaan tidak ditemukan.');
                }
                if (! $paket->roKro->aktif()) {
                    throw new DomainException('RO/KRO paket ini berstatus "'.$paket->roKro->statusLabel().'". Realisasi baru tidak dapat dicatat.');
                }

                $terpakai = (float) $paket->pengajuan()->sum('nominal');
                $batasKontrak = $paket->nilai_kontrak !== null && (float) $paket->nilai_kontrak > 0
                    ? min($paket->totalPagu(), (float) $paket->nilai_kontrak)
                    : $paket->totalPagu();
                $labelBatas = $paket->nilai_kontrak !== null && (float) $paket->nilai_kontrak > 0
                    ? 'Nilai Kontrak'
                    : 'Pagu Paket';
                $sisa = $batasKontrak - $terpakai;
                if ($nominal > $sisa + 0.005) {
                    throw new DomainException(
                        'Nominal melebihi sisa '.$labelBatas.'. '.$labelBatas.' Rp '.number_format($batasKontrak, 0, ',', '.')
                        .', sudah terealisasi Rp '.number_format($terpakai, 0, ',', '.')
                        .', sisa Rp '.number_format(max(0, $sisa), 0, ',', '.').'.'
                    );
                }

                if ($mak === null || trim($mak) === '') {
                    $mak = $paket->roKro->teksMak();
                }
            }

            $jenis = JenisPertanggungjawaban::where('aktif', true)->find($jenisId);
            if (! $jenis) {
                throw new DomainException('Jenis pertanggungjawaban tidak tersedia.');
            }

            $templates = TemplateChecklist::where('jenis_id', $jenisId)
                ->where('aktif', true)
                ->orderBy('urutan')
                ->get();

            if ($templates->isEmpty()) {
                throw new DomainException(
                    'Jenis "'.$jenis->nama.'" belum memiliki daftar dokumen. '
                    .'Tambahkan dulu lewat menu Kelola Jenis & Dokumen.'
                );
            }

            $p = Pengajuan::create([
                'nomor' => $nomor,
                'jenis_id' => $jenisId,
                'uraian' => $uraian,
                'nominal' => $nominal,
                'mak' => $mak !== null && trim($mak) !== '' ? trim($mak) : null,
                'pelaksana' => $pelaksana !== null && trim($pelaksana) !== '' ? trim($pelaksana) : null,
                'paket_id' => $paket?->id,
                'tahap' => 1,
                'status' => 'draft',
                'dibuat_oleh' => $user->id,
            ]);

            // Tiap dokumen punya dua baris: pengunggah bukti + penyetuju (centang/silang)
            $rows = [];
            foreach ($templates as $t) {
                foreach (Peran::PASANGAN[$t->set_checklist] ?? [] as $peran) {
                    $rows[] = $this->baris($p->id, $t->id, $peran);
                }
            }

            foreach (array_chunk($rows, 100) as $chunk) {
                PengajuanChecklist::insert($chunk);
            }

            return $p;
        });
    }

    /** Proses keputusan: 'setuju' atau 'tolak' */
    public function proses(User $user, int $pengajuanId, string $keputusan, ?string $alasan = null): Pengajuan
    {
        return DB::transaction(function () use ($user, $pengajuanId, $keputusan, $alasan) {
            $p = Pengajuan::lockForUpdate()->findOrFail($pengajuanId);

            if ($p->status === 'selesai') {
                throw new DomainException('Pengajuan ini sudah selesai.');
            }
            if (! $p->giliran($user)) {
                throw new DomainException('Bukan giliran Anda untuk memproses pengajuan ini.');
            }

            $dari = (int) $p->tahap;

            if ($keputusan === 'setuju') {
                $this->pastikanChecklistLengkap($p, $user->peran);

                $selesai = $dari >= Peran::TAHAP_AKHIR;
                $ke = $dari + 1;                       // 5 = selesai (hanya untuk riwayat)
                $tahapBaru = $selesai ? Peran::TAHAP_AKHIR : $ke;
                $status = $selesai ? 'selesai' : 'proses';
                $alasan = $alasan !== null && trim($alasan) !== '' ? trim($alasan) : null;
            } elseif ($keputusan === 'tolak') {
                if ($dari <= 1) {
                    throw new DomainException('Staf PPK tidak dapat mengembalikan pengajuan.');
                }
                $alasan = trim((string) $alasan);
                if ($alasan === '') {
                    throw new DomainException('Alasan pengembalian wajib diisi.');
                }

                $ke = $dari - 1;
                $tahapBaru = $ke;
                $status = 'dikembalikan';
            } else {
                throw new DomainException('Keputusan tidak dikenal.');
            }

            $p->update(['tahap' => $tahapBaru, 'status' => $status]);

            RiwayatVerifikasi::create([
                'pengajuan_id' => $p->id,
                'dari_tahap' => $dari,
                'ke_tahap' => $ke,
                'peran' => $user->peran,
                'keputusan' => $keputusan,
                'alasan' => $alasan,
                'oleh' => $user->id,
                'created_at' => now(),
            ]);

            return $p->fresh();
        });
    }

    /** Setuju diblokir bila dokumen wajib masih "belum" atau "tidak ada / silang" */
    private function pastikanChecklistLengkap(Pengajuan $p, string $peran): void
    {
        $bermasalah = PengajuanChecklist::where('pengajuan_id', $p->id)
            ->where('peran', $peran)
            ->whereIn('hasil', ['belum', 'tidak_ada'])
            ->whereHas('template', fn ($q) => $q->where('wajib', true))
            ->count();

        if ($bermasalah === 0) {
            return;
        }

        if (Peran::penyetuju($peran)) {
            throw new DomainException(
                "Masih ada {$bermasalah} dokumen yang belum Anda centang atau masih bertanda silang. "
                .'Centang (diterima) semua dokumen, atau pilih Kembalikan bila ada yang ditolak.'
            );
        }

        throw new DomainException(
            "Masih ada {$bermasalah} dokumen wajib yang belum diperiksa atau berstatus Tidak ada. "
            .'Isi hasilnya, unggah buktinya, lalu simpan checklist.'
        );
    }

    private function baris(int $pengajuanId, int $templateId, string $peran): array
    {
        return [
            'pengajuan_id' => $pengajuanId,
            'template_id' => $templateId,
            'peran' => $peran,
            'hasil' => 'belum',
        ];
    }
}
