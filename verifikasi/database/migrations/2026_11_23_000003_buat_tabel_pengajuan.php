<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengajuan', function (Blueprint $table) {
            $table->id();
            $table->string('nomor', 100)->unique();
            $table->foreignId('jenis_id')->constrained('jenis_pertanggungjawaban');
            $table->text('uraian');
            $table->decimal('nominal', 18, 2)->default(0);
            $table->unsignedTinyInteger('tahap')->default(1);      // 1 staf_ppk, 2 ppk, 3 bendahara, 4 ppspm
            $table->string('status', 20)->default('draft');        // draft | proses | dikembalikan | selesai
            $table->foreignId('dibuat_oleh')->constrained('users');
            $table->timestamps();
            $table->index(['tahap', 'status']);
        });

        // Satu baris per (pengajuan, item template, peran pemeriksa)
        Schema::create('pengajuan_checklist', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pengajuan_id')->constrained('pengajuan')->cascadeOnDelete();
            $table->foreignId('template_id')->constrained('template_checklist');
            $table->string('peran', 20);
            $table->string('hasil', 12)->default('belum');         // belum | ada | tidak_ada | na
            $table->string('catatan', 500)->nullable();
            $table->string('file_path')->nullable();
            $table->foreignId('diperiksa_oleh')->nullable()->constrained('users');
            $table->timestamp('diperiksa_at')->nullable();
            $table->unique(['pengajuan_id', 'template_id', 'peran']);
        });

        // Audit trail (hanya insert)
        Schema::create('riwayat_verifikasi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pengajuan_id')->constrained('pengajuan')->cascadeOnDelete();
            $table->unsignedTinyInteger('dari_tahap');
            $table->unsignedTinyInteger('ke_tahap');
            $table->string('peran', 20);
            $table->string('keputusan', 10);                       // setuju | tolak
            $table->text('alasan')->nullable();
            $table->foreignId('oleh')->constrained('users');
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('riwayat_verifikasi');
        Schema::dropIfExists('pengajuan_checklist');
        Schema::dropIfExists('pengajuan');
    }
};
