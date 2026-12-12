<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DokumentasiKendaraan extends Model
{
    protected $table = 'dokumentasi_kendaraan';

    protected $fillable = [
        'penyewaan_id',
        'kendaraan_id',
        'petugas_id',
        'jenis',
        'foto_depan',
        'foto_belakang',
        'foto_samping_kanan',
        'foto_samping_kiri',
        'foto_interior',
        'foto_tambahan',
        'catatan',
        'waktu_dokumentasi',
    ];

    protected function casts(): array
    {
        return [
            'waktu_dokumentasi' => 'datetime',
        ];
    }

    public function penyewaan(): BelongsTo
    {
        return $this->belongsTo(Penyewaan::class);
    }

    public function kendaraan(): BelongsTo
    {
        return $this->belongsTo(Kendaraan::class);
    }

    public function petugas(): BelongsTo
    {
        return $this->belongsTo(User::class, 'petugas_id');
    }
}
