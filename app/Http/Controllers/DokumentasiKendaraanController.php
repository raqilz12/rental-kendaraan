<?php

namespace App\Http\Controllers;

use App\Models\DokumentasiKendaraan;
use App\Models\Penyewaan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class DokumentasiKendaraanController extends Controller
{
    /**
     * Foto utama yang wajib diunggah saat dokumentasi dibuat.
     * foto_tambahan bersifat opsional (mis. foto kerusakan).
     */
    private const FOTO_UTAMA = [
        'foto_depan',
        'foto_belakang',
        'foto_samping_kanan',
        'foto_samping_kiri',
        'foto_interior',
    ];

    private const SEMUA_FOTO = [
        'foto_depan',
        'foto_belakang',
        'foto_samping_kanan',
        'foto_samping_kiri',
        'foto_interior',
        'foto_tambahan',
    ];

    public function index(Penyewaan $penyewaan)
    {
        $penyewaan->load([
            'pelanggan',
            'kendaraan',
            'dokumentasiKendaraan.petugas',
        ]);

        return view('admin.dokumentasi.index', [
            'penyewaan' => $penyewaan,
            'sebelum' => $penyewaan->dokumentasiKendaraan->firstWhere('jenis', 'sebelum'),
            'sesudah' => $penyewaan->dokumentasiKendaraan->firstWhere('jenis', 'sesudah'),
        ]);
    }

    public function create(Request $request, Penyewaan $penyewaan)
    {
        $jenis = $request->string('jenis', 'sebelum')->toString();

        if (! in_array($jenis, ['sebelum', 'sesudah'], true)) {
            return redirect()
                ->route('admin.penyewaan.dokumentasi.index', $penyewaan)
                ->with('error', 'Jenis dokumentasi tidak dikenal.');
        }

        if ($penyewaan->dokumentasiKendaraan()->where('jenis', $jenis)->exists()) {
            return redirect()
                ->route('admin.penyewaan.dokumentasi.index', $penyewaan)
                ->with('error', 'Dokumentasi '.$jenis.' penyewaan sudah ada. Gunakan tombol Ubah.');
        }

        if (! $this->jenisDiizinkan($penyewaan, $jenis)) {
            return redirect()
                ->route('admin.penyewaan.dokumentasi.index', $penyewaan)
                ->with('error', $this->pesanStatusTidakSesuai($jenis));
        }

        $penyewaan->load(['pelanggan', 'kendaraan']);

        return view('admin.dokumentasi.create', compact('penyewaan', 'jenis'));
    }

    public function store(Request $request, Penyewaan $penyewaan)
    {
        $validated = $request->validate($this->aturanValidasi(wajibFotoUtama: true), $this->pesanValidasi());

        $jenis = $validated['jenis'];

        if (! $this->jenisDiizinkan($penyewaan, $jenis)) {
            throw ValidationException::withMessages([
                'jenis' => $this->pesanStatusTidakSesuai($jenis),
            ]);
        }

        if ($penyewaan->dokumentasiKendaraan()->where('jenis', $jenis)->exists()) {
            throw ValidationException::withMessages([
                'jenis' => 'Dokumentasi '.$jenis.' penyewaan sudah ada. Gunakan tombol Ubah untuk memperbaruinya.',
            ]);
        }

        $tersimpan = [];

        try {
            $dokumentasi = DB::transaction(function () use ($request, $penyewaan, $validated, $jenis, &$tersimpan) {
                $data = [
                    'penyewaan_id' => $penyewaan->id,
                    // Kendaraan selalu diambil dari penyewaan di server,
                    // tidak pernah dari input pengguna.
                    'kendaraan_id' => $penyewaan->kendaraan_id,
                    'petugas_id' => $request->user()->id,
                    'jenis' => $jenis,
                    'catatan' => $validated['catatan'] ?? null,
                    'waktu_dokumentasi' => now(),
                ];

                foreach (self::SEMUA_FOTO as $kolom) {
                    if ($request->hasFile($kolom)) {
                        $data[$kolom] = $request->file($kolom)->store(
                            'dokumentasi-kendaraan/'.$penyewaan->id.'/'.$jenis,
                            'privat'
                        );
                        $tersimpan[] = $data[$kolom];
                    }
                }

                return DokumentasiKendaraan::create($data);
            });
        } catch (\Throwable $e) {
            $this->hapusBerkas($tersimpan);

            throw $e;
        }

        return redirect()
            ->route('admin.penyewaan.dokumentasi.index', $penyewaan)
            ->with('success', 'Dokumentasi kondisi '.$dokumentasi->jenis.' penyewaan berhasil disimpan.');
    }

    public function show(DokumentasiKendaraan $dokumentasi)
    {
        $dokumentasi->load(['penyewaan.pelanggan', 'kendaraan', 'petugas']);

        return view('admin.dokumentasi.show', compact('dokumentasi'));
    }

    public function edit(DokumentasiKendaraan $dokumentasi)
    {
        $dokumentasi->load(['penyewaan.pelanggan', 'kendaraan', 'petugas']);

        return view('admin.dokumentasi.edit', [
            'penyewaan' => $dokumentasi->penyewaan,
            'dokumentasi' => $dokumentasi,
            'jenis' => $dokumentasi->jenis,
        ]);
    }

    public function update(Request $request, DokumentasiKendaraan $dokumentasi)
    {
        $validated = $request->validate($this->aturanValidasi(wajibFotoUtama: false), $this->pesanValidasi());

        $data = [
            'catatan' => $validated['catatan'] ?? null,
            // Pemeriksa dan waktu terakhir yang memperbarui dokumentasi.
            'petugas_id' => $request->user()->id,
            'waktu_dokumentasi' => now(),
        ];

        $fileLama = [];
        $tersimpan = [];

        try {
            foreach (self::SEMUA_FOTO as $kolom) {
                if ($request->hasFile($kolom)) {
                    $data[$kolom] = $request->file($kolom)->store(
                        'dokumentasi-kendaraan/'.$dokumentasi->penyewaan_id.'/'.$dokumentasi->jenis,
                        'privat'
                    );
                    $tersimpan[] = $data[$kolom];

                    if ($dokumentasi->{$kolom}) {
                        $fileLama[] = $dokumentasi->{$kolom};
                    }
                }
            }

            $dokumentasi->update($data);
        } catch (\Throwable $e) {
            $this->hapusBerkas($tersimpan);

            throw $e;
        }

        // File lama baru dihapus setelah data baru berhasil disimpan.
        $this->hapusBerkas($fileLama);

        return redirect()
            ->route('admin.penyewaan.dokumentasi.index', $dokumentasi->penyewaan_id)
            ->with('success', 'Dokumentasi kondisi '.$dokumentasi->jenis.' penyewaan berhasil diperbarui.');
    }

    public function destroy(DokumentasiKendaraan $dokumentasi)
    {
        $penyewaanId = $dokumentasi->penyewaan_id;
        $jenis = $dokumentasi->jenis;

        $file = collect(self::SEMUA_FOTO)
            ->map(fn (string $kolom) => $dokumentasi->{$kolom})
            ->filter()
            ->all();

        $dokumentasi->delete();

        $this->hapusBerkas($file);

        return redirect()
            ->route('admin.penyewaan.dokumentasi.index', $penyewaanId)
            ->with('success', 'Dokumentasi kondisi '.$jenis.' penyewaan berhasil dihapus.');
    }

    /**
     * Foto dokumentasi kini di disk privat; file lama sebelum
     * migrasi file privat mungkin masih di disk public.
     *
     * @param  string|array<int, string>  $path
     */
    private function hapusBerkas(string|array $path): void
    {
        Storage::disk('privat')->delete($path);
        Storage::disk('public')->delete($path);
    }

    private function jenisDiizinkan(Penyewaan $penyewaan, string $jenis): bool
    {
        return match ($jenis) {
            // Sebelum penyerahan: idealnya saat dikonfirmasi. Berlangsung
            // tetap diizinkan agar dokumentasi yang terlambat dibuat saat
            // penyerahan masih bisa dicatat (waktunya menunjukkan itu).
            'sebelum' => in_array($penyewaan->status, ['dikonfirmasi', 'berlangsung'], true),
            'sesudah' => in_array($penyewaan->status, ['berlangsung', 'selesai'], true),
            default => false,
        };
    }

    private function pesanStatusTidakSesuai(string $jenis): string
    {
        return $jenis === 'sebelum'
            ? 'Dokumentasi sebelum penyewaan hanya dapat dibuat untuk penyewaan berstatus dikonfirmasi atau berlangsung.'
            : 'Dokumentasi sesudah penyewaan hanya dapat dibuat untuk penyewaan berstatus berlangsung atau selesai.';
    }

    private function aturanValidasi(bool $wajibFotoUtama): array
    {
        $aturanFoto = ['image', 'mimes:jpg,jpeg,png,webp', 'max:2048'];

        $aturan = [
            'jenis' => ['required', Rule::in(['sebelum', 'sesudah'])],
            'catatan' => ['nullable', 'string'],
        ];

        foreach (self::FOTO_UTAMA as $kolom) {
            $aturan[$kolom] = array_merge(
                [$wajibFotoUtama ? 'required' : 'nullable'],
                $aturanFoto
            );
        }

        $aturan['foto_tambahan'] = array_merge(['nullable'], $aturanFoto);

        return $aturan;
    }

    private function pesanValidasi(): array
    {
        return [
            'jenis.required' => 'Jenis dokumentasi wajib dipilih.',
            'jenis.in' => 'Jenis dokumentasi harus sebelum atau sesudah penyewaan.',
            '*.required' => 'Foto :attribute wajib diunggah.',
            '*.image' => 'File :attribute harus berupa gambar.',
            '*.mimes' => 'Foto :attribute harus berformat JPG, JPEG, PNG, atau WebP.',
            '*.max' => 'Ukuran foto :attribute maksimal 2 MB.',
        ];
    }
}
