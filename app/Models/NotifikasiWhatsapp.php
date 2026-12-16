<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NotifikasiWhatsapp extends Model
{
    protected $table = 'notifikasi_whatsapp';

    public const JENIS = [
        'penyewaan_dikonfirmasi' => 'Penyewaan dikonfirmasi',
        'penyewaan_dimulai' => 'Penyewaan dimulai',
        'penyewaan_dibatalkan' => 'Penyewaan dibatalkan',
        'pembayaran_terverifikasi' => 'Pembayaran terverifikasi',
        'pembayaran_ditolak' => 'Pembayaran ditolak',
        'pengembalian_selesai' => 'Pengembalian selesai',
        'pengingat_pengembalian' => 'Pengingat pengembalian',
        'keterlambatan_pengembalian' => 'Waktu sewa habis (terlambat)',
        'keluar_geofence' => 'Kendaraan keluar area',
    ];

    public const STATUS = [
        'menunggu' => 'Menunggu dibuka',
        'sudah_dibuka' => 'Sudah dibuka di WhatsApp',
        'diabaikan' => 'Diabaikan',
    ];

    protected $fillable = [
        'penyewaan_id', 'pelanggan_id', 'jenis', 'nomor_tujuan',
        'pesan', 'status', 'dibuat_oleh', 'dibuka_oleh', 'dibuka_pada',
    ];

    protected function casts(): array
    {
        return ['dibuka_pada' => 'datetime'];
    }

    public function penyewaan(): BelongsTo
    {
        return $this->belongsTo(Penyewaan::class);
    }

    public function pelanggan(): BelongsTo
    {
        return $this->belongsTo(Pelanggan::class);
    }

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibuat_oleh');
    }

    public function pembuka(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibuka_oleh');
    }

    public function labelJenis(): string
    {
        return self::JENIS[$this->jenis] ?? $this->jenis;
    }

    public function labelStatus(): string
    {
        return self::STATUS[$this->status] ?? $this->status;
    }

    /** Tautan wa.me dengan pesan terisi; belum berarti terkirim. */
    public function tautanWa(): string
    {
        return 'https://wa.me/'.$this->nomor_tujuan
            .'?text='.rawurlencode($this->pesan);
    }
}
