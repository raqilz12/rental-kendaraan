<?php

namespace App\Services;

use App\Models\Kendaraan;
use App\Models\Penyewaan;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Rekomendasi kendaraan dengan metode Weighted Scoring (skor berbobot).
 *
 * Total skor 0-100 dari empat kriteria:
 *  - Kapasitas    maks 30 : pas dengan jumlah penumpang = tertinggi,
 *                           makin berlebih makin turun 12% per kursi sisa.
 *  - Harga        maks 30 : dengan budget, di bawah budget skor 21-30
 *                           proporsional; di atas budget turun tajam dari
 *                           15 menuju 0. Tanpa budget, normalisasi
 *                           min-max harga kandidat (termurah tertinggi).
 *  - Ketersediaan maks 25 : tanggal bebas bentrok = 25, bentrok = 0.
 *                           Tanpa tanggal: tersedia = 25, disewa = 10.
 *  - Popularitas  maks 15 : jumlah penyewaan selesai+berlangsung,
 *                           dinormalisasi terhadap kandidat terbanyak.
 *
 * Transmisi dan jenis adalah filter keras bila dipilih customer.
 * Kendaraan perawatan dan yang kapasitasnya kurang selalu dikeluarkan.
 */
class RekomendasiLayanan
{
    public const BOBOT = [
        'kapasitas' => 30,
        'harga' => 30,
        'ketersediaan' => 25,
        'popularitas' => 15,
    ];

    /**
     * @param  array{penumpang:int,budget:?float,transmisi:?string,jenis:?string,tanggal_mulai:?string,tanggal_selesai:?string}  $kebutuhan
     * @return Collection<int, array> hasil terurut skor tertinggi, maks 6
     */
    public function rekomendasi(array $kebutuhan): Collection
    {
        $penumpang = (int) $kebutuhan['penumpang'];
        $budget = $kebutuhan['budget'] ?? null;
        $mulai = $kebutuhan['tanggal_mulai'] ?? null;
        $selesai = $kebutuhan['tanggal_selesai'] ?? null;

        $kandidat = Kendaraan::query()
            ->whereIn('status', ['tersedia', 'disewa'])
            ->where('kapasitas_penumpang', '>=', $penumpang)
            ->when(! empty($kebutuhan['transmisi']), fn ($q) => $q->whereRaw('LOWER(transmisi) = ?', [mb_strtolower($kebutuhan['transmisi'])]))
            ->when(! empty($kebutuhan['jenis']), fn ($q) => $q->whereRaw('LOWER(jenis_kendaraan) = ?', [mb_strtolower($kebutuhan['jenis'])]))
            ->withCount(['penyewaan as jumlah_populer' => fn ($q) => $q->whereIn('status', ['selesai', 'berlangsung'])])
            ->get();

        if ($kandidat->isEmpty()) {
            return collect();
        }

        $bentrokIds = ($mulai && $selesai)
            ? Penyewaan::whereIn('kendaraan_id', $kandidat->pluck('id'))
                ->whereIn('status', ['menunggu', 'dikonfirmasi', 'berlangsung'])
                ->whereDate('tanggal_sewa', '<=', $selesai)
                ->whereDate('tanggal_rencana_kembali', '>=', $mulai)
                ->pluck('kendaraan_id')
                ->unique()
            : collect();

        $hargaMin = (float) $kandidat->min('harga_sewa_harian');
        $hargaMaks = (float) $kandidat->max('harga_sewa_harian');
        $populerMaks = (int) $kandidat->max('jumlah_populer');
        $durasi = ($mulai && $selesai)
            ? Carbon::parse($mulai)->diffInDays(Carbon::parse($selesai)) + 1
            : null;

        return $kandidat
            ->map(function (Kendaraan $kendaraan) use ($penumpang, $budget, $mulai, $bentrokIds, $hargaMin, $hargaMaks, $populerMaks, $durasi) {
                $harga = (float) $kendaraan->harga_sewa_harian;
                $bentrok = $bentrokIds->contains($kendaraan->id);
                $melebihiBudget = $budget !== null && $harga > $budget;

                $skorKapasitas = self::BOBOT['kapasitas']
                    * max(0, 1 - (($kendaraan->kapasitas_penumpang - $penumpang) * 0.12));

                if ($budget !== null && $budget > 0) {
                    $skorHarga = $melebihiBudget
                        ? 15 * max(0, 1 - (($harga - $budget) / $budget))
                        : self::BOBOT['harga'] * (0.7 + 0.3 * (1 - $harga / $budget));
                } else {
                    $skorHarga = $hargaMaks > $hargaMin
                        ? self::BOBOT['harga'] * (0.25 + 0.75 * ($hargaMaks - $harga) / ($hargaMaks - $hargaMin))
                        : self::BOBOT['harga'];
                }

                $skorKetersediaan = $mulai
                    ? ($bentrok ? 0 : self::BOBOT['ketersediaan'])
                    : ($kendaraan->status === 'tersedia' ? self::BOBOT['ketersediaan'] : 10);

                $skorPopularitas = $populerMaks > 0
                    ? self::BOBOT['popularitas'] * $kendaraan->jumlah_populer / $populerMaks
                    : 0;

                $rincian = [
                    'kapasitas' => round($skorKapasitas, 1),
                    'harga' => round($skorHarga, 1),
                    'ketersediaan' => round($skorKetersediaan, 1),
                    'popularitas' => round($skorPopularitas, 1),
                ];

                $alasan = [];
                $alasan[] = $kendaraan->kapasitas_penumpang === $penumpang
                    ? 'Kapasitas pas untuk '.$penumpang.' penumpang'
                    : 'Muat '.$kendaraan->kapasitas_penumpang.' penumpang';
                $alasan[] = $melebihiBudget
                    ? 'Harga melebihi budget Anda'
                    : ($budget !== null ? 'Harga di dalam budget' : 'Harga Rp '.number_format($harga, 0, ',', '.').'/hari');
                $alasan[] = $mulai
                    ? ($bentrok ? 'Bentrok jadwal pada tanggal pilihan' : 'Bebas pada tanggal pilihan')
                    : ($kendaraan->status === 'tersedia' ? 'Sedang tersedia' : 'Sedang disewa, bisa dipesan tanggal lain');
                if ($kendaraan->jumlah_populer > 0) {
                    $alasan[] = 'Sudah '.$kendaraan->jumlah_populer.' kali disewa';
                }

                return [
                    'kendaraan' => $kendaraan,
                    'skor_total' => round(array_sum($rincian), 1),
                    'rincian' => $rincian,
                    'alasan' => $alasan,
                    'bentrok' => $bentrok,
                    'melebihi_budget' => $melebihiBudget,
                    'jumlah_populer' => (int) $kendaraan->jumlah_populer,
                    'durasi' => $durasi,
                    'estimasi_total' => $durasi ? $harga * $durasi : null,
                ];
            })
            ->sortByDesc('skor_total')
            ->take(6)
            ->values();
    }
}
