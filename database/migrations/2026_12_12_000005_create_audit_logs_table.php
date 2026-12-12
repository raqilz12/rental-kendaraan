<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Audit log: jejak siapa mengubah apa dan kapan untuk modul
        // operasional. Baris hanya ditambah (append-only), tidak pernah
        // diubah, jadi cukup created_at tanpa updated_at.
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            // Snapshot nama dan role saat kejadian, agar jejak tetap
            // terbaca walau akun pengguna kelak diganti nama/dihapus.
            $table->string('nama_pengguna')->nullable();
            $table->string('role_pengguna')->nullable();
            $table->string('aksi')->index();
            $table->string('modul')->index();
            $table->string('model_type')->nullable();
            $table->unsignedBigInteger('model_id')->nullable();
            $table->string('deskripsi');
            $table->json('data_lama')->nullable();
            $table->json('data_baru')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['modul', 'created_at']);
            $table->index(['user_id', 'created_at']);
            $table->index(['model_type', 'model_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
    }
};
