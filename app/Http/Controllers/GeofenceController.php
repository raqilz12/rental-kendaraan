<?php

namespace App\Http\Controllers;

use App\Models\Geofence;
use App\Models\PelacakanGps;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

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
        // Form lama / permintaan tanpa tipe dianggap lingkaran.
        $tipe = $request->input('tipe', 'lingkaran');

        // Poligon dikirim form sebagai JSON pada input tersembunyi;
        // terima juga bentuk array agar mudah diuji lewat HTTP.
        if (is_string($request->input('poligon'))) {
            $terdecode = json_decode($request->input('poligon'), true);
            $request->merge(['poligon' => is_array($terdecode) ? $terdecode : null]);
        }

        $aturan = [
            'nama' => ['required', 'string', 'max:255'],
            'tipe' => ['nullable', Rule::in(['lingkaran', 'poligon'])],
            // Pusat hanya diisi manual untuk lingkaran; untuk poligon
            // latitude/longitude dihitung server sebagai centroid.
            'latitude' => [
                Rule::requiredIf($tipe === 'lingkaran'),
                'nullable', 'numeric', 'between:-90,90',
            ],
            'longitude' => [
                Rule::requiredIf($tipe === 'lingkaran'),
                'nullable', 'numeric', 'between:-180,180',
            ],
            // Radius dibatasi 100 m s.d. 100 km dan hanya wajib
            // untuk zona lingkaran.
            'radius_meter' => [
                Rule::requiredIf($tipe === 'lingkaran'),
                'nullable', 'integer', 'min:100', 'max:100000',
            ],
            'aktif' => ['nullable', 'boolean'],
            'keterangan' => ['nullable', 'string'],
        ];

        if ($tipe === 'poligon') {
            $aturan['poligon'] = ['required', 'array', 'min:3'];
            $aturan['poligon.*.latitude'] = ['required', 'numeric', 'between:-90,90'];
            $aturan['poligon.*.longitude'] = ['required', 'numeric', 'between:-180,180'];
        }

        $validated = $request->validate($aturan, [
            'poligon.min' => 'Poligon geofence minimal terdiri dari 3 titik sudut.',
            'poligon.required' => 'Gambar poligon geofence pada peta terlebih dahulu.',
        ]);

        $validated['tipe'] = $tipe;
        $validated['aktif'] = $request->boolean('aktif');
        $validated['keterangan'] = $validated['keterangan'] ?? null;

        if ($tipe === 'poligon') {
            $titik = collect($validated['poligon'])
                ->map(fn (array $sudut) => [
                    'latitude' => round((float) $sudut['latitude'], 7),
                    'longitude' => round((float) $sudut['longitude'], 7),
                ])
                ->values()
                ->all();

            $validated['poligon'] = $titik;
            $validated['radius_meter'] = null;
            // Centroid sederhana (rata-rata titik sudut) sebagai
            // titik pusat zona untuk tampilan dan pencarian terdekat.
            $validated['latitude'] = round(collect($titik)->avg('latitude'), 7);
            $validated['longitude'] = round(collect($titik)->avg('longitude'), 7);
        } else {
            $validated['poligon'] = null;
        }

        return $validated;
    }
}
