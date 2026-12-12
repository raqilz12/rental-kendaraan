<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pembayaran', function (Blueprint $table) {
            $table->string('qris_image')->nullable()->after('bukti_pembayaran');
            $table->dateTime('qris_expired_at')->nullable()->after('qris_image');
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement("
                ALTER TABLE pembayaran
                MODIFY metode_pembayaran
                ENUM('tunai', 'transfer', 'e_wallet', 'qris')
                NOT NULL
            ");

            return;
        }

        // SQLite (dipakai test) tidak mengenal MODIFY ... ENUM,
        // jadi ubah definisi kolom lewat schema builder.
        Schema::table('pembayaran', function (Blueprint $table) {
            $table->enum('metode_pembayaran', [
                'tunai',
                'transfer',
                'e_wallet',
                'qris',
            ])->change();
        });
    }

    public function down(): void
    {
        if (DB::table('pembayaran')
            ->where('metode_pembayaran', 'qris')
            ->exists()) {
            throw new RuntimeException(
                'Tidak dapat membatalkan migration karena masih ada pembayaran QRIS.'
            );
        }

        if (DB::getDriverName() === 'mysql') {
            DB::statement("
                ALTER TABLE pembayaran
                MODIFY metode_pembayaran
                ENUM('tunai', 'transfer', 'e_wallet')
                NOT NULL
            ");
        } else {
            Schema::table('pembayaran', function (Blueprint $table) {
                $table->enum('metode_pembayaran', [
                    'tunai',
                    'transfer',
                    'e_wallet',
                ])->change();
            });
        }

        Schema::table('pembayaran', function (Blueprint $table) {
            $table->dropColumn([
                'qris_image',
                'qris_expired_at',
            ]);
        });
    }
};
