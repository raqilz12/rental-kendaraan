<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PengaturanQris extends Model
{
    protected $table = 'pengaturan_qris';

    protected $fillable = [
        'nama_merchant',
        'gambar_qris',
        'keterangan',
        'diperbarui_oleh',
    ];

    /**
     * Pengaturan QRIS bersifat singleton: selalu satu baris (id=1)
     * yang dipakai semua pembayaran QRIS. Baris dibuat saat pertama
     * kali diakses bila belum ada.
     */
    public static function ambil(): self
    {
        return static::query()->firstOrCreate(
            ['id' => 1],
            ['nama_merchant' => 'RENTALKU']
        );
    }

    public function diperbaruiOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diperbarui_oleh');
    }
}
