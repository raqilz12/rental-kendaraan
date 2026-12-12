<?php

namespace App\Http\Controllers;

use App\Models\Kendaraan;
use App\Models\Pelanggan;
use App\Models\Penyewaan;
use App\Services\PenyewaanLayanan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PenyewaanController extends Controller
{
    public function __construct(private PenyewaanLayanan $layanan) {}

    public function index(Request $request)
    {
        $penyewaan = Penyewaan::query()
            ->with(['pelanggan', 'kendaraan'])
            ->when($request->filled('q'), function ($query) use ($request) {
                $kata = $request->string('q')->toString();
                $query->where(function ($query) use ($kata) {
                    $query->where('kode_penyewaan', 'like', "%{$kata}%")
                        ->orWhereHas('pelanggan', function ($query) use ($kata) {
                            $query->where('nama_lengkap', 'like', "%{$kata}%")
                                ->orWhere('kode_pelanggan', 'like', "%{$kata}%");
                        })
                        ->orWhereHas('kendaraan', function ($query) use ($kata) {
                            $query->where('nama_kendaraan', 'like', "%{$kata}%")
                                ->orWhere('nomor_polisi', 'like', "%{$kata}%");
                        });
                });
            })
            ->when($request->filled('status'), function ($query) use ($request) {
                $query->where('status', $request->string('status')->toString());
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('admin.penyewaan.index', compact('penyewaan'));
    }

    public function create()
    {
        return view('admin.penyewaan.create', [
            'pelanggan' => $this->daftarPelanggan(),
            'kendaraan' => $this->daftarKendaraan(),
            'penyewaan' => null,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $this->validasi($request);
        $penyewaan = $this->layanan->buat($validated);

        return redirect()
            ->route('admin.penyewaan.show', $penyewaan)
            ->with('success', 'Penyewaan '.$penyewaan->kode_penyewaan.' berhasil dibuat. Total dihitung di server.');
    }

    public function show(Penyewaan $penyewaan)
    {
        $penyewaan->load([
            'pelanggan',
            'kendaraan',
            'pembayaran' => fn ($query) => $query->latest(),
            'pengembalian',
        ]);

        return view('admin.penyewaan.show', compact('penyewaan'));
    }

    public function edit(Penyewaan $penyewaan)
    {
        if ($penyewaan->status !== 'menunggu') {
            return redirect()
                ->route('admin.penyewaan.show', $penyewaan)
                ->with('error', 'Hanya penyewaan menunggu yang dapat diubah.');
        }

        return view('admin.penyewaan.edit', [
            'pelanggan' => $this->daftarPelanggan(),
            'kendaraan' => $this->daftarKendaraan($penyewaan->kendaraan_id),
            'penyewaan' => $penyewaan,
        ]);
    }

    public function update(Request $request, Penyewaan $penyewaan)
    {
        $validated = $this->validasi($request);
        $this->layanan->perbarui($penyewaan, $validated);

        return redirect()
            ->route('admin.penyewaan.show', $penyewaan)
            ->with('success', 'Data penyewaan berhasil diperbarui. Durasi dan total dihitung ulang.');
    }

    public function destroy(Penyewaan $penyewaan)
    {
        $this->layanan->hapus($penyewaan);

        return redirect()
            ->route('admin.penyewaan.index')
            ->with('success', 'Data penyewaan berhasil dihapus.');
    }

    public function konfirmasi(Penyewaan $penyewaan)
    {
        $this->layanan->ubahStatus($penyewaan, 'konfirmasi');

        return back()->with('success', 'Penyewaan dikonfirmasi.');
    }

    public function mulai(Penyewaan $penyewaan)
    {
        $this->layanan->ubahStatus($penyewaan, 'mulai');

        return back()->with('success', 'Penyewaan dimulai. Status kendaraan menjadi disewa.');
    }

    public function batal(Penyewaan $penyewaan)
    {
        $this->layanan->ubahStatus($penyewaan, 'batal');

        return back()->with('success', 'Penyewaan dibatalkan.');
    }

    public function hitung(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'kendaraan_id' => ['required', 'exists:kendaraan,id'],
            'tanggal_sewa' => ['required', 'date'],
            'tanggal_rencana_kembali' => ['required', 'date', 'after:tanggal_sewa'],
        ]);

        $kendaraan = Kendaraan::findOrFail($validated['kendaraan_id']);
        $hasil = $this->layanan->hitung(
            $kendaraan,
            $validated['tanggal_sewa'],
            $validated['tanggal_rencana_kembali']
        );

        return response()->json($hasil);
    }

    private function validasi(Request $request): array
    {
        return $request->validate([
            'pelanggan_id' => ['required', Rule::exists('pelanggan', 'id')->where('status', 'aktif')],
            'kendaraan_id' => ['required', 'exists:kendaraan,id'],
            'tanggal_sewa' => ['required', 'date'],
            'tanggal_rencana_kembali' => ['required', 'date', 'after:tanggal_sewa'],
            'catatan' => ['nullable', 'string'],
        ], [
            'pelanggan_id.exists' => 'Pilih pelanggan yang masih aktif.',
            'tanggal_rencana_kembali.after' => 'Tanggal rencana kembali harus setelah tanggal sewa.',
        ]);
    }

    private function daftarPelanggan()
    {
        return Pelanggan::query()
            ->where('status', 'aktif')
            ->orderBy('nama_lengkap')
            ->get();
    }

    private function daftarKendaraan(?int $sertakanId = null)
    {
        return Kendaraan::query()
            ->where(function ($query) use ($sertakanId) {
                $query->where('status', '!=', 'perawatan');

                if ($sertakanId) {
                    $query->orWhere('id', $sertakanId);
                }
            })
            ->orderBy('nama_kendaraan')
            ->get();
    }
}
