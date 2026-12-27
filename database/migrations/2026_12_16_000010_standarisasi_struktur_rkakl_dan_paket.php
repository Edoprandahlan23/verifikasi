<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('ro_kro', 'level')) {
            Schema::table('ro_kro', function (Blueprint $table) {
                $table->string('level', 20)->default('akun')->after('parent_id');
            });
        }

        if (Schema::hasIndex('ro_kro', 'ro_kro_kode_unique')) {
            Schema::table('ro_kro', function (Blueprint $table) {
                $table->dropUnique(['kode']);
            });
        }

        if (! Schema::hasIndex('ro_kro', 'ro_kro_parent_kode_unique')) {
            Schema::table('ro_kro', function (Blueprint $table) {
                $table->unique(['parent_id', 'kode'], 'ro_kro_parent_kode_unique');
            });
        }

        if (! Schema::hasColumn('paket_pengadaan', 'pagu_paket')) {
            Schema::table('paket_pengadaan', function (Blueprint $table) {
                $table->decimal('pagu_paket', 18, 2)->nullable()->after('ro_kro_id');
            });
        }

        // Buat index biasa terlebih dahulu agar MySQL tidak menolak drop unique yang dipakai foreign key
        if (! Schema::hasIndex('paket_pengadaan', 'paket_pengadaan_ro_kro_id_index')) {
            Schema::table('paket_pengadaan', function (Blueprint $table) {
                $table->index('ro_kro_id');
            });
        }

        if (Schema::hasIndex('paket_pengadaan', 'paket_pengadaan_ro_kro_id_unique')) {
            Schema::table('paket_pengadaan', function (Blueprint $table) {
                $table->dropUnique(['ro_kro_id']);
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasIndex('paket_pengadaan', 'paket_pengadaan_ro_kro_id_unique')) {
            Schema::table('paket_pengadaan', function (Blueprint $table) {
                $table->unique('ro_kro_id');
            });
        }

        if (Schema::hasIndex('paket_pengadaan', 'paket_pengadaan_ro_kro_id_index')) {
            Schema::table('paket_pengadaan', function (Blueprint $table) {
                $table->dropIndex(['ro_kro_id']);
            });
        }

        if (Schema::hasColumn('paket_pengadaan', 'pagu_paket')) {
            Schema::table('paket_pengadaan', function (Blueprint $table) {
                $table->dropColumn('pagu_paket');
            });
        }

        if (Schema::hasIndex('ro_kro', 'ro_kro_parent_kode_unique')) {
            Schema::table('ro_kro', function (Blueprint $table) {
                $table->dropUnique('ro_kro_parent_kode_unique');
            });
        }

        if (! Schema::hasIndex('ro_kro', 'ro_kro_kode_unique')) {
            Schema::table('ro_kro', function (Blueprint $table) {
                $table->unique('kode');
            });
        }

        if (Schema::hasColumn('ro_kro', 'level')) {
            Schema::table('ro_kro', function (Blueprint $table) {
                $table->dropColumn('level');
            });
        }
    }
};
