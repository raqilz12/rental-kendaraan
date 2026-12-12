<?php

namespace App\Http\Controllers;

use App\Models\Kendaraan;
use App\Models\PelacakanGps;
use App\Models\Pengembalian;
use App\Models\Penyewaan;
use Illuminate\Http\Request;

class CustomerController extends Controller
{
    // Dashboard customer: info akun, ringkasan penyewaan milik sendiri,
    // penyewaan aktif/terdekat, pengembalian terakhir, GPS terakhir,
    // riwayat singkat, dan katalog kendaraan.
    public function dashboard(Request $request)
    {
        $user = $request->user();
        $pelanggan = $user->pelanggan;

        // Kendaraan disewa tetap ditampilkan: masih bisa dipesan untuk
        // tanggal lain yang tidak bertabrakan (anti-bentrok memeriksa
        // jadwal saat pemesanan). Perawatan tidak ditampilkan.
        $kendaraans = Kendaraan::whereIn('status', ['tersedia', 'disewa'])
            ->latest()
            ->get();

        $ringkasan = [
            'menunggu' => 0,
            'dikonfirmasi' => 0,
            'berlangsung' => 0,
            'selesai' => 0,
        ];
        $penyewaanAktif = null;
        $pengembalianTerakhir = null;
        $gpsTerakhir = null;
        $riwayatTerakhir = collect();

        // Customer tanpa profil pelanggan tetap bisa membuka dashboard
        // dan katalog; bagian penyewaan ditampilkan sebagai pesan.
        if ($pelanggan) {
            foreach (array_keys($ringkasan) as $status) {
                $ringkasan[$status] = Penyewaan::where('pelanggan_id', $pelanggan->id)
                    ->where('status', $status)
                    ->count();
            }

            // Penyewaan berlangsung didahulukan; bila tidak ada, ambil
            // penyewaan terdekat yang menunggu/dikonfirmasi dan belum
            // melewati tanggal rencana kembali.
            $penyewaanAktif = Penyewaan::with(['kendaraan', 'pembayaran'])
                ->where('pelanggan_id', $pelanggan->id)
                ->where('status', 'berlangsung')
                ->orderBy('tanggal_sewa')
                ->first()
                ?? Penyewaan::with(['kendaraan', 'pembayaran'])
                    ->where('pelanggan_id', $pelanggan->id)
                    ->whereIn('status', ['menunggu', 'dikonfirmasi'])
                    ->whereDate('tanggal_rencana_kembali', '>=', now()->toDateString())
                    ->orderBy('tanggal_sewa')
                    ->first();

            if ($penyewaanAktif) {
                $this->lengkapiRingkasanPembayaran($penyewaanAktif);

                if ($penyewaanAktif->status === 'berlangsung') {
                    $gpsTerakhir = PelacakanGps::with('geofence')
                        ->where('penyewaan_id', $penyewaanAktif->id)
                        ->latest('waktu_pelacakan')
                        ->first();
                }
            }

            $pengembalianTerakhir = Pengembalian::with('penyewaan.kendaraan')
                ->whereHas('penyewaan', function ($query) use ($pelanggan) {
                    $query->where('pelanggan_id', $pelanggan->id);
                })
                ->latest('tanggal_pengembalian')
                ->first();

            $riwayatTerakhir = Penyewaan::with(['kendaraan', 'pembayaran'])
                ->where('pelanggan_id', $pelanggan->id)
                ->latest()
                ->limit(5)
                ->get()
                ->each(fn (Penyewaan $penyewaan) => $this->lengkapiRingkasanPembayaran($penyewaan));
        }

        return view('customer.dashboard', compact(
            'user',
            'pelanggan',
            'kendaraans',
            'ringkasan',
            'penyewaanAktif',
            'pengembalianTerakhir',
            'gpsTerakhir',
            'riwayatTerakhir',
        ));
    }

    // Detail kendaraan untuk customer. Kendaraan perawatan tetap boleh
    // dilihat, tetapi ditampilkan pesan tidak dapat dipesan dan tanpa
    // tombol pesan. Nomor polisi dan nama penyewa lain tidak ditampilkan;
    // periode terisi hanya berupa tanggal.
    public function kendaraanShow(Kendaraan $kendaraan)
    {
        $periodeTerisi = $kendaraan->penyewaan()
            ->whereIn('status', ['menunggu', 'dikonfirmasi', 'berlangsung'])
            ->whereDate('tanggal_rencana_kembali', '>=', now()->toDateString())
            ->orderBy('tanggal_sewa')
            ->get(['tanggal_sewa', 'tanggal_rencana_kembali']);

        return view('customer.kendaraan.show', compact('kendaraan', 'periodeTerisi'));
    }

    // Status pembayaran ringkas: lunas bila pembayaran berhasil menutup
    // total, Menunggu Verifikasi bila ada pembayaran berstatus
    // menunggu_verifikasi (atau data lama menunggu yang sudah berbukti),
    // selain itu belum bayar.
    private function lengkapiRingkasanPembayaran(Penyewaan $penyewaan): void
    {
        $terbayar = (float) $penyewaan->pembayaran
            ->where('status_pembayaran', 'berhasil')
            ->sum('jumlah_bayar');

        $sisa = max(0, (float) $penyewaan->total_biaya - $terbayar);

        $menungguVerifikasi = $penyewaan->pembayaran
            ->filter(fn ($pembayaran) => $pembayaran->status_pembayaran === 'menunggu_verifikasi'
                || ($pembayaran->status_pembayaran === 'menunggu'
                    && $pembayaran->bukti_pembayaran))
            ->isNotEmpty();

        $penyewaan->setAttribute('terbayar', $terbayar);
        $penyewaan->setAttribute('sisa_tagihan', $sisa);
        $penyewaan->setAttribute('status_pembayaran_ringkas', match (true) {
            $sisa <= 0 => 'Lunas',
            $menungguVerifikasi => 'Menunggu Verifikasi',
            default => 'Belum bayar',
        });
    }
}
