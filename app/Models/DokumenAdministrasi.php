<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DokumenAdministrasi extends Model
{
    protected $table = 'dokumen_administrasi';

    protected $guarded = [];

    protected $casts = [
        'tanggal' => 'date',
    ];

    public const JENIS = [
        'BAHP' => 'Berita Acara Hasil Pekerjaan',
        'BAST' => 'Berita Acara Serah Terima',
        'BAP' => 'Berita Acara Pembayaran / Kuitansi',
    ];

    public const STATUS_TTE = [
        'belum_tte' => 'Belum TTE (QR Verifikasi Internal)',
        'siap_tte' => 'Siap TTE BSrE',
        'tertandatangani_bsre' => 'Tertandatangani Elektronik (BSrE)',
    ];

    public function pengajuan(): BelongsTo
    {
        return $this->belongsTo(Pengajuan::class, 'pengajuan_id');
    }

    public function pencetak(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dicetak_oleh');
    }

    public function labelJenis(): string
    {
        return self::JENIS[$this->jenis_dokumen] ?? $this->jenis_dokumen;
    }

    public function labelStatusTte(): string
    {
        return self::STATUS_TTE[$this->status_tte ?? 'belum_tte'] ?? ($this->status_tte ?? 'belum_tte');
    }
}
