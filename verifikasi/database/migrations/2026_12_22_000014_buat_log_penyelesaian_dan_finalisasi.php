<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('penyelesaian_log', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pengajuan_id')->constrained('pengajuan')->cascadeOnDelete();
            $table->string('field', 40);
            $table->text('nilai_lama')->nullable();
            $table->text('nilai_baru')->nullable();
            $table->foreignId('diubah_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('diubah_pada')->useCurrent();
        });

        Schema::table('pengajuan', function (Blueprint $table) {
            $table->timestamp('penyelesaian_final_pada')->nullable();
            $table->foreignId('penyelesaian_final_oleh')->nullable()->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('pengajuan', function (Blueprint $table) {
            $table->dropConstrainedForeignId('penyelesaian_final_oleh');
            $table->dropColumn('penyelesaian_final_pada');
        });

        Schema::dropIfExists('penyelesaian_log');
    }
};
