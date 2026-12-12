<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('geofences', function (Blueprint $table) {
            $table->id();
            $table->string('nama');
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->unsignedInteger('radius_meter');
            $table->boolean('aktif')->default(true);
            $table->text('keterangan')->nullable();
            $table->timestamps();
        });

        Schema::table('pelacakan_gps', function (Blueprint $table) {
            $table->foreignId('geofence_id')
                ->nullable()
                ->after('penyewaan_id')
                ->constrained('geofences')
                ->nullOnDelete();
            $table->decimal('jarak_dari_pusat_meter', 12, 2)->nullable();
            $table->enum('status_geofence', ['di_dalam', 'di_luar'])->nullable();

            $table->index(
                ['status_geofence', 'waktu_pelacakan'],
                'pelacakan_gps_status_geofence_waktu_index'
            );
        });
    }

    public function down(): void
    {
        Schema::table('pelacakan_gps', function (Blueprint $table) {
            $table->dropIndex('pelacakan_gps_status_geofence_waktu_index');
            $table->dropConstrainedForeignId('geofence_id');
            $table->dropColumn([
                'jarak_dari_pusat_meter',
                'status_geofence',
            ]);
        });

        Schema::dropIfExists('geofences');
    }
};
