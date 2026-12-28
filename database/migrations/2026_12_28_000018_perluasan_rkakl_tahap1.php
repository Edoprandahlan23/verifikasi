<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ro_kro', function (Blueprint $table) {
            if (! Schema::hasColumn('ro_kro', 'tahun_anggaran')) {
                $table->unsignedSmallInteger('tahun_anggaran')->nullable()->after('nama');
            }
            if (! Schema::hasColumn('ro_kro', 'ppk_id')) {
                $table->foreignId('ppk_id')->nullable()->after('dibuat_oleh')->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('ro_kro', 'pagu_target')) {
                $table->decimal('pagu_target', 18, 2)->nullable()->after('pagu');
            }
            if (! Schema::hasColumn('ro_kro', 'pagu_blokir')) {
                $table->decimal('pagu_blokir', 18, 2)->default(0)->after('pagu_target');
            }
        });

        Schema::table('ro_kro_detil', function (Blueprint $table) {
            if (! Schema::hasColumn('ro_kro_detil', 'pagu_blokir')) {
                $table->decimal('pagu_blokir', 18, 2)->default(0)->after('jumlah');
            }
        });
    }

    public function down(): void
    {
        Schema::table('ro_kro_detil', function (Blueprint $table) {
            if (Schema::hasColumn('ro_kro_detil', 'pagu_blokir')) {
                $table->dropColumn('pagu_blokir');
            }
        });

        Schema::table('ro_kro', function (Blueprint $table) {
            if (Schema::hasColumn('ro_kro', 'ppk_id')) {
                $table->dropConstrainedForeignId('ppk_id');
            }
            foreach (['pagu_blokir', 'pagu_target', 'tahun_anggaran'] as $col) {
                if (Schema::hasColumn('ro_kro', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
