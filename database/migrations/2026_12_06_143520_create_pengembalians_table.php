
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengembalian', function (Blueprint $table) {
            $table->id();

            $table->string('kode_pengembalian')->unique();

            $table->foreignId('penyewaan_id')
                ->unique()
                ->constrained('penyewaan')
                ->restrictOnDelete();

            $table->dateTime('tanggal_pengembalian');
            $table->string('kondisi_sebelum')->nullable();
            $table->string('kondisi_sesudah')->nullable();

            $table->integer('keterlambatan_hari')->default(0);

            $table->decimal('denda_keterlambatan', 12, 2)
                ->default(0);

            $table->decimal('biaya_kerusakan', 12, 2)
                ->default(0);

            $table->text('catatan')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengembalian');
    }
};
