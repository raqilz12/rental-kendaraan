<?php

namespace App\Http\Controllers;

use App\Models\PengaturanQris;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class PengaturanQrisController extends Controller
{
    // Halaman pengaturan QRIS merchant tetap (khusus admin,
    // ditegakkan grup route role:admin).
    public function edit()
    {
        $pengaturan = PengaturanQris::ambil()->load('diperbaruiOleh');

        return view('admin.pengaturan-qris.edit', compact('pengaturan'));
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'nama_merchant' => ['required', 'string', 'max:100'],
            'gambar_qris' => [
                'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:2048',
            ],
            'keterangan' => ['nullable', 'string', 'max:1000'],
        ], [
            'nama_merchant.required' => 'Nama merchant wajib diisi.',
            'gambar_qris.image' => 'Gambar QRIS harus berupa gambar.',
            'gambar_qris.mimes' => 'Gambar QRIS harus berformat JPG, PNG, atau WEBP.',
            'gambar_qris.max' => 'Gambar QRIS maksimal 2 MB.',
        ]);

        $pengaturan = PengaturanQris::ambil();

        $data = [
            'nama_merchant' => $validated['nama_merchant'],
            'keterangan' => $validated['keterangan'] ?? null,
            'diperbarui_oleh' => $request->user()->id,
        ];

        if ($request->hasFile('gambar_qris')) {
            $pathBaru = $request->file('gambar_qris')
                ->store('qris-merchant', 'public');

            // Hapus gambar lama setelah yang baru tersimpan.
            if ($pengaturan->gambar_qris) {
                Storage::disk('public')->delete($pengaturan->gambar_qris);
            }

            $data['gambar_qris'] = $pathBaru;
        }

        $pengaturan->update($data);

        return redirect()
            ->route('admin.pengaturan-qris.edit')
            ->with('success', 'Pengaturan QRIS merchant berhasil disimpan.');
    }
}
