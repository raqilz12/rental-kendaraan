<?php

namespace App\Console\Commands;

use App\Models\NotifikasiWhatsapp;
use App\Models\Penyewaan;
use App\Services\NotifikasiWhatsappLayanan;
use Illuminate\Console\Command;

class NotifikasiPengingatPengembalianCommand extends Command
{
    protected $signature = 'rentalku:notifikasi-pengingat-pengembalian';

    protected $description = 'Buat notifikasi WhatsApp pengingat untuk penyewaan berlangsung yang kembali hari ini atau besok';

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

        $this->info("Notifikasi pengingat pengembalian dibuat: {$dibuat}");

        return self::SUCCESS;
    }
}
