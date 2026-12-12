<?php

namespace App\Http\Controllers;

use App\Models\ChecklistSerahTerima;
use App\Models\Penyewaan;
use App\Services\FilePrivatLayanan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Checklist serah terima kendaraan (admin & petugas), melengkapi
 * dokumentasi foto kondisi. Aturan status sama dengan dokumentasi:
 * 'sebelum' untuk penyewaan dikonfirmasi/berlangsung, 'sesudah'
 * untuk berlangsung/selesai, satu checklist per jenis.
 *
 * Gambar tanda tangan disimpan di disk privat dan hanya dibuka
 * lewat route FilePrivatController.
 */
class ChecklistSerahTerimaController extends Controller
{
    public function __construct(private FilePrivatLayanan $filePrivat) {}

    public function index(Penyewaan $penyewaan)
    {
        $penyewaan->load(['pelanggan', 'kendaraan']);

        $checklist = ChecklistSerahTerima::with('petugas')
            ->where('penyewaan_id', $penyewaan->id)
            ->get();

        $sebelum = $checklist->firstWhere('jenis', 'sebelum');
        $sesudah = $checklist->firstWhere('jenis', 'sesudah');

        $selisihOdometer = ($sebelum?->odometer_km !== null && $sesudah?->odometer_km !== null)
            ? $sesudah->odometer_km - $sebelum->odometer_km
            : null;

        return view('admin.checklist.index', compact(
            'penyewaan', 'sebelum', 'sesudah', 'selisihOdometer'
        ));
    }

    public function create(Request $request, Penyewaan $penyewaan)
    {
        $jenis = $request->string('jenis', 'sebelum')->toString();

        if (! in_array($jenis, ['sebelum', 'sesudah'], true)) {
            return redirect()
                ->route('admin.penyewaan.checklist.index', $penyewaan)
                ->with('error', 'Jenis checklist tidak dikenal.');
        }

        if ($this->sudahAda($penyewaan, $jenis)) {
            return redirect()
                ->route('admin.penyewaan.checklist.index', $penyewaan)
                ->with('error', 'Checklist '.$jenis.' penyewaan sudah ada. Gunakan tombol Ubah.');
        }

        if (! $this->jenisDiizinkan($penyewaan, $jenis)) {
            return redirect()
                ->route('admin.penyewaan.checklist.index', $penyewaan)
                ->with('error', $this->pesanStatusTidakSesuai($jenis));
        }

        $penyewaan->load(['pelanggan', 'kendaraan']);

        return view('admin.checklist.create', compact('penyewaan', 'jenis'));
    }

    public function store(Request $request, Penyewaan $penyewaan)
    {
        $validated = $request->validate($this->aturanValidasi(buatBaru: true), $this->pesanValidasi());

        $jenis = $validated['jenis'];

        if (! $this->jenisDiizinkan($penyewaan, $jenis)) {
            throw ValidationException::withMessages([
                'jenis' => $this->pesanStatusTidakSesuai($jenis),
            ]);
        }

        if ($this->sudahAda($penyewaan, $jenis)) {
            throw ValidationException::withMessages([
                'jenis' => 'Checklist '.$jenis.' penyewaan sudah ada. Gunakan tombol Ubah untuk memperbaruinya.',
            ]);
        }

        $tersimpan = null;

        try {
            $checklist = DB::transaction(function () use ($request, $penyewaan, $validated, $jenis, &$tersimpan) {
                $data = $this->dataChecklist($request, $validated);
                $data['penyewaan_id'] = $penyewaan->id;
                // Kendaraan selalu dari penyewaan di server.
                $data['kendaraan_id'] = $penyewaan->kendaraan_id;
                $data['petugas_id'] = $request->user()->id;
                $data['jenis'] = $jenis;

                if ($request->hasFile('tanda_tangan')) {
                    $data['tanda_tangan'] = $request->file('tanda_tangan')->store(
                        'checklist-serah-terima/'.$penyewaan->id.'/'.$jenis,
                        'privat'
                    );
                    $tersimpan = $data['tanda_tangan'];
                }

                return ChecklistSerahTerima::create($data);
            });
        } catch (\Throwable $e) {
            $this->filePrivat->hapus($tersimpan);

            throw $e;
        }

        return redirect()
            ->route('admin.penyewaan.checklist.index', $penyewaan)
            ->with('success', 'Checklist serah terima '.$checklist->jenis.' penyewaan berhasil disimpan.');
    }

    public function edit(ChecklistSerahTerima $checklist)
    {
        $checklist->load(['penyewaan.pelanggan', 'kendaraan', 'petugas']);

        return view('admin.checklist.edit', [
            'penyewaan' => $checklist->penyewaan,
            'checklist' => $checklist,
            'jenis' => $checklist->jenis,
        ]);
    }

    public function update(Request $request, ChecklistSerahTerima $checklist)
    {
        $validated = $request->validate($this->aturanValidasi(buatBaru: false), $this->pesanValidasi());

        $data = $this->dataChecklist($request, $validated);
        // Petugas terakhir yang memperbarui checklist.
        $data['petugas_id'] = $request->user()->id;

        $fileLama = null;
        $tersimpan = null;

        try {
            if ($request->hasFile('tanda_tangan')) {
                $data['tanda_tangan'] = $request->file('tanda_tangan')->store(
                    'checklist-serah-terima/'.$checklist->penyewaan_id.'/'.$checklist->jenis,
                    'privat'
                );
                $tersimpan = $data['tanda_tangan'];
                $fileLama = $checklist->tanda_tangan;
            }

            $checklist->update($data);
        } catch (\Throwable $e) {
            $this->filePrivat->hapus($tersimpan);

            throw $e;
        }

        // Tanda tangan lama dihapus (privat + public) setelah
        // data baru berhasil disimpan.
        $this->filePrivat->hapus($fileLama);

        return redirect()
            ->route('admin.penyewaan.checklist.index', $checklist->penyewaan_id)
            ->with('success', 'Checklist serah terima '.$checklist->jenis.' penyewaan berhasil diperbarui.');
    }

    public function destroy(ChecklistSerahTerima $checklist)
    {
        $penyewaanId = $checklist->penyewaan_id;
        $jenis = $checklist->jenis;
        $tandaTangan = $checklist->tanda_tangan;

        $checklist->delete();

        $this->filePrivat->hapus($tandaTangan);

        return redirect()
            ->route('admin.penyewaan.checklist.index', $penyewaanId)
            ->with('success', 'Checklist serah terima '.$jenis.' penyewaan berhasil dihapus.');
    }

    private function sudahAda(Penyewaan $penyewaan, string $jenis): bool
    {
        return ChecklistSerahTerima::where('penyewaan_id', $penyewaan->id)
            ->where('jenis', $jenis)
            ->exists();
    }

    private function jenisDiizinkan(Penyewaan $penyewaan, string $jenis): bool
    {
        return match ($jenis) {
            'sebelum' => in_array($penyewaan->status, ['dikonfirmasi', 'berlangsung'], true),
            'sesudah' => in_array($penyewaan->status, ['berlangsung', 'selesai'], true),
            default => false,
        };
    }

    private function pesanStatusTidakSesuai(string $jenis): string
    {
        return $jenis === 'sebelum'
            ? 'Checklist sebelum penyewaan hanya dapat dibuat untuk penyewaan berstatus dikonfirmasi atau berlangsung.'
            : 'Checklist sesudah penyewaan hanya dapat dibuat untuk penyewaan berstatus berlangsung atau selesai.';
    }

    /**
     * Susun data checklist dari input tervalidasi. Kelengkapan
     * dinormalkan menjadi semua item boolean agar perbandingan
     * sebelum/sesudah konsisten.
     */
    private function dataChecklist(Request $request, array $validated): array
    {
        $kelengkapan = [];
        foreach (array_keys(ChecklistSerahTerima::KELENGKAPAN) as $item) {
            $kelengkapan[$item] = $request->boolean('kelengkapan.'.$item);
        }

        $data = [
            'odometer_km' => $validated['odometer_km'] ?? null,
            'bahan_bakar' => $validated['bahan_bakar'] ?? null,
            'kelengkapan' => $kelengkapan,
            'catatan' => $validated['catatan'] ?? null,
            'nama_penerima' => $validated['nama_penerima'] ?? null,
            'waktu_serah_terima' => $validated['waktu_serah_terima'] ?? now(),
        ];

        foreach (array_keys(ChecklistSerahTerima::FIELD_KONDISI) as $field) {
            $data[$field] = $validated[$field] ?? null;
        }

        return $data;
    }

    private function aturanValidasi(bool $buatBaru): array
    {
        $aturan = [
            'odometer_km' => ['nullable', 'integer', 'min:0', 'max:9999999'],
            'bahan_bakar' => ['nullable', Rule::in(array_keys(ChecklistSerahTerima::BAHAN_BAKAR))],
            'kelengkapan' => ['nullable', 'array'],
            'kelengkapan.*' => ['boolean'],
            'catatan' => ['nullable', 'string', 'max:2000'],
            'nama_penerima' => ['nullable', 'string', 'max:100'],
            'tanda_tangan' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'waktu_serah_terima' => ['nullable', 'date'],
        ];

        if ($buatBaru) {
            $aturan['jenis'] = ['required', Rule::in(['sebelum', 'sesudah'])];
        }

        foreach (array_keys(ChecklistSerahTerima::FIELD_KONDISI) as $field) {
            $aturan[$field] = ['nullable', Rule::in(array_keys(ChecklistSerahTerima::KONDISI))];
        }

        return $aturan;
    }

    private function pesanValidasi(): array
    {
        return [
            'jenis.required' => 'Jenis checklist wajib dipilih.',
            'jenis.in' => 'Jenis checklist harus sebelum atau sesudah penyewaan.',
            'odometer_km.integer' => 'Odometer harus berupa angka kilometer.',
            'odometer_km.min' => 'Odometer tidak boleh negatif.',
            'bahan_bakar.in' => 'Level bahan bakar tidak dikenal.',
            '*.in' => 'Pilihan :attribute tidak dikenal.',
            'tanda_tangan.image' => 'Tanda tangan harus berupa gambar.',
            'tanda_tangan.mimes' => 'Tanda tangan harus berformat JPG, JPEG, PNG, atau WebP.',
            'tanda_tangan.max' => 'Ukuran gambar tanda tangan maksimal 2 MB.',
            'waktu_serah_terima.date' => 'Waktu serah terima tidak valid.',
        ];
    }
}
