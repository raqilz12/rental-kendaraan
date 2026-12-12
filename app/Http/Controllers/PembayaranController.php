<?php

namespace App\Http\Controllers;

use App\Models\Pembayaran;
use App\Models\Penyewaan;
use App\Services\PembayaranLayanan;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PembayaranController extends Controller
{
    public function __construct(private PembayaranLayanan $layanan) {}

    public function index(Request $request)
    {
        $pembayaran = Pembayaran::query()
            ->with(['penyewaan.pelanggan', 'penyewaan.kendaraan'])
            ->when($request->filled('q'), function ($query) use ($request) {
                $kata = $request->string('q')->toString();

                $query->where(function ($query) use ($kata) {
                    $query->where('kode_pembayaran', 'like', "%{$kata}%")
                        ->orWhereHas('penyewaan', function ($query) use ($kata) {
                            $query->where('kode_penyewaan', 'like', "%{$kata}%")
                                ->orWhereHas('pelanggan', function ($query) use ($kata) {
                                    $query->where('nama_lengkap', 'like', "%{$kata}%");
                                });
                        });
                });
            })
            ->when($request->filled('status'), function ($query) use ($request) {
                $query->where('status_pembayaran', $request->string('status')->toString());
            })
            ->when($request->filled('metode'), function ($query) use ($request) {
                $query->where('metode_pembayaran', $request->string('metode')->toString());
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('admin.pembayaran.index', compact('pembayaran'));
    }

    public function create(Request $request)
    {
        $daftar = $this->daftarTagihan();
        $terpilih = $request->integer('penyewaan_id') ?: null;

        return view('admin.pembayaran.create', [
            'daftarPenyewaan' => $daftar,
            'pembayaran' => null,
            'terpilih' => $terpilih,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $this->validasi($request);

        $pembayaran = $this->layanan->catat(
            $validated,
            $request->file('bukti_pembayaran'),
            $request->file('qris_image')
        );

        $pesan = $pembayaran->status_pembayaran === 'berhasil'
            ? 'Pembayaran tunai dicatat dan langsung berstatus berhasil.'
            : 'Pembayaran dicatat. Periksa transaksi dan verifikasi setelah pembayaran diterima.';

        return redirect()
            ->route('admin.pembayaran.show', $pembayaran)
            ->with('success', $pesan);
    }

    public function show(Pembayaran $pembayaran)
    {
        $pembayaran->load(['penyewaan.pelanggan', 'penyewaan.kendaraan']);
        $sisa = $this->layanan->sisaDapatDicatat($pembayaran->penyewaan);

        return view('admin.pembayaran.show', compact('pembayaran', 'sisa'));
    }

    public function edit(Pembayaran $pembayaran)
    {
        if ($pembayaran->status_pembayaran !== 'menunggu') {
            return redirect()
                ->route('admin.pembayaran.show', $pembayaran)
                ->with('error', 'Hanya pembayaran menunggu verifikasi yang dapat diubah.');
        }

        $pembayaran->load('penyewaan.pelanggan');

        return view('admin.pembayaran.edit', [
            'pembayaran' => $pembayaran,
            'sisa' => $this->layanan->sisaDapatDicatat(
                $pembayaran->penyewaan,
                $pembayaran->id
            ),
        ]);
    }

    public function update(Request $request, Pembayaran $pembayaran)
    {
        $validated = $this->validasi($request, $pembayaran);

        $this->layanan->perbarui(
            $pembayaran,
            $validated,
            $request->file('bukti_pembayaran'),
            $request->file('qris_image')
        );

        return redirect()
            ->route('admin.pembayaran.show', $pembayaran)
            ->with('success', 'Data pembayaran diperbarui. Status tetap menunggu verifikasi.');
    }

    public function destroy(Pembayaran $pembayaran)
    {
        $this->layanan->hapus($pembayaran);

        return redirect()
            ->route('admin.pembayaran.index')
            ->with('success', 'Data pembayaran dihapus.');
    }

    public function verifikasi(Pembayaran $pembayaran)
    {
        $this->layanan->verifikasi($pembayaran);

        return back()->with('success', 'Pembayaran diverifikasi dan berstatus berhasil.');
    }

    public function tolak(Request $request, Pembayaran $pembayaran)
    {
        $data = $request->validate([
            'catatan' => ['nullable', 'string'],
        ]);

        $this->layanan->tolak($pembayaran, $data['catatan'] ?? null);

        return back()->with('success', 'Pembayaran ditolak.');
    }

    private function validasi(
        Request $request,
        ?Pembayaran $pembayaran = null
    ): array {
        $metode = $request->input('metode_pembayaran');

        $butuhBukti = in_array($metode, ['transfer', 'e_wallet'], true)
            && ! $pembayaran?->bukti_pembayaran;

        $butuhQris = $metode === 'qris'
            && ! $pembayaran?->qris_image;

        return $request->validate([
            'penyewaan_id' => [
                Rule::requiredIf($pembayaran === null),
                'nullable',
                'exists:penyewaan,id',
            ],
            'tanggal_pembayaran' => [
                'required',
                'date',
                'before_or_equal:now',
            ],
            'jumlah_bayar' => [
                'required',
                'numeric',
                'min:1',
            ],
            'metode_pembayaran' => [
                'required',
                'in:tunai,transfer,e_wallet,qris',
            ],
            'bukti_pembayaran' => [
                Rule::requiredIf($butuhBukti),
                'nullable',
                'file',
                'mimes:jpg,jpeg,png,webp,pdf',
                'max:2048',
            ],
            'qris_image' => [
                Rule::requiredIf($butuhQris),
                'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:2048',
            ],
            'qris_expired_at' => [
                'nullable',
                'required_if:metode_pembayaran,qris',
                'date',
            ],
            'catatan' => [
                'nullable',
                'string',
            ],
        ], [
            'bukti_pembayaran.required' =>
                'Bukti pembayaran wajib diunggah untuk transfer dan e-wallet.',
            'qris_image.required' =>
                'Gambar QRIS GoPay wajib diunggah.',
            'qris_expired_at.required_if' =>
                'Waktu kedaluwarsa QRIS wajib diisi.',
            'jumlah_bayar.min' =>
                'Jumlah bayar minimal Rp 1.',
            'tanggal_pembayaran.before_or_equal' =>
                'Tanggal pembayaran tidak boleh di masa depan.',
        ]);
    }

    private function daftarTagihan()
    {
        return Penyewaan::query()
            ->with('pelanggan:id,nama_lengkap,kode_pelanggan')
            ->withSum([
                'pembayaran as nominal_terpakai' => function ($query) {
                    $query->whereIn('status_pembayaran', ['berhasil', 'menunggu']);
                },
            ], 'jumlah_bayar')
            ->where('status', '!=', 'dibatalkan')
            ->latest()
            ->get()
            ->map(function (Penyewaan $item) {
                $item->sisa_dicatat = max(
                    0,
                    round(
                        (float) $item->total_biaya -
                        (float) $item->nominal_terpakai,
                        2
                    )
                );

                return $item;
            })
            ->filter(fn (Penyewaan $item) => $item->sisa_dicatat > 0)
            ->values();
    }
}
