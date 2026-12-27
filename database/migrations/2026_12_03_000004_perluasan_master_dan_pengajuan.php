<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // "Hapus" jenis/dokumen yang sudah dipakai pengajuan selesai = dinonaktifkan,
        // supaya pengajuan lama tetap utuh.
        Schema::table('jenis_pertanggungjawaban', function (Blueprint $table) {
            $table->boolean('aktif')->default(true);
        });

        Schema::table('template_checklist', function (Blueprint $table) {
            $table->boolean('aktif')->default(true);
        });

        // Data tambahan untuk Lembar Verifikasi (Word/Excel)
        Schema::table('pengajuan', function (Blueprint $table) {
            $table->string('mak', 100)->nullable();        // MAK / kode akun
            $table->string('pelaksana', 255)->nullable();  // penyedia / pelaksana kegiatan
        });
    }

    public function down(): void
    {
        Schema::table('pengajuan', function (Blueprint $table) {
            $table->dropColumn(['mak', 'pelaksana']);
        });
        Schema::table('template_checklist', function (Blueprint $table) {
            $table->dropColumn('aktif');
        });
        Schema::table('jenis_pertanggungjawaban', function (Blueprint $table) {
            $table->dropColumn('aktif');
        });
    }
};
