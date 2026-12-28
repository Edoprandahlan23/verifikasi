<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('revisi_anggaran_item', function (Blueprint $table) {
            if (! Schema::hasColumn('revisi_anggaran_item', 'ro_kro_detil_id')) {
                $table->foreignId('ro_kro_detil_id')->nullable()->after('ro_kro_id')->constrained('ro_kro_detil')->nullOnDelete();
            }
            if (! Schema::hasColumn('revisi_anggaran_item', 'jenis_perubahan')) {
                $table->string('jenis_perubahan', 20)->default('ubah')->after('ro_kro_detil_id');
            }
            if (! Schema::hasColumn('revisi_anggaran_item', 'blokir_sebelum')) {
                $table->decimal('blokir_sebelum', 18, 2)->default(0)->after('nominal_sebelum');
            }
            if (! Schema::hasColumn('revisi_anggaran_item', 'blokir_sesudah')) {
                $table->decimal('blokir_sesudah', 18, 2)->default(0)->after('nominal_sesudah');
            }
        });

        Schema::table('ro_kro', function (Blueprint $table) {
            if (! Schema::hasColumn('ro_kro', 'void_revisi_id')) {
                $table->foreignId('void_revisi_id')->nullable()->after('void_diajukan_oleh')->constrained('revisi_anggaran')->nullOnDelete();
            }
            if (! Schema::hasColumn('ro_kro', 'void_nominal')) {
                $table->decimal('void_nominal', 18, 2)->nullable()->after('void_revisi_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('ro_kro', function (Blueprint $table) {
            if (Schema::hasColumn('ro_kro', 'void_revisi_id')) {
                $table->dropConstrainedForeignId('void_revisi_id');
            }
            if (Schema::hasColumn('ro_kro', 'void_nominal')) {
                $table->dropColumn('void_nominal');
            }
        });

        Schema::table('revisi_anggaran_item', function (Blueprint $table) {
            if (Schema::hasColumn('revisi_anggaran_item', 'ro_kro_detil_id')) {
                $table->dropConstrainedForeignId('ro_kro_detil_id');
            }
            foreach (['blokir_sesudah', 'blokir_sebelum', 'jenis_perubahan'] as $col) {
                if (Schema::hasColumn('revisi_anggaran_item', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
