
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kendaraan', function (Blueprint $table) {
            $table->id();

            $table->string('kode_kendaraan')->unique();
            $table->string('nama_kendaraan');
            $table->string('jenis_kendaraan');
            $table->string('merek');
            $table->string('nomor_polisi')->unique();

            $table->year('tahun');
            $table->string('transmisi')->nullable();
            $table->integer('kapasitas_penumpang')->nullable();

            $table->decimal('harga_sewa_harian', 12, 2);

            $table->string('foto')->nullable();
            $table->text('deskripsi')->nullable();

            $table->enum('status', [
                'tersedia',
                'disewa',
                'perawatan'
            ])->default('tersedia');

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kendaraan');
    }
};
