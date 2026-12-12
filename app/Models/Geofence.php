<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Geofence extends Model
{
    protected $table = 'geofences';

    protected $fillable = [
        'nama',
        'latitude',
        'longitude',
        'radius_meter',
        'aktif',
        'keterangan',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'radius_meter' => 'integer',
            'aktif' => 'boolean',
        ];
    }

    public function pelacakanGps(): HasMany
    {
        return $this->hasMany(PelacakanGps::class);
    }
}
