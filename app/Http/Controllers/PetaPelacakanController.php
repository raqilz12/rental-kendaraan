<?php

namespace App\Http\Controllers;

use App\Models\Kendaraan;
use App\Models\PelacakanGps;
use Illuminate\Http\Request;

class PetaPelacakanController extends Controller
{
    /**
     * Peta lokasi terakhir seluruh kendaraan (read-only, admin & petugas).
     *
     * Koordinat berasal dari GPS smartphone pelanggan selama penyewaan
     * berlangsung, bukan dari perangkat tracker fisik di kendaraan.
     * Kendaraan tanpa data GPS ditampilkan terpisah tanpa koordinat buatan.
     */
    public function index()
    {
        $kendaraans = Kendaraan::query()
            ->with(['lokasiTerakhir.penyewaan.pelanggan'])
            ->orderBy('nama_kendaraan')
            ->get();

        $kendaraanBerGps = $kendaraans
            ->filter(fn (Kendaraan $kendaraan) => $kendaraan->lokasiTerakhir !== null)
            ->values();

        $kendaraanTanpaGps = $kendaraans
            ->filter(fn (Kendaraan $kendaraan) => $kendaraan->lokasiTerakhir === null)
            ->values();

        // Data penanda disiapkan di server agar view/JS tetap sederhana.
        // Struktur ini siap diperluas nanti, misalnya menambah lingkaran
        // geofence per kendaraan, tanpa mengubah bentuk dasarnya.
        $penandaPeta = $kendaraanBerGps->map(function (Kendaraan $kendaraan) {
            $lokasi = $kendaraan->lokasiTerakhir;
            $penyewaan = $lokasi->penyewaan;

            return [
                'id' => $kendaraan->id,
                'nama_kendaraan' => $kendaraan->nama_kendaraan,
                'merek' => $kendaraan->merek,
                'nomor_polisi' => $kendaraan->nomor_polisi,
                'status' => $kendaraan->status,
                'latitude' => (float) $lokasi->latitude,
                'longitude' => (float) $lokasi->longitude,
                'akurasi' => $lokasi->akurasi !== null ? (float) $lokasi->akurasi : null,
                'kecepatan' => $lokasi->kecepatan !== null ? (float) $lokasi->kecepatan : null,
                'waktu_pelacakan' => $lokasi->waktu_pelacakan?->format('d/m/Y H:i:s'),
                'kode_penyewaan' => $penyewaan?->kode_penyewaan,
                'status_penyewaan' => $penyewaan?->status,
                'nama_pelanggan' => $penyewaan?->pelanggan?->nama_lengkap,
                'url_riwayat' => route('admin.peta.riwayat', $kendaraan),
            ];
        })->all();

        return view('admin.peta.index', compact(
            'kendaraanBerGps',
            'kendaraanTanpaGps',
            'penandaPeta',
        ));
    }

    /**
     * Riwayat titik GPS satu kendaraan, dapat difilter per penyewaan.
     */
    public function riwayat(Request $request, Kendaraan $kendaraan)
    {
        $validated = $request->validate([
            'penyewaan_id' => ['nullable', 'integer'],
        ]);

        $penyewaanId = $validated['penyewaan_id'] ?? null;

        if ($penyewaanId !== null) {
            // Filter hanya boleh menunjuk penyewaan milik kendaraan ini,
            // supaya riwayat kendaraan lain tidak ikut tampil.
            $milikKendaraan = $kendaraan->penyewaan()
                ->whereKey($penyewaanId)
                ->exists();

            abort_unless($milikKendaraan, 404);
        }

        $query = PelacakanGps::query()
            ->where('kendaraan_id', $kendaraan->id)
            ->when($penyewaanId, fn ($q) => $q->where('penyewaan_id', $penyewaanId));

        // Maksimal 200 titik terakhir untuk digambar di peta,
        // diurutkan dari yang paling lama ke paling baru.
        $titikPeta = (clone $query)
            ->orderByDesc('waktu_pelacakan')
            ->orderByDesc('id')
            ->limit(200)
            ->get()
            ->sortBy([
                ['waktu_pelacakan', 'asc'],
                ['id', 'asc'],
            ])
            ->values()
            ->map(fn (PelacakanGps $titik) => [
                'latitude' => (float) $titik->latitude,
                'longitude' => (float) $titik->longitude,
                'akurasi' => $titik->akurasi !== null ? (float) $titik->akurasi : null,
                'kecepatan' => $titik->kecepatan !== null ? (float) $titik->kecepatan : null,
                'waktu_pelacakan' => $titik->waktu_pelacakan?->format('d/m/Y H:i:s'),
            ])
            ->all();

        // Tabel menampilkan 50 titik terbaru.
        $titikTerbaru = (clone $query)
            ->with(['penyewaan.pelanggan'])
            ->orderByDesc('waktu_pelacakan')
            ->orderByDesc('id')
            ->limit(50)
            ->get();

        $totalTitik = (clone $query)->count();

        // Pilihan filter: penyewaan kendaraan ini yang punya data GPS.
        $daftarPenyewaan = $kendaraan->penyewaan()
            ->whereHas('pelacakanGps')
            ->with('pelanggan')
            ->orderByDesc('tanggal_sewa')
            ->get();

        return view('admin.peta.riwayat', compact(
            'kendaraan',
            'titikPeta',
            'titikTerbaru',
            'totalTitik',
            'daftarPenyewaan',
            'penyewaanId',
        ));
    }
}
