<?php

namespace App\Console\Commands;

use App\Models\DokumentasiKendaraan;
use App\Models\Pembayaran;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

/**
 * Memindahkan file lama (bukti pembayaran & foto dokumentasi)
 * dari disk public ke disk privat berdasarkan path di database.
 *
 * Idempoten: file yang sudah ada di privat dilewati (salinan
 * public sisa dibersihkan). File public hanya dihapus setelah
 * salinan privat terverifikasi ada, jadi kegagalan salin tidak
 * menghilangkan file.
 *
 * Gambar QRIS merchant dan foto kendaraan katalog sengaja TIDAK
 * dipindahkan karena memang ditampilkan publik.
 */
class PindahFilePrivatCommand extends Command
{
    protected $signature = 'rentalku:pindah-file-privat';

    protected $description = 'Pindahkan bukti pembayaran dan foto dokumentasi lama dari disk public ke disk privat';

    private const KOLOM_FOTO = [
        'foto_depan',
        'foto_belakang',
        'foto_samping_kanan',
        'foto_samping_kiri',
        'foto_interior',
        'foto_tambahan',
    ];

    public function handle(): int
    {
        $path = collect()
            ->merge(Pembayaran::query()->whereNotNull('bukti_pembayaran')->pluck('bukti_pembayaran'))
            ->merge(
                DokumentasiKendaraan::query()
                    ->get(self::KOLOM_FOTO)
                    ->flatMap(fn (DokumentasiKendaraan $dokumentasi) => collect(self::KOLOM_FOTO)
                        ->map(fn (string $kolom) => $dokumentasi->{$kolom}))
            )
            ->filter()
            ->unique()
            ->values();

        $dipindah = 0;
        $sudahPrivat = 0;
        $tidakDitemukan = 0;
        $gagal = 0;

        foreach ($path as $satu) {
            if (Storage::disk('privat')->exists($satu)) {
                // Sudah privat; bersihkan sisa salinan publiknya.
                if (Storage::disk('public')->exists($satu)) {
                    Storage::disk('public')->delete($satu);
                    $dipindah++;
                } else {
                    $sudahPrivat++;
                }

                continue;
            }

            if (! Storage::disk('public')->exists($satu)) {
                $tidakDitemukan++;
                $this->warn("Tidak ditemukan di kedua disk: {$satu}");

                continue;
            }

            $isi = Storage::disk('public')->get($satu);

            if ($isi === null || ! Storage::disk('privat')->put($satu, $isi)
                || ! Storage::disk('privat')->exists($satu)) {
                $gagal++;
                $this->error("Gagal menyalin, file public dipertahankan: {$satu}");

                continue;
            }

            Storage::disk('public')->delete($satu);
            $dipindah++;
        }

        $this->info("Selesai. Dipindah/dibersihkan dari public: {$dipindah}, sudah privat: {$sudahPrivat}, tidak ditemukan: {$tidakDitemukan}, gagal: {$gagal}.");

        return $gagal > 0 ? self::FAILURE : self::SUCCESS;
    }
}
