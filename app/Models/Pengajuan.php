<?php

namespace App\Models;

use App\Support\Peran;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Pengajuan extends Model
{
    protected $table = 'pengajuan';

    protected $guarded = [];

    protected $casts = [
        'nominal' => 'decimal:2',
        'tahap' => 'integer',
        'tanggal_kontrak' => 'date',
        'tanggal_bast' => 'date',
        'tanggal_spp' => 'date',
        'tanggal_spm' => 'date',
        'tanggal_sp2d' => 'date',
        'penyelesaian_diperbarui_pada' => 'datetime',
    ];

    public function jenis(): BelongsTo
    {
        return $this->belongsTo(JenisPertanggungjawaban::class, 'jenis_id');
    }

    public function paket(): BelongsTo
    {
        return $this->belongsTo(PaketPengadaan::class, 'paket_id');
    }

    /** Sudah lewat Bendahara (pembayaran dilakukan) atau selesai: dihitung sebagai realisasi */
    public function sudahDibayar(): bool
    {
        return $this->status === 'selesai' || (int) $this->tahap >= 4;
    }

    /** Teks posisi untuk modul Realisasi */
    public function posisiTeks(): string
    {
        if ($this->status === 'selesai') {
            return 'Realisasi telah selesai';
        }
        if ($this->status === 'dikembalikan') {
            return 'Dikembalikan, sedang diperbaiki oleh '.Peran::labelTahap((int) $this->tahap);
        }
        if ((int) $this->tahap === 1) {
            return 'Sedang disusun oleh Staf PPK';
        }

        return 'Transaksi sedang diproses oleh '.Peran::labelTahap((int) $this->tahap);
    }

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibuat_oleh');
    }

    public function penyelesaianOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'penyelesaian_diperbarui_oleh');
    }

    public function checklist(): HasMany
    {
        return $this->hasMany(PengajuanChecklist::class, 'pengajuan_id');
    }

    public function riwayat(): HasMany
    {
        return $this->hasMany(RiwayatVerifikasi::class, 'pengajuan_id')->orderBy('id');
    }

    public function dokumenAdministrasi(): HasMany
    {
        return $this->hasMany(DokumenAdministrasi::class, 'pengajuan_id');
    }

    public function dokumenAdministrasiTerakhir(): HasOne
    {
        return $this->hasOne(DokumenAdministrasi::class, 'pengajuan_id')->latestOfMany();
    }

    public function realisasiTransaksi(): HasMany
    {
        return $this->hasMany(RealisasiTransaksi::class, 'pengajuan_id');
    }

    /** Apakah sekarang giliran user ini memeriksa pengajuan */
    public function giliran(User $user): bool
    {
        return $this->status !== 'selesai'
            && Peran::tahapDari($user->peran) === (int) $this->tahap;
    }
}
