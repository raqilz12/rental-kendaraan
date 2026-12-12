<?php

namespace App\Http\Controllers;

use App\Models\Kendaraan;
use App\Services\RekomendasiLayanan;
use Illuminate\Http\Request;

class RekomendasiController extends Controller
{
    public function index(Request $request, RekomendasiLayanan $layanan)
    {
        $opsiTransmisi = Kendaraan::whereIn('status', ['tersedia', 'disewa'])
            ->whereNotNull('transmisi')
            ->distinct()
            ->orderBy('transmisi')
            ->pluck('transmisi');

        $opsiJenis = Kendaraan::whereIn('status', ['tersedia', 'disewa'])
            ->whereNotNull('jenis_kendaraan')
            ->distinct()
            ->orderBy('jenis_kendaraan')
            ->pluck('jenis_kendaraan');

        $hasil = null;
        $kebutuhan = null;

        // Tanpa parameter: tampilkan form dan penjelasan bobot saja.
        if ($request->has('penumpang')) {
            $data = $request->validate([
                'penumpang' => ['required', 'integer', 'min:1', 'max:50'],
                'budget' => ['nullable', 'numeric', 'min:1'],
                'transmisi' => ['nullable', 'string', 'max:50'],
                'jenis' => ['nullable', 'string', 'max:50'],
                'tanggal_mulai' => ['nullable', 'date', 'after_or_equal:today', 'required_with:tanggal_selesai'],
                'tanggal_selesai' => ['nullable', 'date', 'after_or_equal:tanggal_mulai', 'required_with:tanggal_mulai'],
            ], [
                'penumpang.required' => 'Jumlah penumpang wajib diisi.',
                'penumpang.max' => 'Jumlah penumpang maksimal 50 orang.',
                'tanggal_mulai.after_or_equal' => 'Tanggal mulai tidak boleh di masa lalu.',
                'tanggal_selesai.after_or_equal' => 'Tanggal selesai harus sama atau setelah tanggal mulai.',
                'tanggal_mulai.required_with' => 'Tanggal mulai dan selesai harus diisi berpasangan.',
                'tanggal_selesai.required_with' => 'Tanggal mulai dan selesai harus diisi berpasangan.',
            ]);

            $kebutuhan = [
                'penumpang' => (int) $data['penumpang'],
                'budget' => isset($data['budget']) ? (float) $data['budget'] : null,
                'transmisi' => $data['transmisi'] ?? null,
                'jenis' => $data['jenis'] ?? null,
                'tanggal_mulai' => $data['tanggal_mulai'] ?? null,
                'tanggal_selesai' => $data['tanggal_selesai'] ?? null,
            ];

            $hasil = $layanan->rekomendasi($kebutuhan);
        }

        return view('customer.rekomendasi.index', [
            'hasil' => $hasil,
            'kebutuhan' => $kebutuhan,
            'opsiTransmisi' => $opsiTransmisi,
            'opsiJenis' => $opsiJenis,
            'bobot' => RekomendasiLayanan::BOBOT,
        ]);
    }
}
