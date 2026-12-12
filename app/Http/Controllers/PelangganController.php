<?php

namespace App\Http\Controllers;

use App\Models\Pelanggan;
use Illuminate\Http\Request;

class PelangganController extends Controller
{
    public function index(Request $request)
    {
        $pelanggan = Pelanggan::query()
            ->when($request->filled('q'), function ($query) use ($request) {
                $kata = $request->string('q')->toString();
                $query->where(function ($query) use ($kata) {
                    $query->where('kode_pelanggan', 'like', "%{$kata}%")
                        ->orWhere('nama_lengkap', 'like', "%{$kata}%")
                        ->orWhere('nik', 'like', "%{$kata}%")
                        ->orWhere('nomor_hp', 'like', "%{$kata}%")
                        ->orWhere('email', 'like', "%{$kata}%");
                });
            })
            ->when($request->filled('status'), function ($query) use ($request) {
                $query->where('status', $request->string('status')->toString());
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('admin.pelanggan.index', compact('pelanggan'));
    }

    public function create()
    {
        $urutan = (int) Pelanggan::max('id') + 1;
        $kodeSaran = 'PLG-'.str_pad((string) $urutan, 4, '0', STR_PAD_LEFT);

        return view('admin.pelanggan.create', compact('kodeSaran'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'kode_pelanggan' => 'required|unique:pelanggan,kode_pelanggan',
            'nama_lengkap' => 'required|string|max:255',
            'nik' => ['required', 'regex:/^[0-9]{16}$/', 'unique:pelanggan,nik'],
            'jenis_kelamin' => 'nullable|in:Laki-laki,Perempuan',
            'nomor_hp' => ['required', 'regex:/^08[0-9]{8,12}$/'],
            'email' => 'nullable|email|unique:pelanggan,email',
            'alamat' => 'required|string',
            'nomor_sim' => 'nullable|string|max:30',
            'tanggal_lahir' => 'nullable|date|before:today',
            'status' => 'required|in:aktif,nonaktif',
        ], $this->pesanValidasi());

        Pelanggan::create($validated);

        return redirect()
            ->route('admin.pelanggan.index')
            ->with('success', 'Data pelanggan berhasil ditambahkan.');
    }

    public function show(Pelanggan $pelanggan)
    {
        $pelanggan->loadCount('penyewaan');

        return view('admin.pelanggan.show', compact('pelanggan'));
    }

    public function edit(Pelanggan $pelanggan)
    {
        return view('admin.pelanggan.edit', compact('pelanggan'));
    }

    public function update(Request $request, Pelanggan $pelanggan)
    {
        $validated = $request->validate([
            'kode_pelanggan' => 'required|unique:pelanggan,kode_pelanggan,' . $pelanggan->id,
            'nama_lengkap' => 'required|string|max:255',
            'nik' => ['required', 'regex:/^[0-9]{16}$/', 'unique:pelanggan,nik,'.$pelanggan->id],
            'jenis_kelamin' => 'nullable|in:Laki-laki,Perempuan',
            'nomor_hp' => ['required', 'regex:/^08[0-9]{8,12}$/'],
            'email' => 'nullable|email|unique:pelanggan,email,'.$pelanggan->id,
            'alamat' => 'required|string',
            'nomor_sim' => 'nullable|string|max:30',
            'tanggal_lahir' => 'nullable|date|before:today',
            'status' => 'required|in:aktif,nonaktif',
        ], $this->pesanValidasi());

        $pelanggan->update($validated);

        return redirect()
            ->route('admin.pelanggan.index')
            ->with('success', 'Data pelanggan berhasil diperbarui.');
    }

    public function destroy(Pelanggan $pelanggan)
    {
        if ($pelanggan->penyewaan()->exists()) {
            return back()->with(
                'error',
                'Pelanggan tidak dapat dihapus karena memiliki riwayat penyewaan.'
            );
        }

        $pelanggan->delete();

        return redirect()
            ->route('admin.pelanggan.index')
            ->with('success', 'Data pelanggan berhasil dihapus.');
    }

    private function pesanValidasi(): array
    {
        return [
            'nik.regex' => 'NIK harus terdiri dari 16 digit angka.',
            'nomor_hp.regex' => 'Nomor HP harus diawali 08 dan berisi 10 sampai 14 digit.',
            'tanggal_lahir.before' => 'Tanggal lahir harus sebelum hari ini.',
        ];
    }
}
