<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Penyewaan extends Model
{
    protected $table = 'penyewaan';

    protected $fillable = [
        'kode_penyewaan',
        'pelanggan_id',
        'kendaraan_id',
        'tanggal_sewa',
        'tanggal_rencana_kembali',
        'tanggal_kembali_aktual',
        'durasi_sewa',
        'harga_sewa_harian',
        'total_biaya',
        'catatan',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_sewa' => 'date',
            'tanggal_rencana_kembali' => 'date',
            'tanggal_kembali_aktual' => 'date',
            'harga_sewa_harian' => 'decimal:2',
            'total_biaya' => 'decimal:2',
        ];
    }

    public function pelanggan(): BelongsTo
    {
        return $this->belongsTo(Pelanggan::class);
    }

    public function kendaraan(): BelongsTo
    {
        return $this->belongsTo(Kendaraan::class);
    }

    public function pembayaran(): HasMany
    {
        return $this->hasMany(Pembayaran::class);
    }

    public function pengembalian(): HasOne
    {
        return $this->hasOne(Pengembalian::class);
    }
    public function pelacakanGps(): HasMany
    {
        return $this->hasMany(PelacakanGps::class);
    }

    public function dokumentasiKendaraan(): HasMany
    {
        return $this->hasMany(DokumentasiKendaraan::class);
    }
}
