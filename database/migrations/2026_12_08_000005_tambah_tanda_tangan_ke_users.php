<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Lokasi berkas specimen tanda tangan (relatif terhadap disk "local"), kosong bila belum diunggah.
        Schema::table('users', function (Blueprint $table) {
            $table->string('ttd_path')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('ttd_path');
        });
    }
};
