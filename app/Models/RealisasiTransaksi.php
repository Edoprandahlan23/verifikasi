<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class RealisasiTransaksi extends Model
{
    use SoftDeletes;

    protected $table = 'realisasi_transaksi';

    protected $guarded = [];

    protected $casts = [
        'tanggal_transaksi' => 'date',
        'tanggal_bukti' => 'date',
        'nominal' => 'decimal:2',
        'pakai_hps' => 'boolean',
        'perlu_lembar_verifikasi' => 'boolean',
        'perlu_dokumen_bast' => 'boolean',
        'rincian_json' => 'array',
    ];

    public function jenis(): BelongsTo
    {
        return $this->belongsTo(JenisPertanggungjawaban::class, 'jenis_id');
    }

    public function paket(): BelongsTo
    {
        return $this->belongsTo(PaketPengadaan::class, 'paket_id');
    }

    public function penyedia(): BelongsTo
    {
        return $this->belongsTo(Penyedia::class, 'penyedia_id');
    }

    public function pengajuan(): BelongsTo
    {
        return $this->belongsTo(Pengajuan::class, 'pengajuan_id');
    }

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibuat_oleh');
    }

    /**
     * Generate Nomor Transaksi otomatis per jenis dengan metode "isi celah terkecil"
     * (mis. ada 001 dan 003 -> berikutnya 002). Hanya menghitung record aktif (belum soft-delete).
     */
    public static function nomorBerikutnya(JenisPertanggungjawaban $jenis): string
    {
        $prefix = $jenis->prefixOtomatis();
        $pola = '/^'.preg_quote($prefix, '/').'\s*-\s*(\d+)$/i';

        $nomorTerpakai = self::where('jenis_id', $jenis->id)
            ->pluck('nomor_transaksi')
            ->map(function (string $n) use ($pola) {
                if (preg_match($pola, trim($n), $m)) {
                    return (int) $m[1];
                }

                return null;
            })
            ->filter(fn ($v) => $v !== null && $v > 0)
            ->unique()
            ->sort()
            ->values()
            ->all();

        $urut = 1;
        foreach ($nomorTerpakai as $n) {
            if ($n === $urut) {
                $urut++;
            } elseif ($n > $urut) {
                break;
            }
        }

        return sprintf('%s - %03d', $prefix, $urut);
    }

    public function bolehDihapus(): bool
    {
        if (! $this->pengajuan_id || ! $this->pengajuan) {
            return true;
        }

        return $this->pengajuan->status !== 'selesai' && (int) $this->pengajuan->tahap <= 1;
    }

    public function statusLabel(): string
    {
        if (! $this->perlu_lembar_verifikasi && ! $this->pengajuan_id) {
            return 'Belum Diverifikasi';
        }
        if ($this->pengajuan) {
            return $this->pengajuan->status === 'selesai'
                ? 'Selesai'
                : ($this->pengajuan->status === 'dikembalikan' ? 'Dikembalikan' : 'Dalam Proses');
        }

        return 'Tercatat';
    }
}
