
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('penyewaan', function (Blueprint $table) {
            $table->id();

            $table->string('kode_penyewaan')->unique();

            // Relasi dengan pelanggan
            $table->foreignId('pelanggan_id')
                ->constrained('pelanggan')
                ->restrictOnDelete();

            // Relasi dengan kendaraan
            $table->foreignId('kendaraan_id')
                ->constrained('kendaraan')
                ->restrictOnDelete();

            $table->date('tanggal_sewa');
            $table->date('tanggal_rencana_kembali');
            $table->date('tanggal_kembali_aktual')->nullable();

            $table->integer('durasi_sewa');

            // Harga disimpan sebagai snapshot transaksi
            $table->decimal('harga_sewa_harian', 12, 2);
            $table->decimal('total_biaya', 12, 2);

            $table->text('catatan')->nullable();

            $table->enum('status', [
                'menunggu',
                'dikonfirmasi',
                'berlangsung',
                'selesai',
                'dibatalkan'
            ])->default('menunggu');

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('penyewaan');
    }
};
