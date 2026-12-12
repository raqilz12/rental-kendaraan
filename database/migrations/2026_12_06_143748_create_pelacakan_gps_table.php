<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pelacakan_gps', function (Blueprint $table) {
            $table->id();

            $table->foreignId('kendaraan_id')
                ->constrained('kendaraan')
                ->restrictOnDelete();

            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);

            $table->decimal('kecepatan', 8, 2)->nullable();
            $table->decimal('akurasi', 8, 2)->nullable();

            $table->dateTime('waktu_pelacakan');

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pelacakan_gps');
    }
};