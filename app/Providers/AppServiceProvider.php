<?php

namespace App\Providers;

use App\Models\ChecklistSerahTerima;
use App\Models\DokumentasiKendaraan;
use App\Models\Geofence;
use App\Models\Kendaraan;
use App\Models\NotifikasiWhatsapp;
use App\Models\PelacakanGps;
use App\Models\Pelanggan;
use App\Models\Pembayaran;
use App\Models\PengaturanQris;
use App\Models\Pengembalian;
use App\Models\Penyewaan;
use App\Models\User;
use App\Observers\AuditLogObserver;
use App\Observers\NotifikasiWhatsappObserver;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Paginator::defaultView('pagination.rentalku');

        // Audit log untuk model operasional. PelacakanGps sengaja
        // tidak diobservasi karena titik GPS masuk sangat sering
        // dan akan membanjiri audit log.
        // Pemicu notifikasi WhatsApp dari transisi status.
        foreach ([
            Penyewaan::class,
            Pembayaran::class,
            Pengembalian::class,
            PelacakanGps::class,
        ] as $model) {
            $model::observe(NotifikasiWhatsappObserver::class);
        }

        foreach ([
            Penyewaan::class,
            Pembayaran::class,
            Pengembalian::class,
            Kendaraan::class,
            Pelanggan::class,
            Geofence::class,
            DokumentasiKendaraan::class,
            ChecklistSerahTerima::class,
            NotifikasiWhatsapp::class,
            PengaturanQris::class,
            User::class,
        ] as $model) {
            $model::observe(AuditLogObserver::class);
        }
    }
}
