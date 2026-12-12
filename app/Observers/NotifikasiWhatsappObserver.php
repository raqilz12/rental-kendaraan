<?php

namespace App\Observers;

use App\Models\PelacakanGps;
use App\Models\Pembayaran;
use App\Models\Pengembalian;
use App\Models\Penyewaan;
use App\Services\NotifikasiWhatsappLayanan;
use Illuminate\Database\Eloquent\Model;
use Throwable;

/**
 * Pemicu notifikasi WhatsApp dari perubahan status model.
 *
 * Dipilih observer agar controller existing tidak perlu diubah;
 * hanya transisi status yang relevan yang membuat notifikasi.
 * Layanan di dalamnya sudah try/catch, observer ini pun tidak
 * boleh menggagalkan transaksi utama.
 */
class NotifikasiWhatsappObserver
{
    public function created(Model $model): void
    {
        try {
            if ($model instanceof Pengembalian) {
                NotifikasiWhatsappLayanan::pengembalianSelesai($model);
            } elseif ($model instanceof PelacakanGps
                && $model->status_geofence === 'di_luar'
                && $model->penyewaan) {
                NotifikasiWhatsappLayanan::kendaraanKeluarGeofence($model->penyewaan);
            }
        } catch (Throwable) {
            // Notifikasi tidak boleh menggagalkan transaksi utama.
        }
    }

    public function updated(Model $model): void
    {
        try {
            if ($model instanceof Penyewaan && $model->wasChanged('status')) {
                match ($model->status) {
                    'dikonfirmasi' => NotifikasiWhatsappLayanan::penyewaanDikonfirmasi($model),
                    'berlangsung' => NotifikasiWhatsappLayanan::penyewaanDimulai($model),
                    'dibatalkan' => NotifikasiWhatsappLayanan::penyewaanDibatalkan($model),
                    default => null,
                };
            } elseif ($model instanceof Pembayaran
                && $model->wasChanged('status_pembayaran')) {
                match ($model->status_pembayaran) {
                    'berhasil' => NotifikasiWhatsappLayanan::pembayaranTerverifikasi($model),
                    'ditolak' => NotifikasiWhatsappLayanan::pembayaranDitolak($model),
                    default => null,
                };
            }
        } catch (Throwable) {
            // Notifikasi tidak boleh menggagalkan transaksi utama.
        }
    }
}
