<?php

namespace App\Services;

use App\Models\Geofence;
use App\Models\PelacakanGps;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

class GeofencingLayanan
{
    public const RADIUS_BUMI_METER = 6371000;

    /** Batas kecepatan tersirat antar dua titik GPS (km/jam). */
    public const BATAS_KECEPATAN_TERSIRAT_KMH = 180.0;

    /**
     * Jarak dua koordinat di permukaan Bumi dengan rumus Haversine (meter).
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

        $a = max(0.0, min(1.0, $a));

        return self::RADIUS_BUMI_METER * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }

    /**
     * Point-in-Polygon dengan algoritma Ray Casting.
     *
     * Sinar mendatar ditarik dari titik ke arah timur; setiap potongan
     * dengan sisi poligon membalik status dalam/luar. Potongan ganjil
     * berarti titik di dalam. Titik tepat di sisi/sudut dianggap
     * DI DALAM (kendaraan di batas wilayah tidak dilanggar).
     *
     * @param  array<int, mixed>  $poligon  daftar titik sudut
     *                                      ['latitude'=>..,'longitude'=>..]
     */
    public function titikDiPoligon(float $latitude, float $longitude, array $poligon): bool
    {
        $titik = $this->normalisasiPoligon($poligon);

        if (count($titik) < 3) {
            return false;
        }

        $jumlah = count($titik);

        // Ray casting tidak stabil untuk titik persis di batas,
        // jadi cek titik-di-segmen terlebih dahulu.
        for ($i = 0, $j = $jumlah - 1; $i < $jumlah; $j = $i++) {
            if ($this->titikDiSegmen($latitude, $longitude, $titik[$j], $titik[$i])) {
                return true;
            }
        }

        $diDalam = false;

        for ($i = 0, $j = $jumlah - 1; $i < $jumlah; $j = $i++) {
            $latI = $titik[$i]['latitude'];
            $lngI = $titik[$i]['longitude'];
            $latJ = $titik[$j]['latitude'];
            $lngJ = $titik[$j]['longitude'];

            if (($latI > $latitude) === ($latJ > $latitude)) {
                continue;
            }

            $lngPotong = $lngI
                + ($latitude - $latI) * ($lngJ - $lngI) / ($latJ - $latI);

            if ($longitude < $lngPotong) {
                $diDalam = ! $diDalam;
            }
        }

        return $diDalam;
    }

    /**
     * Jarak meter terdekat dari titik ke sisi poligon.
     *
     * Koordinat diproyeksikan ke bidang lokal ekuirektangular di sekitar
     * titik, lalu dihitung jarak titik-ke-segmen tiap sisi. Cukup akurat
     * untuk zona operasional berskala kota/kabupaten.
     *
     * @param  array<int, mixed>  $poligon
     */
    public function jarakKePoligonMeter(float $latitude, float $longitude, array $poligon): float
    {
        $titik = $this->normalisasiPoligon($poligon);

        if (count($titik) < 3) {
            return 0.0;
        }

        $cosLat = cos(deg2rad($latitude));
        $proyeksi = array_map(fn (array $sudut) => [
            'x' => self::RADIUS_BUMI_METER * deg2rad($sudut['longitude'] - $longitude) * $cosLat,
            'y' => self::RADIUS_BUMI_METER * deg2rad($sudut['latitude'] - $latitude),
        ], $titik);

        $terdekat = PHP_FLOAT_MAX;
        $jumlah = count($proyeksi);

        for ($i = 0, $j = $jumlah - 1; $i < $jumlah; $j = $i++) {
            $terdekat = min(
                $terdekat,
                $this->jarakTitikKeSegmen(0.0, 0.0, $proyeksi[$j], $proyeksi[$i])
            );
        }

        return $terdekat;
    }

    /**
     * Deteksi anomali perpindahan GPS dari titik sebelumnya.
     *
     * Kecepatan tersirat = jarak Haversine antar titik / selisih waktu.
     * Mencurigakan bila > 180 km/jam, atau berpindah > 500 meter tanpa
     * selang waktu (dt <= 0). Akurasi buruk saja tidak menandai anomali.
     *
     * @param  array{latitude: float|int|string, longitude: float|int|string, waktu_pelacakan?: CarbonInterface|string|null}  $titikBaru
     * @return array{kecepatan_tersirat_kmh: float|null, status_anomali: string, alasan_anomali: string|null}
     */
    public function deteksiAnomali(array $titikBaru, ?PelacakanGps $titikSebelumnya): array
    {
        $normal = [
            'kecepatan_tersirat_kmh' => null,
            'status_anomali' => 'normal',
            'alasan_anomali' => null,
        ];

        if ($titikSebelumnya === null) {
            return $normal;
        }

        $jarakMeter = $this->hitungJarakMeter(
            (float) $titikSebelumnya->latitude,
            (float) $titikSebelumnya->longitude,
            (float) $titikBaru['latitude'],
            (float) $titikBaru['longitude'],
        );

        $waktuBaru = $titikBaru['waktu_pelacakan'] ?? null;
        $waktuBaru = $waktuBaru instanceof CarbonInterface
            ? $waktuBaru
            : ($waktuBaru !== null ? Carbon::parse($waktuBaru) : now());

        $selisihDetik = $waktuBaru->getTimestamp()
            - $titikSebelumnya->waktu_pelacakan->getTimestamp();

        if ($selisihDetik <= 0) {
            if ($jarakMeter > 500) {
                return [
                    'kecepatan_tersirat_kmh' => null,
                    'status_anomali' => 'mencurigakan',
                    'alasan_anomali' => 'Titik GPS berpindah '
                        .number_format($jarakMeter, 0, ',', '.')
                        .' meter tanpa selang waktu dari titik sebelumnya.',
                ];
            }

            return $normal;
        }

        $kecepatanKmh = $jarakMeter / $selisihDetik * 3.6;

        if ($kecepatanKmh > self::BATAS_KECEPATAN_TERSIRAT_KMH) {
            return [
                'kecepatan_tersirat_kmh' => round($kecepatanKmh, 2),
                'status_anomali' => 'mencurigakan',
                'alasan_anomali' => 'Kecepatan tersirat '
                    .number_format($kecepatanKmh, 1, ',', '.')
                    .' km/jam melebihi batas wajar '
                    .number_format(self::BATAS_KECEPATAN_TERSIRAT_KMH, 0, ',', '.')
                    .' km/jam (berpindah '
                    .number_format($jarakMeter, 0, ',', '.')
                    .' meter dalam '.$selisihDetik.' detik).',
            ];
        }

        return [
            'kecepatan_tersirat_kmh' => round($kecepatanKmh, 2),
            'status_anomali' => 'normal',
            'alasan_anomali' => null,
        ];
    }

    /**
     * Evaluasi satu titik GPS terhadap seluruh geofence aktif.
     *
     * Titik "di_dalam" bila berada di dalam SALAH SATU zona aktif.
     * Lingkaran: jarak Haversine ke pusat <= radius, jarak tercatat =
     * jarak ke pusat (perilaku lama). Poligon: Point-in-Polygon, jarak
     * tercatat 0 bila di dalam atau jarak ke sisi terdekat bila di luar.
     * Zona tercatat: yang memuat titik, atau yang batasnya terdekat.
     * Tanpa zona aktif semua nilai null dan titik tetap disimpan.
     *
     * @return array{geofence_id: int|null, nama_geofence: string|null, jarak_dari_pusat_meter: float|null, status_geofence: string|null}
     */
    public function evaluasi(float $latitude, float $longitude): array
    {
        $zonaAktif = Geofence::query()->where('aktif', true)->get();

        if ($zonaAktif->isEmpty()) {
            return [
                'geofence_id' => null,
                'nama_geofence' => null,
                'jarak_dari_pusat_meter' => null,
                'status_geofence' => null,
            ];
        }

        $terpilih = null;
        $jarakTercatat = null;
        $kunciJarak = null;
        $diDalam = false;

        foreach ($zonaAktif as $zona) {
            if ($zona->tipe === 'poligon'
                && is_array($zona->poligon)
                && count($zona->poligon) >= 3) {
                $memuatTitik = $this->titikDiPoligon($latitude, $longitude, $zona->poligon);
                $jarak = $memuatTitik
                    ? 0.0
                    : $this->jarakKePoligonMeter($latitude, $longitude, $zona->poligon);
                $kunci = $jarak;
            } else {
                $jarak = $this->hitungJarakMeter(
                    $latitude,
                    $longitude,
                    (float) $zona->latitude,
                    (float) $zona->longitude,
                );
                $memuatTitik = $jarak <= (float) $zona->radius_meter;
                // Jarak ke batas lingkaran; negatif bila di dalam.
                $kunci = $jarak - (float) $zona->radius_meter;
            }

            $lebihDiprioritaskan = $terpilih === null
                || ($memuatTitik && ! $diDalam)
                || ($memuatTitik === $diDalam && $kunci < $kunciJarak);

            if ($lebihDiprioritaskan) {
                $terpilih = $zona;
                $jarakTercatat = $jarak;
                $kunciJarak = $kunci;
                $diDalam = $memuatTitik;
            }
        }

        return [
            'geofence_id' => $terpilih->id,
            'nama_geofence' => $terpilih->nama,
            'jarak_dari_pusat_meter' => round($jarakTercatat, 2),
            'status_geofence' => $diDalam ? 'di_dalam' : 'di_luar',
        ];
    }

    /**
     * @param  array<int, mixed>  $poligon
     * @return array<int, array{latitude: float, longitude: float}>
     */
    private function normalisasiPoligon(array $poligon): array
    {
        $hasil = [];

        foreach ($poligon as $sudut) {
            if (! is_array($sudut)) {
                continue;
            }

            $latitude = $sudut['latitude'] ?? $sudut[0] ?? null;
            $longitude = $sudut['longitude'] ?? $sudut[1] ?? null;

            if (! is_numeric($latitude) || ! is_numeric($longitude)) {
                continue;
            }

            $hasil[] = [
                'latitude' => (float) $latitude,
                'longitude' => (float) $longitude,
            ];
        }

        return $hasil;
    }

    /**
     * Titik tepat pada segmen A-B (toleransi ~1 cm dalam derajat).
     *
     * @param  array{latitude: float, longitude: float}  $a
     * @param  array{latitude: float, longitude: float}  $b
     */
    private function titikDiSegmen(float $latitude, float $longitude, array $a, array $b): bool
    {
        return $this->jarakTitikKeSegmen(
            $longitude,
            $latitude,
            ['x' => $a['longitude'], 'y' => $a['latitude']],
            ['x' => $b['longitude'], 'y' => $b['latitude']],
        ) <= 1e-7;
    }

    /**
     * @param  array{x: float, y: float}  $a
     * @param  array{x: float, y: float}  $b
     */
    private function jarakTitikKeSegmen(float $x, float $y, array $a, array $b): float
    {
        $dx = $b['x'] - $a['x'];
        $dy = $b['y'] - $a['y'];
        $panjangKuadrat = $dx * $dx + $dy * $dy;

        if ($panjangKuadrat <= 0.0) {
            return hypot($x - $a['x'], $y - $a['y']);
        }

        $t = max(0.0, min(1.0, (($x - $a['x']) * $dx + ($y - $a['y']) * $dy) / $panjangKuadrat));

        return hypot($x - ($a['x'] + $t * $dx), $y - ($a['y'] + $t * $dy));
    }
}
