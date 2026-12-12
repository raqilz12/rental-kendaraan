<?php

namespace App\Http\Controllers;

use App\Models\Kendaraan;
use App\Models\Pelanggan;
use App\Models\Pembayaran;
use App\Models\PelacakanGps;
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
            // Titik GPS mencurigakan (anomali perpindahan) 7 hari terakhir.
            'titik_gps_mencurigakan' => PelacakanGps::query()
                ->where('status_anomali', 'mencurigakan')
                ->where('waktu_pelacakan', '>=', now()->subDays(7))
                ->count(),
        ];

        $aktivitas = Penyewaan::with(['pelanggan', 'kendaraan'])
            ->latest()
            ->limit(8)
            ->get();

        // Grafik pendapatan 6 bulan terakhir (termasuk bulan berjalan),
        // hanya pembayaran berstatus berhasil berdasarkan tanggal
        // pembayaran. Pengelompokan per bulan dilakukan di PHP agar
        // sama di MySQL dan SQLite (test).
        $namaBulan = [
            1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
            'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
        ];

        $mulaiGrafik = now()->startOfMonth()->subMonths(5);

        $perBulan = Pembayaran::query()
            ->where('status_pembayaran', 'berhasil')
            ->where('tanggal_pembayaran', '>=', $mulaiGrafik)
            ->get(['tanggal_pembayaran', 'jumlah_bayar'])
            ->groupBy(fn (Pembayaran $pembayaran) => $pembayaran->tanggal_pembayaran->format('Y-m'))
            ->map(fn ($grup) => (float) $grup->sum('jumlah_bayar'));

        $grafikPendapatan = collect(range(0, 5))->map(function (int $geser) use ($mulaiGrafik, $namaBulan, $perBulan) {
            $bulan = $mulaiGrafik->copy()->addMonths($geser);

            return [
                'label' => $namaBulan[(int) $bulan->format('n')].' '.$bulan->format('Y'),
                'label_singkat' => substr($namaBulan[(int) $bulan->format('n')], 0, 3).' '.$bulan->format('y'),
                'total' => (float) ($perBulan[$bulan->format('Y-m')] ?? 0),
            ];
        });

        $maksimumGrafik = max(1, (float) $grafikPendapatan->max('total'));

        return view('admin.dashboard', compact(
            'stats',
            'aktivitas',
            'grafikPendapatan',
            'maksimumGrafik'
        ));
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
