<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Struktur anggaran (RO/KRO) milik Manajemen RKAKL
        Schema::create('ro_kro', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 60)->unique();
            $table->string('nama', 255);
            $table->decimal('pagu', 18, 2)->default(0);                 // nominal terbaru
            $table->string('status', 20)->default('aktif');             // aktif | void_diajukan | void
            $table->string('alasan_void', 500)->nullable();
            $table->foreignId('void_diajukan_oleh')->nullable()->constrained('users');
            $table->string('alasan_tolak_void', 500)->nullable();       // alasan PPK menolak void
            $table->foreignId('void_divalidasi_oleh')->nullable()->constrained('users');
            $table->timestamp('void_divalidasi_at')->nullable();
            $table->foreignId('dibuat_oleh')->constrained('users');
            $table->timestamps();
        });

        // Riwayat revisi anggaran ("Revisi ke-3", tanggal pengesahan)
        Schema::create('revisi_anggaran', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('nomor_revisi')->unique();
            $table->date('tanggal_pengesahan');
            $table->string('catatan', 500)->nullable();
            $table->foreignId('dibuat_oleh')->constrained('users');
            $table->timestamps();
        });

        Schema::create('revisi_anggaran_item', function (Blueprint $table) {
            $table->id();
            $table->foreignId('revisi_id')->constrained('revisi_anggaran')->cascadeOnDelete();
            $table->foreignId('ro_kro_id')->constrained('ro_kro');
            $table->decimal('nominal_sebelum', 18, 2);
            $table->decimal('nominal_sesudah', 18, 2);
            $table->unique(['revisi_id', 'ro_kro_id']);
        });

        // Paket pengadaan (RUP SPSE) yang dikaitkan dengan satu RO/KRO
        Schema::create('paket_pengadaan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ro_kro_id')->unique()->constrained('ro_kro');
            $table->string('kode_rup', 50);
            $table->string('nama', 255);
            $table->string('metode_pemilihan', 100);
            $table->string('jenis_pengadaan', 100);
            $table->string('waktu_pelaksanaan', 100);
            $table->foreignId('dibuat_oleh')->constrained('users');
            $table->timestamps();
        });

        // Pengajuan (= realisasi) berasal dari satu paket
        Schema::table('pengajuan', function (Blueprint $table) {
            $table->foreignId('paket_id')->nullable()->constrained('paket_pengadaan');
        });
    }

    public function down(): void
    {
        Schema::table('pengajuan', function (Blueprint $table) {
            $table->dropConstrainedForeignId('paket_id');
        });
        Schema::dropIfExists('paket_pengadaan');
        Schema::dropIfExists('revisi_anggaran_item');
        Schema::dropIfExists('revisi_anggaran');
        Schema::dropIfExists('ro_kro');
    }
};
