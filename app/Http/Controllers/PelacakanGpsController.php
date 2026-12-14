<?php

namespace App\Http\Controllers;

use App\Models\PelacakanGps;
use App\Models\Penyewaan;
use App\Services\GeofencingLayanan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PelacakanGpsController extends Controller
{
    public function simpanLokasi(
        Request $request,
        Penyewaan $penyewaan,
        GeofencingLayanan $geofencing,
    )
    {
        $validated = $request->validate([
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'kecepatan' => ['nullable', 'numeric', 'min:0', 'max:300'],
            'akurasi' => ['nullable', 'numeric', 'min:0', 'max:10000'],
        ]);

        $pelanggan = Auth::user()->pelanggan;

        if (!$pelanggan || (int) $penyewaan->pelanggan_id !== (int) $pelanggan->id) {
            abort(403, 'Anda tidak memiliki akses ke penyewaan ini.');
        }

        if ($penyewaan->status !== 'berlangsung') {
            return response()->json([
                'message' => 'Pelacakan hanya dapat dilakukan selama penyewaan berlangsung.',
            ], 422);
        }

        // Evaluasi terhadap geofence aktif. Bila tidak ada zona aktif,
        // status/jarak bernilai null dan titik GPS tetap disimpan.
        $evaluasi = $geofencing->evaluasi(
            (float) $validated['latitude'],
            (float) $validated['longitude'],
        );

        $sekarang = now();

        // Titik terakhir penyewaan yang sama menjadi pembanding
        // deteksi anomali perpindahan GPS.
        $titikSebelumnya = PelacakanGps::query()
            ->where('penyewaan_id', $penyewaan->id)
            ->orderByDesc('waktu_pelacakan')
            ->orderByDesc('id')
            ->first();

        $anomali = $geofencing->deteksiAnomali([
            'latitude' => $validated['latitude'],
            'longitude' => $validated['longitude'],
            'waktu_pelacakan' => $sekarang,
        ], $titikSebelumnya);

        PelacakanGps::create([
            'kendaraan_id' => $penyewaan->kendaraan_id,
            'penyewaan_id' => $penyewaan->id,
            'geofence_id' => $evaluasi['geofence_id'],
            'latitude' => $validated['latitude'],
            'longitude' => $validated['longitude'],
            'kecepatan' => $validated['kecepatan'] ?? null,
            'akurasi' => $validated['akurasi'] ?? null,
            'jarak_dari_pusat_meter' => $evaluasi['jarak_dari_pusat_meter'],
            'status_geofence' => $evaluasi['status_geofence'],
            'kecepatan_tersirat_kmh' => $anomali['kecepatan_tersirat_kmh'],
            'status_anomali' => $anomali['status_anomali'],
            'alasan_anomali' => $anomali['alasan_anomali'],
            'waktu_pelacakan' => $sekarang,
        ]);

        $diLuarArea = $evaluasi['status_geofence'] === 'di_luar';

        return response()->json([
            'message' => $diLuarArea
                ? 'Lokasi berhasil dikirim. Perhatian: kendaraan berada di luar area geofence'
                    . ($evaluasi['nama_geofence'] ? ' ' . $evaluasi['nama_geofence'] : '')
                    . '.'
                : 'Lokasi berhasil dikirim.',
            'status_geofence' => $evaluasi['status_geofence'],
            'jarak_dari_pusat_meter' => $evaluasi['jarak_dari_pusat_meter'],
            'nama_geofence' => $evaluasi['nama_geofence'],
            'peringatan' => $diLuarArea
                ? 'Kendaraan berada di luar area yang diizinkan.'
                : null,
            'status_anomali' => $anomali['status_anomali'],
            'kecepatan_tersirat_kmh' => $anomali['kecepatan_tersirat_kmh'],
            'peringatan_anomali' => $anomali['status_anomali'] === 'mencurigakan'
                ? 'Perpindahan GPS terdeteksi tidak wajar: '
                    .$anomali['alasan_anomali']
                : null,
        ]);
    }
}
