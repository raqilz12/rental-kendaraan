<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('checklist_serah_terima', function (Blueprint $table) {
            $table->id();

            $table->foreignId('penyewaan_id')
                ->constrained('penyewaan')
                ->cascadeOnDelete();

            $table->foreignId('kendaraan_id')
                ->constrained('kendaraan')
                ->restrictOnDelete();

            $table->foreignId('petugas_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->enum('jenis', ['sebelum', 'sesudah']);

            $table->unsignedInteger('odometer_km')->nullable();

            // String + validasi aplikasi (bukan enum database) agar
            // perilaku MySQL dan SQLite test sama persis.
            $table->string('bahan_bakar')->nullable();
            $table->string('kondisi_ban')->nullable();
            $table->string('kondisi_bodi')->nullable();
            $table->string('kondisi_interior')->nullable();
            $table->string('kondisi_mesin')->nullable();
            $table->string('kelistrikan_ac')->nullable();

            // Kelengkapan kendaraan: {stnk: bool, kunci_cadangan: bool, ...}
            $table->json('kelengkapan')->nullable();

            $table->text('catatan')->nullable();
            $table->string('nama_penerima')->nullable();

            // Path gambar tanda tangan di disk privat.
            $table->string('tanda_tangan')->nullable();

            $table->dateTime('waktu_serah_terima');

            $table->timestamps();

            $table->unique(['penyewaan_id', 'jenis']);
            $table->index(['kendaraan_id', 'jenis']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('checklist_serah_terima');
    }
};
