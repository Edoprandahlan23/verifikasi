<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('peran', 30)->nullable();
            $table->string('aksi', 100)->index();
            $table->string('entitas', 100)->nullable()->index();
            $table->unsignedBigInteger('entitas_id')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 500)->nullable();
            $table->json('payload_sebelum')->nullable();
            $table->json('payload_sesudah')->nullable();
            $table->timestamp('created_at')->useCurrent()->index();

            $table->index(['entitas', 'entitas_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
    }
};
