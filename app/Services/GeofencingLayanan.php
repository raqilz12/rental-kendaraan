<?php

namespace App\Services;

use App\Models\Geofence;

class GeofencingLayanan
{
    /**
     * Jari-jari rata-rata Bumi dalam meter untuk rumus Haversine.
     */
    public const RADIUS_BUMI_METER = 6371000;

    /**
     * Hitung jarak dua koordinat di permukaan Bumi dengan rumus Haversine.
     *
     * Hasil dalam meter. Rumus ini memperhitungkan kelengkungan Bumi,
     * bukan sekadar selisih latitude/longitude.
     */
    public function hitungJarakMeter(
        float $latitude1,
        float $longitude1,
        float $latitude2,
        float $longitude2,
    ): float {
        $lat1 = deg2rad($latitude1);
        $lat2 = deg2rad($latitude2);
        $selisihLat = deg2rad($latitude2 - $latitude1);
        $selisihLng = deg2rad($longitude2 - $longitude1);

        $a = sin($selisihLat / 2) ** 2
            + cos($lat1) * cos($lat2) * sin($selisihLng / 2) ** 2;

        // Jaga dari galat floating point yang membuat $a sedikit
        // di luar rentang 0..1 (mis. titik yang hampir berlawanan).
        $a = max(0.0, min(1.0, $a));

        return self::RADIUS_BUMI_METER * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }

    /**
     * Evaluasi satu titik GPS terhadap seluruh geofence aktif.
     *
     * Keputusan multi-zona: titik dianggap "di_dalam" bila berada di dalam
     * SALAH SATU zona aktif, sehingga beberapa zona dapat dipakai sebagai
     * gabungan wilayah yang diizinkan. Geofence dan jarak yang dicatat
     * adalah zona terdekat dari titik tersebut (di antara zona yang
     * memuatnya bila di dalam, atau zona terdekat secara keseluruhan
     * bila di luar semua zona).
     *
     * Bila tidak ada geofence aktif, semua nilai null: titik GPS tetap
     * disimpan, hanya status geofence-nya yang belum dievaluasi.
     *
     * @return array{
     *     geofence_id: int|null,
     *     nama_geofence: string|null,
     *     jarak_dari_pusat_meter: float|null,
     *     status_geofence: string|null
     * }
     */
    public function evaluasi(float $latitude, float $longitude): array
    {
        $zonaAktif = Geofence::query()
            ->where('aktif', true)
            ->get();

        if ($zonaAktif->isEmpty()) {
            return [
                'geofence_id' => null,
                'nama_geofence' => null,
                'jarak_dari_pusat_meter' => null,
                'status_geofence' => null,
            ];
        }

        $terdekat = null;
        $jarakTerdekat = null;
        $diDalam = false;

        foreach ($zonaAktif as $zona) {
            $jarak = $this->hitungJarakMeter(
                $latitude,
                $longitude,
                (float) $zona->latitude,
                (float) $zona->longitude,
            );

            $memuatTitik = $jarak <= (float) $zona->radius_meter;

            // Prioritaskan zona yang memuat titik; di antara sesama zona
            // yang memuat (atau sesama yang tidak memuat), ambil yang
            // pusatnya paling dekat.
            $lebihDiprioritaskan = $terdekat === null
                || ($memuatTitik && ! $diDalam)
                || ($memuatTitik === $diDalam && $jarak < $jarakTerdekat);

            if ($lebihDiprioritaskan) {
                $terdekat = $zona;
                $jarakTerdekat = $jarak;
                $diDalam = $memuatTitik;
            }
        }

        return [
            'geofence_id' => $terdekat->id,
            'nama_geofence' => $terdekat->nama,
            'jarak_dari_pusat_meter' => round($jarakTerdekat, 2),
            'status_geofence' => $diDalam ? 'di_dalam' : 'di_luar',
        ];
    }
}
