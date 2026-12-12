<?php

namespace App\Http\Controllers;

use App\Models\Kendaraan;
use App\Models\Penyewaan;
use App\Models\Pembayaran;
use App\Models\PengaturanQris;
use App\Services\PembayaranLayanan;
use App\Services\PenyewaanLayanan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class CustomerPenyewaanController extends Controller
{
    public function __construct(
        private PenyewaanLayanan $layanan,
        private PembayaranLayanan $pembayaranLayanan,
    ) {}

    // Menampilkan form pemesanan
    public function create(Kendaraan $kendaraan)
    {
        // Kendaraan yang sedang disewa tetap boleh dipesan untuk periode
        // lain yang tidak bertabrakan; bentrok jadwal diperiksa saat store
        // oleh PenyewaanLayanan. Hanya perawatan yang tidak boleh dipesan.
        if ($kendaraan->status === 'perawatan') {
            return redirect()
                ->route('customer.dashboard')
                ->with('error', 'Kendaraan sedang perawatan dan tidak dapat dipesan.');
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

        // Memakai layanan yang sama dengan sisi admin: transaksi +
        // lockForUpdate, penolakan kendaraan perawatan, pemeriksaan
        // bentrok jadwal terhadap penyewaan menunggu/dikonfirmasi/
        // berlangsung, serta hitung durasi dan total di server.
        // Bentrok ditolak sebagai ValidationException (error validasi
        // pada field kendaraan_id), bukan tersimpan sebagian.
        $this->layanan->buat([
            'pelanggan_id' => $pelanggan->id,
            'kendaraan_id' => $kendaraan->id,
            'tanggal_sewa' => $validated['tanggal_sewa'],
            'tanggal_rencana_kembali' => $validated['tanggal_rencana_kembali'],
            'catatan' => $validated['catatan'] ?? null,
        ]);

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

        // QRIS merchant tetap yang ditampilkan ke customer.
        $pengaturanQris = PengaturanQris::ambil();

        return view(
            'customer.penyewaan.riwayat',
            compact('penyewaan', 'pengaturanQris')
        );
    }

    // Customer membuat pembayaran QRIS sendiri untuk penyewaan yang
    // sudah dikonfirmasi, tanpa menunggu admin membuat record
    // pembayaran terlebih dahulu.
    public function bayar(Request $request, Penyewaan $penyewaan)
    {
        $pelanggan = $request->user()->pelanggan;

        if (!$pelanggan) {
            abort(404, 'Profil pelanggan tidak ditemukan.');
        }

        if ($penyewaan->pelanggan_id != $pelanggan->id) {
            abort(404);
        }

        if ($penyewaan->status !== 'dikonfirmasi') {
            return back()->with(
                'error',
                'Pembayaran hanya dapat dilakukan setelah penyewaan dikonfirmasi admin.'
            );
        }

        $validated = $request->validate([
            'jumlah_bayar' => ['required', 'numeric', 'gt:0'],
            'bukti_pembayaran' => [
                'required',
                'file',
                'mimes:jpg,jpeg,png,webp,pdf',
                'max:2048',
            ],
        ]);

        // PembayaranLayanan::catat memakai transaksi + lockForUpdate
        // pada penyewaan, memeriksa sisa yang dapat dicatat
        // (total - berhasil - menunggu - menunggu_verifikasi),
        // membuat kode BYR-xxxxx, dan karena metode QRIS membawa
        // bukti, statusnya menunggu_verifikasi (bukan berhasil).
        $this->pembayaranLayanan->catat([
            'penyewaan_id' => $penyewaan->id,
            'tanggal_pembayaran' => now()->toDateString(),
            'jumlah_bayar' => $validated['jumlah_bayar'],
            'metode_pembayaran' => 'qris',
        ], $validated['bukti_pembayaran']);

        return redirect()
            ->route('customer.penyewaan.riwayat')
            ->with(
                'success',
                'Bukti pembayaran berhasil dikirim. Status pembayaran Menunggu Verifikasi, silakan tunggu verifikasi admin.'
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

        // Bukti boleh diunggah saat menunggu pembayaran, dan boleh
        // diganti selama masih menunggu verifikasi admin. QRIS yang
        // dipakai adalah QRIS merchant tetap, jadi tidak ada lagi
        // gambar/kedaluwarsa QRIS per pembayaran yang diperiksa.
        if (!in_array($pembayaran->status_pembayaran, ['menunggu', 'menunggu_verifikasi'], true)) {
            return back()->with(
                'error',
                'Pembayaran ini sudah diverifikasi atau ditolak.'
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
            ->store('pembayaran', 'privat');

        // Mengunggah bukti TIDAK membuat pembayaran berhasil:
        // status menjadi menunggu_verifikasi sampai admin
        // memverifikasinya secara manual di aplikasi merchant.
        $pembayaran->update([
            'bukti_pembayaran' => $pathBaru,
            'status_pembayaran' => 'menunggu_verifikasi',
        ]);

        // Menghapus bukti lama setelah bukti baru berhasil disimpan
        if ($pathLama) {
            Storage::disk('privat')->delete($pathLama);
            Storage::disk('public')->delete($pathLama);
        }

        return redirect()
            ->route('customer.penyewaan.riwayat')
            ->with(
                'success',
                'Bukti pembayaran berhasil diunggah. Status pembayaran Menunggu Verifikasi, silakan tunggu verifikasi admin.'
            );
    }
}
