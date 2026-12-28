<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('paket_pengadaan', function (Blueprint $table) {
            if (! Schema::hasColumn('paket_pengadaan', 'dikecualikan')) {
                $table->boolean('dikecualikan')->default(false)->after('jenis_pengadaan');
            }
            if (! Schema::hasColumn('paket_pengadaan', 'bulan_mulai')) {
                $table->string('bulan_mulai', 20)->nullable()->after('waktu_pelaksanaan');
            }
            if (! Schema::hasColumn('paket_pengadaan', 'bulan_selesai')) {
                $table->string('bulan_selesai', 20)->nullable()->after('bulan_mulai');
            }
        });

        if (! Schema::hasTable('paket_ro_kro_detil')) {
            Schema::create('paket_ro_kro_detil', function (Blueprint $table) {
                $table->id();
                $table->foreignId('paket_id')->constrained('paket_pengadaan')->cascadeOnDelete();
                $table->foreignId('ro_kro_detil_id')->constrained('ro_kro_detil')->cascadeOnDelete();
                $table->decimal('pagu_alokasi', 18, 2)->default(0);
                $table->timestamps();

                $table->unique(['paket_id', 'ro_kro_detil_id'], 'paket_detil_unique');
            });
        }

        if (! Schema::hasTable('paket_pengadaan_logs')) {
            Schema::create('paket_pengadaan_logs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('paket_id')->constrained('paket_pengadaan')->cascadeOnDelete();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('aksi', 40);
                $table->string('ringkasan', 500);
                $table->json('payload_sebelum')->nullable();
                $table->json('payload_sesudah')->nullable();
                $table->timestamp('created_at')->useCurrent();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('paket_pengadaan_logs');
        Schema::dropIfExists('paket_ro_kro_detil');

        Schema::table('paket_pengadaan', function (Blueprint $table) {
            foreach (['bulan_selesai', 'bulan_mulai', 'dikecualikan'] as $col) {
                if (Schema::hasColumn('paket_pengadaan', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
