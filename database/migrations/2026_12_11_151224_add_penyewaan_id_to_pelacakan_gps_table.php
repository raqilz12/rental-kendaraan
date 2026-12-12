<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pelacakan_gps', function (Blueprint $table) {
            $table->foreignId('penyewaan_id')
                ->nullable()
                ->after('kendaraan_id')
                ->constrained('penyewaan')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('pelacakan_gps', function (Blueprint $table) {
            $table->dropConstrainedForeignId('penyewaan_id');
        });
    }
};
