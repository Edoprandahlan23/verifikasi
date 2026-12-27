<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ro_kro', function (Blueprint $table) {
            $table->string('sumber_dana', 10)->nullable()->after('pagu');
        });

        Schema::create('ro_kro_detil', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ro_kro_id')->constrained('ro_kro')->cascadeOnDelete();
            $table->unsignedInteger('urutan')->default(0);
            $table->string('tipe', 20)->default('item'); // grup | subgrup | item
            $table->string('uraian', 500);
            $table->decimal('volume', 12, 2)->nullable();
            $table->string('satuan', 40)->nullable();
            $table->decimal('harga_satuan', 18, 2)->nullable();
            $table->decimal('jumlah', 18, 2)->default(0);
            $table->string('keterangan', 100)->nullable(); // SBM, dll.
            $table->timestamps();

            $table->index(['ro_kro_id', 'urutan']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ro_kro_detil');

        Schema::table('ro_kro', function (Blueprint $table) {
            $table->dropColumn('sumber_dana');
        });
    }
};
