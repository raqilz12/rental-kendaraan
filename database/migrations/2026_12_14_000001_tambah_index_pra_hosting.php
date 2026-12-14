<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Index komposit untuk query yang paling sering dipakai:
     * cek bentrok jadwal, sisa pembayaran, titik GPS terakhir,
     * dedupe notifikasi, dan pengingat pengembalian.
     */
    public function up(): void
    {
        Schema::table('penyewaan', function (Blueprint $table) {
            $table->index(
                ['kendaraan_id', 'status', 'tanggal_sewa', 'tanggal_rencana_kembali'],
                'penyewaan_bentrok_idx'
            );
            $table->index(
                ['pelanggan_id', 'status', 'tanggal_sewa'],
                'penyewaan_pelanggan_idx'
            );
            $table->index(
                ['status', 'tanggal_rencana_kembali'],
                'penyewaan_pengingat_idx'
            );
        });

        Schema::table('pembayaran', function (Blueprint $table) {
            $table->index(
                ['penyewaan_id', 'status_pembayaran'],
                'pembayaran_sisa_idx'
            );
            $table->index(
                ['status_pembayaran', 'tanggal_pembayaran'],
                'pembayaran_laporan_idx'
            );
        });

        Schema::table('pelacakan_gps', function (Blueprint $table) {
            $table->index(
                ['penyewaan_id', 'waktu_pelacakan', 'id'],
                'gps_penyewaan_terakhir_idx'
            );
            $table->index(
                ['kendaraan_id', 'waktu_pelacakan', 'id'],
                'gps_kendaraan_terakhir_idx'
            );
        });

        Schema::table('notifikasi_whatsapp', function (Blueprint $table) {
            $table->index(
                ['penyewaan_id', 'jenis', 'status', 'created_at'],
                'notifikasi_dedupe_idx'
            );
        });
    }

    public function down(): void
    {
        Schema::table('penyewaan', function (Blueprint $table) {
            $table->dropIndex('penyewaan_bentrok_idx');
            $table->dropIndex('penyewaan_pelanggan_idx');
            $table->dropIndex('penyewaan_pengingat_idx');
        });

        Schema::table('pembayaran', function (Blueprint $table) {
            $table->dropIndex('pembayaran_sisa_idx');
            $table->dropIndex('pembayaran_laporan_idx');
        });

        Schema::table('pelacakan_gps', function (Blueprint $table) {
            $table->dropIndex('gps_penyewaan_terakhir_idx');
            $table->dropIndex('gps_kendaraan_terakhir_idx');
        });

        Schema::table('notifikasi_whatsapp', function (Blueprint $table) {
            $table->dropIndex('notifikasi_dedupe_idx');
        });
    }
};
