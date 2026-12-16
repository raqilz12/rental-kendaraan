<?php

namespace App\Http\Controllers;

use App\Models\Pengembalian;
use App\Models\Penyewaan;
use App\Services\PengembalianLayanan;
use Illuminate\Http\Request;

class PengembalianController extends Controller
{
    public function __construct(private PengembalianLayanan $layanan) {}

    public function index(Request $request)
    {
        $pengembalian = Pengembalian::query()
            ->with(['penyewaan.pelanggan', 'penyewaan.kendaraan'])
            ->when($request->filled('q'), function ($query) use ($request) {
                $kata = $request->string('q')->toString();
                $query->where(function ($query) use ($kata) {
                    $query->where('kode_pengembalian', 'like', "%{$kata}%")
                        ->orWhereHas('penyewaan', function ($query) use ($kata) {
                            $query->where('kode_penyewaan', 'like', "%{$kata}%")
                                ->orWhereHas('pelanggan', function ($query) use ($kata) {
                                    $query->where('nama_lengkap', 'like', "%{$kata}%");
                                });
                        });
                });
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        // Kendaraan yang masih di luar: penyewaan berlangsung yang
        // belum dicatat pengembaliannya, yang terlambat tampil dulu.
        $belumKembali = Penyewaan::belumKembali()
            ->with(['pelanggan', 'kendaraan'])
            ->orderBy('tanggal_rencana_kembali')
            ->get();

        return view('admin.pengembalian.index', compact('pengembalian', 'belumKembali'));
    }

    public function create(Request $request)
    {
        $daftar = $this->layanan->daftarPenyewaanAktif();
        $terpilih = $request->integer('penyewaan_id') ?: null;

        return view('admin.pengembalian.create', [
            'daftarPenyewaan' => $daftar,
            'terpilih' => $terpilih,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'penyewaan_id' => ['required', 'exists:penyewaan,id'],
            'tanggal_pengembalian' => ['required', 'date'],
            'kondisi_sebelum' => ['nullable', 'string', 'max:255'],
            'kondisi_sesudah' => ['nullable', 'string', 'max:255'],
            'biaya_kerusakan' => ['nullable', 'numeric', 'min:0'],
            'catatan' => ['nullable', 'string'],
        ]);

        $pengembalian = $this->layanan->catat($validated);

        return redirect()
            ->route('admin.pengembalian.show', $pengembalian)
            ->with('success', 'Pengembalian '.$pengembalian->kode_pengembalian.' dicatat. Kendaraan kembali tersedia.');
    }

    public function show(Pengembalian $pengembalian)
    {
        $pengembalian->load(['penyewaan.pelanggan', 'penyewaan.kendaraan']);

        return view('admin.pengembalian.show', compact('pengembalian'));
    }
}
