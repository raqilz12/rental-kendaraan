
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pembayaran', function (Blueprint $table) {
            $table->id();

            $table->string('kode_pembayaran')->unique();

            // Relasi dengan transaksi penyewaan
            $table->foreignId('penyewaan_id')
                ->constrained('penyewaan')
                ->restrictOnDelete();

            $table->dateTime('tanggal_pembayaran');

            $table->decimal('jumlah_bayar', 12, 2);

            $table->enum('metode_pembayaran', [
                'tunai',
                'transfer',
                'e_wallet'
            ]);

            $table->string('bukti_pembayaran')->nullable();

            $table->enum('status_pembayaran', [
                'menunggu',
                'berhasil',
                'ditolak'
            ])->default('menunggu');

            $table->text('catatan')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pembayaran');
    }
};
