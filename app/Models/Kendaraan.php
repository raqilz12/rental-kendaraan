<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Kendaraan extends Model
{
    protected $table = 'kendaraan';

    protected $fillable = [
        'kode_kendaraan',
        'nama_kendaraan',
        'jenis_kendaraan',
        'merek',
        'nomor_polisi',
        'tahun',
        'transmisi',
        'kapasitas_penumpang',
        'harga_sewa_harian',
        'foto',
        'deskripsi',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'harga_sewa_harian' => 'decimal:2',
            'tahun' => 'integer',
        ];
    }

    public function pelacakanGps(): HasMany
    {
        return $this->hasMany(PelacakanGps::class);
    }

    public function lokasiTerakhir(): HasOne
    {
        return $this->hasOne(PelacakanGps::class)->latestOfMany('waktu_pelacakan');
    }
    public function penyewaan()
    {
        return $this->hasMany(Penyewaan::class);
    }

    public function dokumentasiKendaraan(): HasMany
    {
        return $this->hasMany(DokumentasiKendaraan::class);
    }
}
