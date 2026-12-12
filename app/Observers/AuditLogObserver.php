<?php

namespace App\Observers;

use App\Models\AuditLog;
use App\Models\ChecklistSerahTerima;
use App\Models\DokumentasiKendaraan;
use App\Models\Geofence;
use App\Models\Kendaraan;
use App\Models\NotifikasiWhatsapp;
use App\Models\Pelanggan;
use App\Models\Pembayaran;
use App\Models\PengaturanQris;
use App\Models\Pengembalian;
use App\Models\Penyewaan;
use App\Models\User;
use App\Services\AuditLogLayanan;
use Illuminate\Database\Eloquent\Model;

/**
 * Observer generik pencatat audit log untuk model operasional.
 *
 * PelacakanGps sengaja TIDAK diobservasi (titik GPS masuk tiap
 * beberapa detik, akan membanjiri audit log), dan AuditLog sendiri
 * tidak diobservasi agar tidak rekursi.
 */
class AuditLogObserver
{
    /**
     * Nama kelas model => nama modul audit + label Bahasa Indonesia.
     *
     * @var array<class-string, array{0: string, 1: string}>
     */
    private const MODUL = [
        Penyewaan::class => ['penyewaan', 'Penyewaan'],
        Pembayaran::class => ['pembayaran', 'Pembayaran'],
        Pengembalian::class => ['pengembalian', 'Pengembalian'],
        Kendaraan::class => ['kendaraan', 'Kendaraan'],
        Pelanggan::class => ['pelanggan', 'Pelanggan'],
        Geofence::class => ['geofence', 'Zona geofence'],
        DokumentasiKendaraan::class => ['dokumentasi_kendaraan', 'Dokumentasi kendaraan'],
        ChecklistSerahTerima::class => ['checklist_serah_terima', 'Checklist serah terima'],
        NotifikasiWhatsapp::class => ['notifikasi_whatsapp', 'Notifikasi WhatsApp'],
        PengaturanQris::class => ['pengaturan_qris', 'Pengaturan QRIS'],
        User::class => ['pengguna', 'Pengguna'],
    ];

    /**
     * Atribut identitas yang dipakai pada deskripsi, urut prioritas.
     * Semua nama atribut ini terverifikasi ada pada model terkait.
     */
    private const ATRIBUT_IDENTITAS = [
        'kode_penyewaan',
        'kode_pembayaran',
        'kode_pengembalian',
        'nama_kendaraan',
        'nama_lengkap',
        'kode_kendaraan',
        'kode_pelanggan',
        'nama_merchant',
        'nama',
        'name',
        'email',
    ];

    public function created(Model $model): void
    {
        if (! $this->perluDicatat($model)) {
            return;
        }

        [$modul, $label] = self::MODUL[$model::class];

        AuditLogLayanan::catat(
            'dibuat',
            $modul,
            $model,
            $label.' '.$this->identitas($model).' dibuat.',
            null,
            $model->getAttributes()
        );
    }

    public function updated(Model $model): void
    {
        if (! $this->perluDicatat($model)) {
            return;
        }

        $berubah = $model->getChanges();
        unset($berubah['updated_at']);

        // Perubahan yang hanya menyentuh updated_at tidak dicatat.
        if ($berubah === []) {
            return;
        }

        [$modul, $label] = self::MODUL[$model::class];

        $dataLama = [];
        foreach (array_keys($berubah) as $field) {
            $dataLama[$field] = $model->getOriginal($field);
        }

        AuditLogLayanan::catat(
            'diperbarui',
            $modul,
            $model,
            $label.' '.$this->identitas($model).' diperbarui ('.implode(', ', array_keys($berubah)).').',
            $dataLama,
            $berubah
        );
    }

    public function deleted(Model $model): void
    {
        if (! $this->perluDicatat($model)) {
            return;
        }

        [$modul, $label] = self::MODUL[$model::class];

        AuditLogLayanan::catat(
            'dihapus',
            $modul,
            $model,
            $label.' '.$this->identitas($model).' dihapus.',
            $model->getAttributes(),
            null
        );
    }

    private function perluDicatat(Model $model): bool
    {
        return ! $model instanceof AuditLog
            && isset(self::MODUL[$model::class]);
    }

    private function identitas(Model $model): string
    {
        foreach (self::ATRIBUT_IDENTITAS as $atribut) {
            $nilai = $model->getAttribute($atribut);

            if (is_string($nilai) && trim($nilai) !== '') {
                return trim($nilai);
            }
        }

        return '#'.$model->getKey();
    }
}
