<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PetugasController extends Controller
{
    /**
     * Daftar akun petugas (khusus admin; route dibatasi role:admin).
     * Hanya user role petugas yang ditampilkan.
     */
    public function index(Request $request)
    {
        $pencarian = trim((string) $request->query('q', ''));

        $daftarPetugas = User::query()
            ->where('role', 'petugas')
            ->when($pencarian !== '', function ($query) use ($pencarian) {
                $query->where(function ($query) use ($pencarian) {
                    $query->where('name', 'like', '%'.$pencarian.'%')
                        ->orWhere('email', 'like', '%'.$pencarian.'%');
                });
            })
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        return view('admin.petugas.index', compact('daftarPetugas', 'pencarian'));
    }

    public function create()
    {
        return view('admin.petugas.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], $this->pesanValidasi());

        // Role dipaksa petugas di server; input role dari form
        // (bila ada yang mengirim) tidak pernah dipakai.
        // Password cukup diisi apa adanya: cast 'hashed' pada model
        // User yang meng-hash, jadi jangan Hash::make lagi (dobel-hash).
        User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => $validated['password'],
            'role' => 'petugas',
        ]);

        return redirect()
            ->route('admin.petugas.index')
            ->with('success', 'Akun petugas berhasil ditambahkan.');
    }

    public function show(User $petugas)
    {
        $this->pastikanPetugas($petugas);

        return view('admin.petugas.show', compact('petugas'));
    }

    public function edit(User $petugas)
    {
        $this->pastikanPetugas($petugas);

        return view('admin.petugas.edit', compact('petugas'));
    }

    public function update(Request $request, User $petugas)
    {
        $this->pastikanPetugas($petugas);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required', 'string', 'email', 'max:255',
                Rule::unique('users', 'email')->ignore($petugas->id),
            ],
            // Password opsional: kosong berarti tidak berubah.
            // Bila diisi, konfirmasi wajib dan harus sama (confirmed).
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
        ], $this->pesanValidasi());

        $data = [
            'name' => $validated['name'],
            'email' => $validated['email'],
        ];

        if (! empty($validated['password'])) {
            $data['password'] = $validated['password'];
        }

        // Role tidak pernah diubah lewat form ini.
        $petugas->update($data);

        return redirect()
            ->route('admin.petugas.index')
            ->with('success', 'Akun petugas berhasil diperbarui.');
    }

    public function destroy(Request $request, User $petugas)
    {
        // User non-petugas (termasuk admin yang sedang login, sehingga
        // admin tidak bisa menghapus dirinya sendiri lewat sini) -> 404.
        $this->pastikanPetugas($petugas);
        abort_if($petugas->id === $request->user()->id, 404);

        // Relasi yang menunjuk user ini memakai nullOnDelete
        // (pelanggan.user_id, dokumentasi_kendaraan.petugas_id),
        // jadi riwayat operasional tidak ikut terhapus.
        $petugas->delete();

        return redirect()
            ->route('admin.petugas.index')
            ->with('success', 'Akun petugas berhasil dihapus.');
    }

    /**
     * Route ini hanya untuk akun petugas. Admin/customer yang
     * diakses lewat URL petugas dianggap tidak ditemukan (404),
     * bukan sekadar ditolak, agar tidak membocorkan keberadaan akun.
     */
    private function pastikanPetugas(User $petugas): void
    {
        abort_if($petugas->role !== 'petugas', 404);
    }

    private function pesanValidasi(): array
    {
        return [
            'name.required' => 'Nama petugas wajib diisi.',
            'name.max' => 'Nama petugas maksimal 255 karakter.',
            'email.required' => 'Email petugas wajib diisi.',
            'email.email' => 'Format email petugas tidak valid.',
            'email.max' => 'Email petugas maksimal 255 karakter.',
            'email.unique' => 'Email tersebut sudah digunakan akun lain.',
            'password.required' => 'Password wajib diisi.',
            'password.min' => 'Password minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak sama dengan password.',
        ];
    }
}
