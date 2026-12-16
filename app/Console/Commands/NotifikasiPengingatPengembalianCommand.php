<?php

namespace App\Console\Commands;

use App\Models\NotifikasiWhatsapp;
use App\Models\Penyewaan;
use Carbon\Carbon;
use App\Services\NotifikasiWhatsappLayanan;
use Illuminate\Console\Command;

class NotifikasiPengingatPengembalianCommand extends Command
{
    protected $signature = 'rentalku:notifikasi-pengingat-pengembalian';

    protected $description = 'Buat notifikasi WhatsApp pengingat pengembalian hari ini/besok dan peringatan waktu sewa habis untuk yang terlambat';

    public function handle(): int
    {
        $penyewaan = Penyewaan::where('status', 'berlangsung')
            ->whereDate('tanggal_rencana_kembali', '>=', today())
            ->whereDate('tanggal_rencana_kembali', '<=', today()->addDay())
            ->get();

        $dibuat = 0;
        foreach ($penyewaan as $satu) {
            $sudahHariIni = NotifikasiWhatsapp::where('penyewaan_id', $satu->id)
                ->where('jenis', 'pengingat_pengembalian')
                ->whereDate('created_at', today())
                ->exists();

            if (! $sudahHariIni
                && NotifikasiWhatsappLayanan::pengingatPengembalian($satu)) {
                $dibuat++;
            }
        }

        // Waktu sewa sudah habis: penyewaan berlangsung yang lewat
        // tanggal rencana kembali dan belum ada pengembalian.
        // Satu notifikasi per penyewaan per hari sampai kembali.
        $terlambat = Penyewaan::terlambat(Carbon::now('Asia/Jakarta'))->get();
        $dibuatTerlambat = 0;
        foreach ($terlambat as $satu) {
            $sudahHariIni = NotifikasiWhatsapp::where('penyewaan_id', $satu->id)
                ->where('jenis', 'keterlambatan_pengembalian')
                ->whereDate('created_at', now()->toDateString())
                ->exists();

            if (! $sudahHariIni
                && NotifikasiWhatsappLayanan::keterlambatanPengembalian($satu)) {
                $dibuatTerlambat++;
            }
        }

        $this->info("Notifikasi pengingat pengembalian dibuat: {$dibuat}");
        $this->info("Notifikasi keterlambatan pengembalian dibuat: {$dibuatTerlambat}");

        return self::SUCCESS;
    }
}
