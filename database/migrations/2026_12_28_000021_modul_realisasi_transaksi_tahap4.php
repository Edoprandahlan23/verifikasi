<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('jenis_pertanggungjawaban', function (Blueprint $table) {
            if (! Schema::hasColumn('jenis_pertanggungjawaban', 'prefix_kode')) {
                $table->string('prefix_kode', 20)->nullable()->after('kode');
            }
            if (! Schema::hasColumn('jenis_pertanggungjawaban', 'aturan_filter_paket')) {
                $table->string('aturan_filter_paket', 30)->default('semua')->after('prefix_kode');
            }
        });

        if (! Schema::hasTable('realisasi_transaksi')) {
            Schema::create('realisasi_transaksi', function (Blueprint $table) {
                $table->id();
                $table->string('nomor_transaksi', 60);
                $table->date('tanggal_transaksi');
                $table->foreignId('jenis_id')->constrained('jenis_pertanggungjawaban');
                $table->foreignId('paket_id')->constrained('paket_pengadaan');
                $table->foreignId('penyedia_id')->nullable()->constrained('penyedia')->nullOnDelete();
                $table->string('nama_transaksi', 255);
                $table->text('uraian')->nullable();
                $table->decimal('nominal', 18, 2)->default(0);
                $table->string('nomor_bukti', 120)->nullable();
                $table->date('tanggal_bukti')->nullable();
                $table->boolean('pakai_hps')->default(false);
                $table->string('mode_ppn', 20)->default('include'); // none | tambah_11 | include
                $table->json('rincian_json')->nullable();
                $table->boolean('perlu_lembar_verifikasi')->default(true);
                $table->boolean('perlu_dokumen_bast')->default(false);
                $table->foreignId('pengajuan_id')->nullable()->constrained('pengajuan')->nullOnDelete();
                $table->foreignId('dibuat_oleh')->constrained('users');
                $table->timestamps();
                $table->softDeletes();

                $table->index(['jenis_id', 'nomor_transaksi']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('realisasi_transaksi');

        Schema::table('jenis_pertanggungjawaban', function (Blueprint $table) {
            foreach (['aturan_filter_paket', 'prefix_kode'] as $col) {
                if (Schema::hasColumn('jenis_pertanggungjawaban', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
