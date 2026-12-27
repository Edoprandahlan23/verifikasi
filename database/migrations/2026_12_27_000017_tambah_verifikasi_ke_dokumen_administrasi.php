<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('dokumen_administrasi', function (Blueprint $table) {
            $table->string('kode_verifikasi', 64)->nullable()->unique()->after('dicetak_oleh');
            $table->string('hash_sha256', 64)->nullable()->index()->after('kode_verifikasi');
            $table->string('status_tte', 30)->default('belum_tte')->after('hash_sha256');
        });
    }

    public function down(): void
    {
        Schema::table('dokumen_administrasi', function (Blueprint $table) {
            $table->dropColumn(['kode_verifikasi', 'hash_sha256', 'status_tte']);
        });
    }
};
