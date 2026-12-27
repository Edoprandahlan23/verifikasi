<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('penyedia', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 255);
            $table->string('npwp', 30)->nullable();
            $table->boolean('is_pkp')->default(false);
            $table->text('alamat')->nullable();
            $table->string('nama_bank', 100)->nullable();
            $table->string('nomor_rekening', 100)->nullable();
            $table->string('atas_nama_rekening', 255)->nullable();
            $table->string('kontak', 100)->nullable();
            $table->foreignId('dibuat_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::table('paket_pengadaan', function (Blueprint $table) {
            $table->foreignId('penyedia_id')->nullable()->after('jalur_pembayaran')->constrained('penyedia')->nullOnDelete();
            $table->string('jenis_kontrak', 50)->nullable()->after('jenis_pengadaan');
            $table->decimal('nilai_hps', 18, 2)->nullable()->after('jenis_kontrak');
            $table->decimal('nilai_kontrak', 18, 2)->nullable()->after('nilai_hps');
        });
    }

    public function down(): void
    {
        Schema::table('paket_pengadaan', function (Blueprint $table) {
            $table->dropConstrainedForeignId('penyedia_id');
            $table->dropColumn(['jenis_kontrak', 'nilai_hps', 'nilai_kontrak']);
        });

        Schema::dropIfExists('penyedia');
    }
};
