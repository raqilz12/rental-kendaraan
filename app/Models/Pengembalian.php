<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Pengembalian extends Model
{
    protected $table = 'pengembalian';

    protected $fillable = [
        'kode_pengembalian',
        'penyewaan_id',
        'tanggal_pengembalian',
        'kondisi_sebelum',
        'kondisi_sesudah',
        'keterlambatan_hari',
        'denda_keterlambatan',
        'biaya_kerusakan',
        'catatan',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_pengembalian' => 'datetime',
            'denda_keterlambatan' => 'decimal:2',
            'biaya_kerusakan' => 'decimal:2',
        ];
    }

    public function penyewaan(): BelongsTo
    {
        return $this->belongsTo(Penyewaan::class);
    }
}
