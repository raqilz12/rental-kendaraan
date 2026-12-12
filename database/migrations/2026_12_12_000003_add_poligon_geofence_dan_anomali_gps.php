<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('geofences', function (Blueprint $table) {
            // Zona lama otomatis menjadi lingkaran (perilaku sebelumnya).
            $table->enum('tipe', ['lingkaran', 'poligon'])
                ->default('lingkaran')
                ->after('nama');
            // Daftar titik sudut poligon: [{"latitude":..,"longitude":..}, ...]
            $table->json('poligon')->nullable()->after('radius_meter');
        });

        // Radius hanya wajib untuk lingkaran; poligon memakai titik sudut.
        // change() aman di MySQL dan SQLite pada Laravel modern.
        Schema::table('geofences', function (Blueprint $table) {
            $table->unsignedInteger('radius_meter')->nullable()->change();
        });

        Schema::table('pelacakan_gps', function (Blueprint $table) {
            $table->decimal('kecepatan_tersirat_kmh', 10, 2)->nullable();
            $table->enum('status_anomali', ['normal', 'mencurigakan'])->nullable();
            $table->string('alasan_anomali')->nullable();

            $table->index(
                ['status_anomali', 'waktu_pelacakan'],
                'pelacakan_gps_status_anomali_waktu_index'
            );
        });
    }

    public function down(): void
    {
        Schema::table('pelacakan_gps', function (Blueprint $table) {
            $table->dropIndex('pelacakan_gps_status_anomali_waktu_index');
            $table->dropColumn([
                'kecepatan_tersirat_kmh',
                'status_anomali',
                'alasan_anomali',
            ]);
        });

        // Zona poligon tidak punya radius; beri nilai aman agar kolom
        // dapat dikembalikan menjadi NOT NULL tanpa kehilangan baris.
        DB::table('geofences')
            ->whereNull('radius_meter')
            ->update(['radius_meter' => 5000]);

        Schema::table('geofences', function (Blueprint $table) {
            $table->unsignedInteger('radius_meter')->nullable(false)->change();
        });

        Schema::table('geofences', function (Blueprint $table) {
            $table->dropColumn(['tipe', 'poligon']);
        });
    }
};
