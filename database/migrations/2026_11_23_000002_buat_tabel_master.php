<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jenis_pertanggungjawaban', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 80)->unique();
            $table->string('nama');
            $table->unsignedInteger('urutan');
        });

        Schema::create('master_dokumen', function (Blueprint $table) {
            $table->id();
            $table->string('nama')->unique();
        });

        // Checklist hasil impor Excel: set 'ppk' dan 'ppspm'.
        // dicek_bendahara: item set PPK yang ikut diperiksa Bendahara.
        Schema::create('template_checklist', function (Blueprint $table) {
            $table->id();
            $table->foreignId('jenis_id')->constrained('jenis_pertanggungjawaban');
            $table->string('set_checklist', 10); // ppk | ppspm
            $table->unsignedInteger('urutan');
            $table->foreignId('dokumen_id')->constrained('master_dokumen');
            $table->boolean('wajib')->default(true);
            $table->boolean('dicek_bendahara')->default(true);
            $table->unique(['jenis_id', 'set_checklist', 'urutan']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('template_checklist');
        Schema::dropIfExists('master_dokumen');
        Schema::dropIfExists('jenis_pertanggungjawaban');
    }
};
