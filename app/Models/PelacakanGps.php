<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PelacakanGps extends Model
{
    protected $table = 'pelacakan_gps';

    protected $fillable = [
        'kendaraan_id',
        'penyewaan_id',
        'geofence_id',
        'latitude',
        'longitude',
        'kecepatan',
        'akurasi',
        'jarak_dari_pusat_meter',
        'status_geofence',
        'kecepatan_tersirat_kmh',
        'status_anomali',
        'alasan_anomali',
        'waktu_pelacakan',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'kecepatan' => 'decimal:2',
            'akurasi' => 'decimal:2',
            'jarak_dari_pusat_meter' => 'decimal:2',
            'kecepatan_tersirat_kmh' => 'decimal:2',
            'waktu_pelacakan' => 'datetime',
        ];
    }

    public function kendaraan(): BelongsTo
    {
        return $this->belongsTo(Kendaraan::class);
    }
    public function penyewaan(): BelongsTo
    {
        return $this->belongsTo(Penyewaan::class);
    }

    public function geofence(): BelongsTo
    {
        return $this->belongsTo(Geofence::class);
    }
}