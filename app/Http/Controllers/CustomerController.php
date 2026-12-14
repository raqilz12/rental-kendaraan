<?php

namespace App\Http\Controllers;

use App\Models\Kendaraan;
use App\Models\PelacakanGps;
use App\Models\Pengembalian;
use App\Models\Penyewaan;
use Illuminate\Http\Request;

class CustomerController extends Controller
{
    // Dashboard customer fokus layanan: sapaan, akses cepat, penyewaan
    // aktif/terdekat ringkas, dan katalog kendaraan. Informasi akun,
    // ringkasan, pengembalian, GPS, dan riwayat singkat ada di Profil.
    public function dashboard(Request $request)
    {
        $user = $request->user();
        $pelanggan = $user->pelanggan;

        // Kendaraan disewa tetap ditampilkan: masih bisa dipesan untuk
        // tanggal lain yang tidak bertabrakan. Perawatan tidak tampil.
        $kendaraans = Kendaraan::whereIn('status', ['tersedia', 'disewa'])
            ->latest()
            ->get();

        $penyewaanAktif = null;

        if ($pelanggan) {
            $penyewaanAktif = $this->penyewaanAktifAtauTerdekat($pelanggan->id);

            if ($penyewaanAktif) {
                $this->lengkapiRingkasanPembayaran($penyewaanAktif);
            }
        }

        return view('customer.dashboard', compact(
            'user', 'pelanggan', 'kendaraans', 'penyewaanAktif',
        ));
    }

    // Halaman profil pribadi customer: informasi akun, ringkasan
    // penyewaan, pengembalian terakhir, GPS terakhir, riwayat singkat,
    // dan form edit data pelanggan milik sendiri.
    public function profil(Request $request)
    {
        $user = $request->user();
        $pelanggan = $user->pelanggan;

        $ringkasan = ['menunggu' => 0, 'dikonfirmasi' => 0, 'berlangsung' => 0, 'selesai' => 0];
        $pengembalianTerakhir = null;
        $gpsTerakhir = null;
        $riwayatTerakhir = collect();

        if ($pelanggan) {
            foreach (array_keys($ringkasan) as $status) {
                $ringkasan[$status] = Penyewaan::where('pelanggan_id', $pelanggan->id)
                    ->where('status', $status)->count();
            }

            $penyewaanAktif = $this->penyewaanAktifAtauTerdekat($pelanggan->id);
            if ($penyewaanAktif && $penyewaanAktif->status === 'berlangsung') {
                $gpsTerakhir = PelacakanGps::with('geofence')
                    ->where('penyewaan_id', $penyewaanAktif->id)
                    ->latest('waktu_pelacakan')->first();
            }

            $pengembalianTerakhir = Pengembalian::with('penyewaan.kendaraan')
                ->whereHas('penyewaan', fn ($q) => $q->where('pelanggan_id', $pelanggan->id))
                ->latest('tanggal_pengembalian')->first();

            $riwayatTerakhir = Penyewaan::with(['kendaraan', 'pembayaran'])
                ->where('pelanggan_id', $pelanggan->id)
                ->latest()->limit(5)->get()
                ->each(fn (Penyewaan $p) => $this->lengkapiRingkasanPembayaran($p));
        }

        return view('customer.profil', compact(
            'user', 'pelanggan', 'ringkasan',
            'pengembalianTerakhir', 'gpsTerakhir', 'riwayatTerakhir',
        ));
    }

    // Edit profil hanya untuk pelanggan milik customer yang login.
    // Email, role, kode pelanggan, dan status tidak dapat diubah di sini.
    // Perubahan tercatat otomatis di audit log lewat observer Pelanggan.
    public function profilUpdate(Request $request)
    {
        $pelanggan = $request->user()->pelanggan;

        if (! $pelanggan) {
            return back()->with('error', 'Profil pelanggan belum terhubung ke akun ini. Silakan hubungi petugas RENTALKU.');
        }

        $data = $request->validate([
            'nama_lengkap' => ['required', 'string', 'max:100'],
            'nomor_hp' => ['nullable', 'string', 'max:20', 'regex:/^(\+62|62|0)8[0-9\s\-]{7,15}$/'],
            'alamat' => ['nullable', 'string', 'max:500'],
        ], [
            'nomor_hp.regex' => 'Nomor HP harus nomor Indonesia yang diawali 08, 62, atau +62.',
        ]);

        if (! empty($data['nomor_hp'])) {
            $data['nomor_hp'] = preg_replace('/[\s\-]/', '', $data['nomor_hp']);
        }

        $pelanggan->update($data);

        return redirect()->route('customer.profil.index')
            ->with('success', 'Profil berhasil diperbarui.');
    }

    private function penyewaanAktifAtauTerdekat(int $pelangganId): ?Penyewaan
    {
        return Penyewaan::with(['kendaraan', 'pembayaran'])
            ->where('pelanggan_id', $pelangganId)
            ->where('status', 'berlangsung')
            ->orderBy('tanggal_sewa')->first()
            ?? Penyewaan::with(['kendaraan', 'pembayaran'])
                ->where('pelanggan_id', $pelangganId)
                ->whereIn('status', ['menunggu', 'dikonfirmasi'])
                ->whereDate('tanggal_rencana_kembali', '>=', now()->toDateString())
                ->orderBy('tanggal_sewa')->first();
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
