<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ro_kro', function (Blueprint $table) {
            $table->string('level', 20)->default('akun')->after('parent_id');
            $table->dropUnique(['kode']);
            $table->unique(['parent_id', 'kode'], 'ro_kro_parent_kode_unique');
        });

        Schema::table('paket_pengadaan', function (Blueprint $table) {
            $table->decimal('pagu_paket', 18, 2)->nullable()->after('ro_kro_id');
            $table->dropUnique(['ro_kro_id']);
            $table->index('ro_kro_id');
        });
    }

    public function down(): void
    {
        Schema::table('paket_pengadaan', function (Blueprint $table) {
            $table->dropIndex(['ro_kro_id']);
            $table->unique('ro_kro_id');
            $table->dropColumn('pagu_paket');
        });

        Schema::table('ro_kro', function (Blueprint $table) {
            $table->dropUnique('ro_kro_parent_kode_unique');
            $table->unique('kode');
            $table->dropColumn('level');
        });
    }
};
