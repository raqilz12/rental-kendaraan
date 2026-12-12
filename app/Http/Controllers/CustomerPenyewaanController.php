<?php

namespace App\Http\Controllers;

use App\Models\Kendaraan;
use App\Models\Penyewaan;
use App\Models\Pembayaran;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CustomerPenyewaanController extends Controller
{
    // Menampilkan form pemesanan
    public function create(Kendaraan $kendaraan)
    {
        if ($kendaraan->status !== 'tersedia') {
            return redirect()
                ->route('customer.dashboard')
                ->with('error', 'Kendaraan ini tidak tersedia.');
        }

        return view('customer.penyewaan.create', compact('kendaraan'));
    }

    // Menyimpan pemesanan customer
    public function store(Request $request, Kendaraan $kendaraan)
    {
        $validated = $request->validate([
            'tanggal_sewa' => [
                'required',
                'date',
                'after_or_equal:today',
            ],
            'tanggal_rencana_kembali' => [
                'required',
                'date',
                'after:tanggal_sewa',
            ],
            'catatan' => [
                'nullable',
                'string',
                'max:1000',
            ],
        ]);

        $user = $request->user();
        $pelanggan = $user->pelanggan;

        if (!$pelanggan || $pelanggan->status !== 'aktif') {
            return back()->with(
                'error',
                'Profil pelanggan tidak ditemukan atau tidak aktif.'
            );
        }

        $penyewaan = DB::transaction(function () use (
            $kendaraan,
            $pelanggan,
            $validated
        ) {
            $kendaraan = Kendaraan::whereKey($kendaraan->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($kendaraan->status !== 'tersedia') {
                throw ValidationException::withMessages([
                    'kendaraan' => 'Kendaraan sudah tidak tersedia.',
                ]);
            }

            $tanggalSewa = \Carbon\Carbon::parse(
                $validated['tanggal_sewa']
            );

            $tanggalKembali = \Carbon\Carbon::parse(
                $validated['tanggal_rencana_kembali']
            );

            $durasi = $tanggalSewa->diffInDays($tanggalKembali);
            $harga = $kendaraan->harga_sewa_harian;
            $total = $durasi * $harga;

            return Penyewaan::create([
                'kode_penyewaan' => 'SWA-' . strtoupper(Str::random(8)),
                'pelanggan_id' => $pelanggan->id,
                'kendaraan_id' => $kendaraan->id,
                'tanggal_sewa' => $validated['tanggal_sewa'],
                'tanggal_rencana_kembali' => $validated['tanggal_rencana_kembali'],
                'durasi_sewa' => $durasi,
                'harga_sewa_harian' => $harga,
                'total_biaya' => $total,
                'catatan' => $validated['catatan'] ?? null,
                'status' => 'menunggu',
            ]);
        });

        return redirect()
            ->route('customer.penyewaan.riwayat')
            ->with(
                'success',
                'Pemesanan berhasil dikirim. Silakan tunggu konfirmasi petugas.'
            );
    }

    // Menampilkan riwayat penyewaan milik customer
    public function riwayat(Request $request)
    {
        $pelanggan = $request->user()->pelanggan;

        if (!$pelanggan) {
            abort(404, 'Profil pelanggan tidak ditemukan.');
        }

        $penyewaan = Penyewaan::with([
            'kendaraan',
            'pembayaran' => function ($query) {
                $query->latest();
            },
        ])
            ->where('pelanggan_id', $pelanggan->id)
            ->latest()
            ->paginate(10);

        return view(
            'customer.penyewaan.riwayat',
            compact('penyewaan')
        );
    }

    // Customer mengunggah bukti pembayaran QRIS
    public function unggahBukti(
        Request $request,
        Pembayaran $pembayaran
    ) {
        $pelanggan = $request->user()->pelanggan;

        if (!$pelanggan) {
            abort(404, 'Profil pelanggan tidak ditemukan.');
        }

        $pembayaran->load('penyewaan');

        // Memastikan pembayaran milik pelanggan yang login
        if (
            !$pembayaran->penyewaan ||
            $pembayaran->penyewaan->pelanggan_id != $pelanggan->id
        ) {
            abort(404);
        }

        // Memastikan metode pembayaran QRIS
        if ($pembayaran->metode_pembayaran !== 'qris') {
            return back()->with(
                'error',
                'Pembayaran ini bukan menggunakan QRIS.'
            );
        }

        // Memastikan status masih menunggu
        if ($pembayaran->status_pembayaran !== 'menunggu') {
            return back()->with(
                'error',
                'Pembayaran ini tidak lagi menunggu verifikasi.'
            );
        }

        // Memastikan gambar QRIS tersedia
        if (!$pembayaran->qris_image) {
            return back()->with(
                'error',
                'Gambar QRIS belum tersedia.'
            );
        }

        // Memastikan QRIS belum kedaluwarsa
        if (
            $pembayaran->qris_expired_at &&
            now()->greaterThan($pembayaran->qris_expired_at)
        ) {
            return back()->with(
                'error',
                'QRIS sudah kedaluwarsa. Silakan hubungi petugas.'
            );
        }

        $validated = $request->validate([
            'bukti_pembayaran' => [
                'required',
                'file',
                'mimes:jpg,jpeg,png,webp,pdf',
                'max:2048',
            ],
        ]);

        $pathLama = $pembayaran->bukti_pembayaran;

        $pathBaru = $validated['bukti_pembayaran']
            ->store('pembayaran', 'public');

        $pembayaran->update([
            'bukti_pembayaran' => $pathBaru,
        ]);

        // Menghapus bukti lama setelah bukti baru berhasil disimpan
        if ($pathLama) {
            Storage::disk('public')->delete($pathLama);
        }

        return redirect()
            ->route('customer.penyewaan.riwayat')
            ->with(
                'success',
                'Bukti pembayaran berhasil diunggah. Silakan tunggu verifikasi petugas.'
            );
    }
}
