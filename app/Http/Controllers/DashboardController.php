<?php

namespace App\Http\Controllers;

use App\Models\Kendaraan;
use App\Models\Pelanggan;
use App\Models\Pembayaran;
use App\Models\Penyewaan;

class DashboardController extends Controller
{
    public function admin()
    {
        $stats = [
            'total_kendaraan' => Kendaraan::count(),
            'kendaraan_tersedia' => Kendaraan::where('status', 'tersedia')->count(),
            'kendaraan_disewa' => Kendaraan::where('status', 'disewa')->count(),
            'total_pelanggan' => Pelanggan::count(),
            'total_penyewaan' => Penyewaan::count(),
            'penyewaan_aktif' => Penyewaan::whereIn('status', ['dikonfirmasi', 'berlangsung'])->count(),
            'total_pembayaran' => Pembayaran::count(),
            'pendapatan' => (float) Pembayaran::where('status_pembayaran', 'berhasil')->sum('jumlah_bayar'),
            // Kendaraan yang lokasi GPS terakhirnya di luar area geofence.
            'kendaraan_di_luar_area' => Kendaraan::query()
                ->with('lokasiTerakhir')
                ->get()
                ->filter(fn (Kendaraan $kendaraan) => $kendaraan->lokasiTerakhir?->status_geofence === 'di_luar')
                ->count(),
        ];

        $aktivitas = Penyewaan::with(['pelanggan', 'kendaraan'])
            ->latest()
            ->limit(8)
            ->get();

        return view('admin.dashboard', compact('stats', 'aktivitas'));
    }

    public function petugas()
    {
        $stats = [
            'total_kendaraan' => Kendaraan::count(),
            'kendaraan_tersedia' => Kendaraan::where('status', 'tersedia')->count(),
            'kendaraan_disewa' => Kendaraan::where('status', 'disewa')->count(),
            'total_pelanggan' => Pelanggan::count(),
            'penyewaan_perlu_diproses' => Penyewaan::where('status', 'menunggu')->count(),
            'pengembalian_perlu_diperiksa' => Penyewaan::where('status', 'berlangsung')->count(),
            'total_penyewaan' => Penyewaan::count(),
            'penyewaan_aktif' => Penyewaan::whereIn(
                'status',
                ['dikonfirmasi', 'berlangsung']
            )->count(),
            'menunggu_pembayaran' => Pembayaran::where(
                'status_pembayaran',
                'menunggu'
            )->count(),
            'total_pengembalian' => Penyewaan::where(
                'status',
                'selesai'
            )->count(),
        ];

        $aktivitas = Penyewaan::with(['pelanggan', 'kendaraan'])
            ->latest()
            ->limit(8)
            ->get();

        return view('petugas.dashboard', compact('stats', 'aktivitas'));
    }
}
