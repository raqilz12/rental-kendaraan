<?php

namespace App\Http\Controllers;

use App\Models\Geofence;
use App\Models\PelacakanGps;
use Illuminate\Http\Request;

class GeofenceController extends Controller
{
    /**
     * Daftar zona geofence (admin & petugas; petugas hanya melihat).
     */
    public function index()
    {
        $geofences = Geofence::query()
            ->withCount([
                'pelacakanGps as total_titik',
                'pelacakanGps as total_di_luar' => fn ($query) => $query
                    ->where('status_geofence', 'di_luar'),
            ])
            ->orderByDesc('aktif')
            ->orderBy('nama')
            ->paginate(10);

        return view('admin.geofence.index', compact('geofences'));
    }

    public function create()
    {
        // Pusat awal peta form: lokasi GPS terakhir yang tersimpan bila ada.
        // Bila belum ada, view memakai tampilan awal Indonesia tengah
        // hanya untuk posisi kamera peta, bukan data yang tersimpan.
        $lokasiTerakhir = PelacakanGps::query()
            ->latest('waktu_pelacakan')
            ->latest('id')
            ->first();

        return view('admin.geofence.create', compact('lokasiTerakhir'));
    }

    public function store(Request $request)
    {
        Geofence::create($this->validasi($request));

        return redirect()
            ->route('admin.geofence.index')
            ->with('success', 'Zona geofence berhasil ditambahkan.');
    }

    public function show(Geofence $geofence)
    {
        $geofence->loadCount([
            'pelacakanGps as total_titik',
            'pelacakanGps as total_di_dalam' => fn ($query) => $query
                ->where('status_geofence', 'di_dalam'),
            'pelacakanGps as total_di_luar' => fn ($query) => $query
                ->where('status_geofence', 'di_luar'),
        ]);

        $titikTerbaru = $geofence->pelacakanGps()
            ->with(['kendaraan', 'penyewaan.pelanggan'])
            ->latest('waktu_pelacakan')
            ->latest('id')
            ->limit(20)
            ->get();

        return view('admin.geofence.show', compact('geofence', 'titikTerbaru'));
    }

    public function edit(Geofence $geofence)
    {
        return view('admin.geofence.edit', compact('geofence'));
    }

    public function update(Request $request, Geofence $geofence)
    {
        $geofence->update($this->validasi($request));

        return redirect()
            ->route('admin.geofence.index')
            ->with('success', 'Zona geofence berhasil diperbarui.');
    }

    /**
     * Aktif/nonaktifkan zona tanpa menghapus riwayat evaluasinya.
     * Zona nonaktif tidak dipakai mengevaluasi titik GPS baru.
     */
    public function toggleAktif(Geofence $geofence)
    {
        $geofence->update(['aktif' => ! $geofence->aktif]);

        return back()->with(
            'success',
            $geofence->aktif
                ? 'Zona geofence diaktifkan.'
                : 'Zona geofence dinonaktifkan.'
        );
    }

    public function destroy(Geofence $geofence)
    {
        // Titik GPS lama tetap ada; geofence_id-nya menjadi null
        // (nullOnDelete), status dan jarak historisnya tidak berubah.
        $geofence->delete();

        return redirect()
            ->route('admin.geofence.index')
            ->with('success', 'Zona geofence berhasil dihapus.');
    }

    private function validasi(Request $request): array
    {
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            // Radius dibatasi 100 m s.d. 100 km: di bawah 100 m status
            // mudah berfluktuasi karena akurasi GPS smartphone, di atas
            // 100 km zona tidak lagi bermakna sebagai batas area rental.
            'radius_meter' => ['required', 'integer', 'min:100', 'max:100000'],
            'aktif' => ['nullable', 'boolean'],
            'keterangan' => ['nullable', 'string'],
        ]);

        $validated['aktif'] = $request->boolean('aktif');

        return $validated;
    }
}
