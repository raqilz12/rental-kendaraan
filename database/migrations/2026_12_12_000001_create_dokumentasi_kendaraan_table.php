<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dokumentasi_kendaraan', function (Blueprint $table) {
            $table->id();

            $table->foreignId('penyewaan_id')
                ->constrained('penyewaan')
                ->restrictOnDelete();

            $table->foreignId('kendaraan_id')
                ->constrained('kendaraan')
                ->restrictOnDelete();

            $table->foreignId('petugas_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->enum('jenis', ['sebelum', 'sesudah']);

            $table->string('foto_depan')->nullable();
            $table->string('foto_belakang')->nullable();
            $table->string('foto_samping_kanan')->nullable();
            $table->string('foto_samping_kiri')->nullable();
            $table->string('foto_interior')->nullable();
            $table->string('foto_tambahan')->nullable();

            $table->text('catatan')->nullable();
            $table->dateTime('waktu_dokumentasi');

            $table->timestamps();

            $table->unique(['penyewaan_id', 'jenis']);
            $table->index(['kendaraan_id', 'jenis']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dokumentasi_kendaraan');
    }
};
