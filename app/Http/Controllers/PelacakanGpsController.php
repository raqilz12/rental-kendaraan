<?php

namespace App\Http\Controllers;

use App\Models\PelacakanGps;
use App\Models\Penyewaan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PelacakanGpsController extends Controller
{
    public function simpanLokasi(Request $request, Penyewaan $penyewaan)
    {
        $validated = $request->validate([
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'kecepatan' => ['nullable', 'numeric', 'min:0'],
            'akurasi' => ['nullable', 'numeric', 'min:0'],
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

        PelacakanGps::create([
            'kendaraan_id' => $penyewaan->kendaraan_id,
            'penyewaan_id' => $penyewaan->id,
            'latitude' => $validated['latitude'],
            'longitude' => $validated['longitude'],
            'kecepatan' => $validated['kecepatan'] ?? null,
            'akurasi' => $validated['akurasi'] ?? null,
            'waktu_pelacakan' => now(),
        ]);

        return response()->json([
            'message' => 'Lokasi berhasil dikirim.',
        ]);
    }
}
