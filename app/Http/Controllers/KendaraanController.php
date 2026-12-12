<?php

namespace App\Http\Controllers;

use App\Models\Kendaraan;
use Illuminate\Http\Request;

class KendaraanController extends Controller
{
    public function index(Request $request)
    {
        $kendaraan = Kendaraan::query()
            ->when($request->filled('q'), function ($query) use ($request) {
                $kata = $request->string('q')->toString();
                $query->where(function ($query) use ($kata) {
                    $query->where('kode_kendaraan', 'like', "%{$kata}%")
                        ->orWhere('nama_kendaraan', 'like', "%{$kata}%")
                        ->orWhere('merek', 'like', "%{$kata}%")
                        ->orWhere('nomor_polisi', 'like', "%{$kata}%");
                });
            })
            ->when($request->filled('jenis'), function ($query) use ($request) {
                $query->where('jenis_kendaraan', $request->string('jenis')->toString());
            })
            ->when($request->filled('status'), function ($query) use ($request) {
                $query->where('status', $request->string('status')->toString());
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('admin.kendaraan.index', compact('kendaraan'));
    }

    public function create()
    {
        return view('admin.kendaraan.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'kode_kendaraan' => 'required|unique:kendaraan,kode_kendaraan',
            'nama_kendaraan' => 'required|string|max:255',
            'jenis_kendaraan' => 'required|string|max:100',
            'merek' => 'required|string|max:100',
            'nomor_polisi' => 'required|unique:kendaraan,nomor_polisi',
            'tahun' => 'required|integer|min:1901|max:' . date('Y'),
            'transmisi' => 'nullable|string|max:50',
            'kapasitas_penumpang' => 'nullable|integer|min:1',
            'harga_sewa_harian' => 'required|numeric|min:0',
            'foto' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'deskripsi' => 'nullable|string',
            'status' => 'required|in:tersedia,disewa,perawatan',
        ]);

        if ($request->hasFile('foto')) {
            $validated['foto'] = $request->file('foto')
                ->store('kendaraan', 'public');
        }

        Kendaraan::create($validated);

        return redirect()
            ->route('admin.kendaraan.index')
            ->with('success', 'Data kendaraan berhasil ditambahkan.');
    }

    public function show(Kendaraan $kendaraan)
    {
        $kendaraan->loadCount('penyewaan');

        return view('admin.kendaraan.show', compact('kendaraan'));
    }

    public function edit(Kendaraan $kendaraan)
    {
        return view('admin.kendaraan.edit', compact('kendaraan'));
    }

    public function update(Request $request, Kendaraan $kendaraan)
    {
        $validated = $request->validate([
            'kode_kendaraan' => 'required|unique:kendaraan,kode_kendaraan,' . $kendaraan->id,
            'nama_kendaraan' => 'required|string|max:255',
            'jenis_kendaraan' => 'required|string|max:100',
            'merek' => 'required|string|max:100',
            'nomor_polisi' => 'required|unique:kendaraan,nomor_polisi,' . $kendaraan->id,
            'tahun' => 'required|integer|min:1901|max:' . date('Y'),
            'transmisi' => 'nullable|string|max:50',
            'kapasitas_penumpang' => 'nullable|integer|min:1',
            'harga_sewa_harian' => 'required|numeric|min:0',
            'foto' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'deskripsi' => 'nullable|string',
            'status' => 'required|in:tersedia,disewa,perawatan',
        ]);

        if ($request->hasFile('foto')) {
            if ($kendaraan->foto) {
                \Illuminate\Support\Facades\Storage::disk('public')
                    ->delete($kendaraan->foto);
            }

            $validated['foto'] = $request->file('foto')
                ->store('kendaraan', 'public');
        }

        $kendaraan->update($validated);

        return redirect()
            ->route('admin.kendaraan.index')
            ->with('success', 'Data kendaraan berhasil diperbarui.');
    }

    public function destroy(Kendaraan $kendaraan)
    {
        if ($kendaraan->penyewaan()->exists()) {
            return back()->with(
                'error',
                'Kendaraan tidak dapat dihapus karena sudah memiliki riwayat penyewaan.'
            );
        }

        if ($kendaraan->foto) {
            \Illuminate\Support\Facades\Storage::disk('public')
                ->delete($kendaraan->foto);
        }

        $kendaraan->delete();

        return redirect()
            ->route('admin.kendaraan.index')
            ->with('success', 'Data kendaraan berhasil dihapus.');
    }
}
