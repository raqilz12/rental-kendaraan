<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Outbox notifikasi WhatsApp.
 *
 * Sistem hanya menyusun pesan dan tautan wa.me; pesan baru
 * terkirim setelah staf membuka WhatsApp dan menekan kirim.
 * Struktur ini siap disambung gateway API di kemudian hari
 * tanpa mengubah pemicu maupun isi pesan.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notifikasi_whatsapp', function (Blueprint $table) {
            $table->id();
            $table->foreignId('penyewaan_id')->nullable()
                ->constrained('penyewaan')->nullOnDelete();
            $table->foreignId('pelanggan_id')->nullable()
                ->constrained('pelanggan')->nullOnDelete();
            $table->string('jenis')->index();
            $table->string('nomor_tujuan');
            $table->text('pesan');
            $table->string('status')->default('menunggu')->index();
            $table->foreignId('dibuat_oleh')->nullable()
                ->constrained('users')->nullOnDelete();
            $table->foreignId('dibuka_oleh')->nullable()
                ->constrained('users')->nullOnDelete();
            $table->timestamp('dibuka_pada')->nullable();
            $table->timestamps();
            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifikasi_whatsapp');
    }
};
