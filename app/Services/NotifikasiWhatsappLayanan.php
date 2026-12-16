<?php

namespace App\Services;

use App\Models\NotifikasiWhatsapp;
use App\Models\Pembayaran;
use App\Models\Pengembalian;
use App\Models\Penyewaan;
use Illuminate\Support\Facades\Auth;
use Throwable;

/**
 * Menyusun outbox notifikasi WhatsApp (tautan wa.me siap kirim).
 *
 * Bukan gateway: pesan belum terkirim sampai staf membuka
 * WhatsApp dan menekan tombol kirim di sana. Semua method aman
 * dipanggil dari transaksi utama; kegagalan di sini tidak pernah
 * menggagalkan transaksi penyewaan/pembayaran.
 */
class NotifikasiWhatsappLayanan
{
    private const NOMOR_RENTAL = '0822-1081-8086';

    /** Normalisasi nomor Indonesia ke format 62xxxxxxxxxx. */
    public static function normalisasiNomor(?string $nomor): ?string
    {
        if (! $nomor) {
            return null;
        }

        $digit = preg_replace('/\D+/', '', $nomor);

        if (str_starts_with($digit, '0')) {
            $digit = '62'.substr($digit, 1);
        } elseif (! str_starts_with($digit, '62')) {
            return null;
        }

        $panjang = strlen($digit);

        return ($panjang >= 10 && $panjang <= 15) ? $digit : null;
    }

    public static function penyewaanDikonfirmasi(Penyewaan $p): ?NotifikasiWhatsapp
    {
        return self::buat($p, 'penyewaan_dikonfirmasi',
            'penyewaan Anda telah dikonfirmasi. '
            .'Silakan selesaikan pembayaran melalui QRIS di aplikasi '
            .'agar kendaraan dapat diserahkan sesuai jadwal.');
    }

    public static function penyewaanDimulai(Penyewaan $p): ?NotifikasiWhatsapp
    {
        return self::buat($p, 'penyewaan_dimulai',
            'kendaraan telah diserahkan dan masa sewa dimulai. '
            .'Selamat berkendara, jaga keselamatan dan patuhi area '
            .'operasional yang telah disepakati.');
    }

    public static function penyewaanDibatalkan(Penyewaan $p): ?NotifikasiWhatsapp
    {
        return self::buat($p, 'penyewaan_dibatalkan',
            'penyewaan Anda telah dibatalkan. '
            .'Hubungi kami bila pembatalan ini tidak sesuai.');
    }

    public static function pembayaranTerverifikasi(Pembayaran $bayar): ?NotifikasiWhatsapp
    {
        $p = $bayar->penyewaan;
        if (! $p) {
            return null;
        }

        return self::buat($p, 'pembayaran_terverifikasi',
            'pembayaran Anda sebesar '.self::rupiah($bayar->jumlah_bayar)
            .' ('.$bayar->kode_pembayaran.') telah kami verifikasi dan '
            .'dinyatakan berhasil. Terima kasih.');
    }

    public static function pembayaranDitolak(Pembayaran $bayar): ?NotifikasiWhatsapp
    {
        $p = $bayar->penyewaan;
        if (! $p) {
            return null;
        }

        return self::buat($p, 'pembayaran_ditolak',
            'bukti pembayaran Anda sebesar '.self::rupiah($bayar->jumlah_bayar)
            .' ('.$bayar->kode_pembayaran.') belum dapat kami verifikasi. '
            .'Silakan periksa kembali dan unggah ulang bukti yang benar '
            .'melalui aplikasi.');
    }

    public static function pengembalianSelesai(Pengembalian $kembali): ?NotifikasiWhatsapp
    {
        $p = $kembali->penyewaan;
        if (! $p) {
            return null;
        }

        $isi = 'kendaraan telah kami terima kembali. Terima kasih '
            .'telah menggunakan layanan RENTALKU.';
        $denda = (float) $kembali->denda_keterlambatan;
        $kerusakan = (float) $kembali->biaya_kerusakan;
        if ($denda > 0) {
            $isi .= ' Denda keterlambatan '.$kembali->keterlambatan_hari
                .' hari sebesar '.self::rupiah($denda).'.';
        }
        if ($kerusakan > 0) {
            $isi .= ' Biaya kerusakan sebesar '.self::rupiah($kerusakan).'.';
        }

        return self::buat($p, 'pengembalian_selesai', $isi);
    }

    public static function pengingatPengembalian(Penyewaan $p): ?NotifikasiWhatsapp
    {
        $kapan = $p->tanggal_rencana_kembali?->isToday()
            ? 'hari ini' : 'besok';

        return self::buat($p, 'pengingat_pengembalian',
            'pengingat: masa sewa kendaraan berakhir '.$kapan.' ('
            .self::tanggal($p->tanggal_rencana_kembali).'). '
            .'Mohon kembalikan kendaraan tepat waktu untuk menghindari '
            .'denda keterlambatan.');
    }

    /**
     * Notifikasi waktu sewa sudah habis untuk penyewa yang terlambat
     * mengembalikan. Anti-duplikat per hari: command pagi membuat
     * satu pesan per penyewaan per hari sampai kendaraan kembali.
     */
    public static function keterlambatanPengembalian(Penyewaan $p): ?NotifikasiWhatsapp
    {
        $hari = $p->hariTerlambat();
        if ($hari < 1) {
            return null;
        }

        return self::buat($p, 'keterlambatan_pengembalian',
            'waktu sewa kendaraan Anda sudah habis. Batas pengembalian '
            .self::tanggal($p->tanggal_rencana_kembali)
            .' dan sampai hari ini kendaraan belum kami terima, '
            .'sehingga terlambat '.$hari.' hari dengan estimasi denda '
            .self::rupiah($p->estimasiDendaKeterlambatan())
            .' (denda bertambah '.self::rupiah($p->harga_sewa_harian)
            .' per hari sampai kendaraan kembali). Mohon segera '
            .'kembalikan kendaraan atau hubungi kami bila ada kendala.',
            perHari: true);
    }

    public static function kendaraanKeluarGeofence(Penyewaan $p): ?NotifikasiWhatsapp
    {
        // Boleh berulang, tetapi maksimal satu per jam per penyewaan
        // agar staf dan pelanggan tidak dibanjiri pesan yang sama.
        return self::buat($p, 'keluar_geofence',
            'sistem kami mendeteksi kendaraan berada di luar area '
            .'operasional yang disepakati. Mohon segera kembali ke '
            .'dalam area atau hubungi kami bila ada kendala.',
            batasJam: 1);
    }

    private static function buat(
        Penyewaan $penyewaan,
        string $jenis,
        string $isi,
        ?int $batasJam = null,
        bool $perHari = false,
    ): ?NotifikasiWhatsapp {
        try {
            $penyewaan->loadMissing(['pelanggan', 'kendaraan']);
            $pelanggan = $penyewaan->pelanggan;
            $nomor = self::normalisasiNomor($pelanggan?->nomor_hp);

            if (! $pelanggan || ! $nomor) {
                return null;
            }

            $duplikat = NotifikasiWhatsapp::where('penyewaan_id', $penyewaan->id)
                ->where('jenis', $jenis)
                ->when($perHari,
                    fn ($q) => $q->whereDate('created_at', now()->toDateString()),
                    fn ($q) => $q->when($batasJam,
                        fn ($q) => $q->where('created_at', '>=', now()->subHours($batasJam)),
                        fn ($q) => $q->where('status', 'menunggu')))
                ->exists();

            if ($duplikat) {
                return null;
            }

            $pesan = 'Halo '.$pelanggan->nama_lengkap.",\n\n"
                .'Kami dari RENTALKU. Terkait penyewaan '
                .$penyewaan->kode_penyewaan
                .' ('.($penyewaan->kendaraan?->nama_kendaraan ?? 'kendaraan')
                .', '.self::tanggal($penyewaan->tanggal_sewa)
                .' s.d. '.self::tanggal($penyewaan->tanggal_rencana_kembali)
                .', total '.self::rupiah($penyewaan->total_biaya).'), '
                .$isi."\n\n"
                .'Info lebih lanjut hubungi '.self::NOMOR_RENTAL.".\n"
                .'- RENTALKU';

            return NotifikasiWhatsapp::create([
                'penyewaan_id' => $penyewaan->id,
                'pelanggan_id' => $pelanggan->id,
                'jenis' => $jenis,
                'nomor_tujuan' => $nomor,
                'pesan' => $pesan,
                'status' => 'menunggu',
                'dibuat_oleh' => Auth::id(),
            ]);
        } catch (Throwable) {
            return null;
        }
    }

    private static function rupiah($nilai): string
    {
        return 'Rp'.number_format((float) $nilai, 0, ',', '.');
    }

    private static function tanggal($tanggal): string
    {
        return $tanggal ? $tanggal->format('d/m/Y') : '-';
    }
}
