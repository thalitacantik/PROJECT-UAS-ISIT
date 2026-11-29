<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Pengguna chat: hanya ID tersamar, TANPA nomor telepon asli
        Schema::create('chat_users', function (Blueprint $table) {
            $table->string('id_hash', 64)->primary();
            $table->timestamp('consented_at')->nullable();
            $table->timestamps();
        });

        // Metadata anonim hasil analisis: TIDAK ada kolom isi pesan
        Schema::create('analysis_logs', function (Blueprint $table) {
            $table->id();
            $table->string('user_hash', 64)->nullable()->index();
            $table->string('level', 10)->index();
            $table->decimal('score', 5, 4);
            $table->json('indicators');
            $table->string('model_version', 20);
            $table->unsignedInteger('response_ms');
            $table->string('channel', 20)->default('simulator');
            $table->timestamps();
        });

        // Permintaan HAPUS: hanya waktunya
        Schema::create('deletion_logs', function (Blueprint $table) {
            $table->id();
            $table->timestamp('deleted_at');
        });

        // Ambang dan bobot yang diubah lewat dashboard
        Schema::create('settings', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->string('value');
            $table->timestamps();
        });

        Schema::create('config_changes', function (Blueprint $table) {
            $table->id();
            $table->string('user_name');
            $table->string('setting');
            $table->string('old_value');
            $table->string('new_value');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('config_changes');
        Schema::dropIfExists('settings');
        Schema::dropIfExists('deletion_logs');
        Schema::dropIfExists('analysis_logs');
        Schema::dropIfExists('chat_users');
    }
};
