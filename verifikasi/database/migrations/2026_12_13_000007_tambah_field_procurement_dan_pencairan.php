<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('paket_pengadaan', function (Blueprint $table) {
            $table->string('jalur_pembayaran', 10)->default('LS')->after('waktu_pelaksanaan');
            $table->string('nama_penyedia', 255)->nullable()->after('jalur_pembayaran');
            $table->string('nomor_kontrak', 100)->nullable()->after('nama_penyedia');
            $table->date('tanggal_kontrak')->nullable()->after('nomor_kontrak');
            $table->string('nomor_bast', 100)->nullable()->after('tanggal_kontrak');
            $table->date('tanggal_bast')->nullable()->after('nomor_bast');
            $table->string('nomor_spp', 100)->nullable()->after('tanggal_bast');
            $table->date('tanggal_spp')->nullable()->after('nomor_spp');
            $table->string('nomor_spm', 100)->nullable()->after('tanggal_spp');
            $table->date('tanggal_spm')->nullable()->after('nomor_spm');
            $table->string('nomor_sp2d', 100)->nullable()->after('tanggal_spm');
            $table->date('tanggal_sp2d')->nullable()->after('nomor_sp2d');
        });
    }

    public function down(): void
    {
        Schema::table('paket_pengadaan', function (Blueprint $table) {
            $table->dropColumn([
                'jalur_pembayaran',
                'nama_penyedia',
                'nomor_kontrak',
                'tanggal_kontrak',
                'nomor_bast',
                'tanggal_bast',
                'nomor_spp',
                'tanggal_spp',
                'nomor_spm',
                'tanggal_spm',
                'nomor_sp2d',
                'tanggal_sp2d',
            ]);
        });
    }
};
