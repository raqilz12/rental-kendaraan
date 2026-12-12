<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // QRIS merchant tetap: satu baris pengaturan (singleton id=1)
        // yang dipakai semua pembayaran QRIS customer.
        Schema::create('pengaturan_qris', function (Blueprint $table) {
            $table->id();
            $table->string('nama_merchant');
            $table->string('gambar_qris')->nullable();
            $table->text('keterangan')->nullable();
            $table->foreignId('diperbarui_oleh')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamps();
        });

        // Status eksplisit setelah bukti diunggah, sebelum admin
        // memverifikasi: menunggu -> menunggu_verifikasi -> berhasil/ditolak.
        if (DB::getDriverName() === 'mysql') {
            DB::statement("
                ALTER TABLE pembayaran
                MODIFY status_pembayaran
                ENUM('menunggu', 'menunggu_verifikasi', 'berhasil', 'ditolak')
                NOT NULL DEFAULT 'menunggu'
            ");

            return;
        }

        // SQLite (dipakai test) tidak mengenal MODIFY ... ENUM,
        // jadi ubah definisi kolom lewat schema builder.
        Schema::table('pembayaran', function (Blueprint $table) {
            $table->enum('status_pembayaran', [
                'menunggu',
                'menunggu_verifikasi',
                'berhasil',
                'ditolak',
            ])->default('menunggu')->change();
        });
    }

    public function down(): void
    {
        // Kembalikan data status baru ke menunggu agar enum lama valid.
        DB::table('pembayaran')
            ->where('status_pembayaran', 'menunggu_verifikasi')
            ->update(['status_pembayaran' => 'menunggu']);

        if (DB::getDriverName() === 'mysql') {
            DB::statement("
                ALTER TABLE pembayaran
                MODIFY status_pembayaran
                ENUM('menunggu', 'berhasil', 'ditolak')
                NOT NULL DEFAULT 'menunggu'
            ");
        } else {
            Schema::table('pembayaran', function (Blueprint $table) {
                $table->enum('status_pembayaran', [
                    'menunggu',
                    'berhasil',
                    'ditolak',
                ])->default('menunggu')->change();
            });
        }

        Schema::dropIfExists('pengaturan_qris');
    }
};
