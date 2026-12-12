<?php

use App\Models\Geofence;
use App\Models\Kendaraan;
use App\Models\PelacakanGps;
use App\Models\Pelanggan;
use App\Models\Penyewaan;
use App\Models\User;
use App\Services\GeofencingLayanan;

// Helper khusus file ini; akhiran Poligon agar tidak bentrok
// dengan helper di file test lain.
function penggunaPoligon(string $role): User
{
    return User::factory()->create(['role' => $role]);
}

function kendaraanPoligon(string $nama = 'Avanza Poligon'): Kendaraan
{
    return Kendaraan::create([
        'kode_kendaraan' => 'KDR-'.fake()->unique()->numerify('####'),
        'nama_kendaraan' => $nama,
        'jenis_kendaraan' => 'Mobil',
        'merek' => 'Toyota',
        'nomor_polisi' => fake()->unique()->bothify('B #### ??'),
        'tahun' => 2022,
        'harga_sewa_harian' => 300000,
        'status' => 'disewa',
    ]);
}

/**
 * @return array{0: User, 1: Penyewaan}
 */
function penyewaanBerlangsungPoligon(Kendaraan $kendaraan): array
{
    $customer = penggunaPoligon('customer');

    $pelanggan = Pelanggan::create([
        'user_id' => $customer->id,
        'kode_pelanggan' => 'PLG-'.fake()->unique()->numerify('####'),
        'nama_lengkap' => 'Pelanggan Poligon',
        'nik' => fake()->unique()->numerify('320101##########'),
        'nomor_hp' => '081234567890',
        'alamat' => 'Jl. Melati',
        'status' => 'aktif',
    ]);

    $penyewaan = Penyewaan::create([
        'kode_penyewaan' => 'SW-'.fake()->unique()->numerify('#####'),
        'pelanggan_id' => $pelanggan->id,
        'kendaraan_id' => $kendaraan->id,
        'tanggal_sewa' => now()->toDateString(),
        'tanggal_rencana_kembali' => now()->addDays(2)->toDateString(),
        'durasi_sewa' => 2,
        'harga_sewa_harian' => 300000,
        'total_biaya' => 600000,
        'status' => 'berlangsung',
    ]);

    return [$customer, $penyewaan];
}

/**
 * Persegi di sekitar Jakarta: lat -6,19 s.d. -6,21,
 * lng 106,80 s.d. 106,83. Centroid -6,20 / 106,815.
 */
function titikPoligonJakarta(): array
{
    return [
        ['latitude' => -6.19, 'longitude' => 106.80],
        ['latitude' => -6.19, 'longitude' => 106.83],
        ['latitude' => -6.21, 'longitude' => 106.83],
        ['latitude' => -6.21, 'longitude' => 106.80],
    ];
}

function zonaPoligonJakarta(array $atribut = []): Geofence
{
    return Geofence::create(array_merge([
        'nama' => 'Area Poligon Jakarta',
        'tipe' => 'poligon',
        'latitude' => -6.20,
        'longitude' => 106.815,
        'radius_meter' => null,
        'poligon' => titikPoligonJakarta(),
        'aktif' => true,
    ], $atribut));
}

test('point in polygon membedakan titik dalam luar dan tepat di sisi', function () {
    $layanan = app(GeofencingLayanan::class);
    $poligon = titikPoligonJakarta();

    expect($layanan->titikDiPoligon(-6.20, 106.815, $poligon))->toBeTrue()
        ->and($layanan->titikDiPoligon(-6.25, 106.815, $poligon))->toBeFalse()
        ->and($layanan->titikDiPoligon(-6.20, 106.90, $poligon))->toBeFalse()
        // Tepat di sisi atas dan tepat di sudut dianggap di dalam.
        ->and($layanan->titikDiPoligon(-6.19, 106.815, $poligon))->toBeTrue()
        ->and($layanan->titikDiPoligon(-6.21, 106.83, $poligon))->toBeTrue();
});

test('gps di dalam poligon aktif tersimpan di_dalam dengan jarak nol', function () {
    $zona = zonaPoligonJakarta();
    $kendaraan = kendaraanPoligon();
    [$customer, $penyewaan] = penyewaanBerlangsungPoligon($kendaraan);

    $this->actingAs($customer)
        ->postJson(route('customer.penyewaan.lokasi', $penyewaan), [
            'latitude' => -6.20,
            'longitude' => 106.815,
            'akurasi' => 10,
        ])
        ->assertOk()
        ->assertJsonPath('status_geofence', 'di_dalam')
        ->assertJsonPath('nama_geofence', 'Area Poligon Jakarta')
        ->assertJsonPath('peringatan', null);

    $titik = PelacakanGps::sole();

    expect($titik->geofence_id)->toBe($zona->id)
        ->and($titik->status_geofence)->toBe('di_dalam')
        ->and((float) $titik->jarak_dari_pusat_meter)->toBe(0.0);
});

test('gps di luar poligon aktif tersimpan di_luar dengan jarak ke sisi', function () {
    zonaPoligonJakarta();
    $kendaraan = kendaraanPoligon();
    [$customer, $penyewaan] = penyewaanBerlangsungPoligon($kendaraan);

    // Sekitar 4,4 km di selatan sisi bawah poligon (-6,21 ke -6,25).
    $this->actingAs($customer)
        ->postJson(route('customer.penyewaan.lokasi', $penyewaan), [
            'latitude' => -6.25,
            'longitude' => 106.815,
            'akurasi' => 10,
        ])
        ->assertOk()
        ->assertJsonPath('status_geofence', 'di_luar')
        ->assertJsonPath('peringatan', 'Kendaraan berada di luar area yang diizinkan.');

    $titik = PelacakanGps::sole();

    expect($titik->status_geofence)->toBe('di_luar')
        ->and((float) $titik->jarak_dari_pusat_meter)->toBeGreaterThan(4000)
        ->and((float) $titik->jarak_dari_pusat_meter)->toBeLessThan(5000);
});

test('admin membuat zona poligon valid dan poligon dua titik ditolak', function () {
    $admin = penggunaPoligon('admin');

    $this->actingAs($admin)
        ->post(route('admin.geofence.store'), [
            'nama' => 'Area Poligon Jakarta',
            'tipe' => 'poligon',
            // Dikirim sebagai JSON seperti input tersembunyi form.
            'poligon' => json_encode(titikPoligonJakarta()),
            'aktif' => 1,
            'keterangan' => 'Batas area operasional',
        ])
        ->assertRedirect(route('admin.geofence.index'));

    $zona = Geofence::sole();

    expect($zona->tipe)->toBe('poligon')
        ->and($zona->radius_meter)->toBeNull()
        ->and($zona->poligon)->toHaveCount(4)
        ->and((float) $zona->latitude)->toEqualWithDelta(-6.20, 0.0000001)
        ->and((float) $zona->longitude)->toEqualWithDelta(106.815, 0.0000001);

    $this->actingAs($admin)
        ->get(route('admin.geofence.index'))
        ->assertOk()
        ->assertSee('Poligon')
        ->assertSee('4 titik sudut');

    // Poligon kurang dari 3 titik sudut ditolak validasi.
    $this->actingAs($admin)
        ->post(route('admin.geofence.store'), [
            'nama' => 'Poligon Kurang Titik',
            'tipe' => 'poligon',
            'poligon' => json_encode([
                ['latitude' => -6.19, 'longitude' => 106.80],
                ['latitude' => -6.21, 'longitude' => 106.83],
            ]),
            'aktif' => 1,
        ])
        ->assertSessionHasErrors('poligon');

    expect(Geofence::count())->toBe(1);
});

test('perpindahan gps jauh dalam waktu singkat terdeteksi mencurigakan', function () {
    $kendaraan = kendaraanPoligon('Avanza Mencurigakan');
    [$customer, $penyewaan] = penyewaanBerlangsungPoligon($kendaraan);

    PelacakanGps::create([
        'kendaraan_id' => $kendaraan->id,
        'penyewaan_id' => $penyewaan->id,
        'latitude' => -6.20,
        'longitude' => 106.815,
        'status_anomali' => 'normal',
        'waktu_pelacakan' => now()->subMinute(),
    ]);

    // Berpindah sekitar 55 km hanya dalam 1 menit.
    $respons = $this->actingAs($customer)
        ->postJson(route('customer.penyewaan.lokasi', $penyewaan), [
            'latitude' => -6.70,
            'longitude' => 106.815,
            'akurasi' => 8,
        ])
        ->assertOk()
        ->assertJsonPath('status_anomali', 'mencurigakan');

    expect($respons->json('kecepatan_tersirat_kmh'))->toBeGreaterThan(180)
        ->and($respons->json('peringatan_anomali'))->toContain('tidak wajar');

    $titik = PelacakanGps::latest('id')->first();

    expect($titik->status_anomali)->toBe('mencurigakan')
        ->and((float) $titik->kecepatan_tersirat_kmh)->toBeGreaterThan(180)
        ->and($titik->alasan_anomali)->toContain('Kecepatan tersirat');

    // Admin melihat peringatan anomali di peta dan kartu dashboard.
    $admin = penggunaPoligon('admin');

    $this->actingAs($admin)
        ->get(route('admin.peta.index'))
        ->assertOk()
        ->assertSee('Peringatan anomali GPS')
        ->assertSee('Avanza Mencurigakan')
        ->assertSee('Mencurigakan');

    $this->actingAs($admin)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('Titik GPS Mencurigakan');
});

test('perpindahan gps wajar terdeteksi normal', function () {
    $kendaraan = kendaraanPoligon();
    [$customer, $penyewaan] = penyewaanBerlangsungPoligon($kendaraan);

    PelacakanGps::create([
        'kendaraan_id' => $kendaraan->id,
        'penyewaan_id' => $penyewaan->id,
        'latitude' => -6.20,
        'longitude' => 106.815,
        'status_anomali' => 'normal',
        'waktu_pelacakan' => now()->subMinutes(2),
    ]);

    // Berpindah sekitar 111 meter dalam 2 menit: wajar.
    $respons = $this->actingAs($customer)
        ->postJson(route('customer.penyewaan.lokasi', $penyewaan), [
            'latitude' => -6.199,
            'longitude' => 106.815,
            'akurasi' => 25,
        ])
        ->assertOk()
        ->assertJsonPath('status_anomali', 'normal')
        ->assertJsonPath('peringatan_anomali', null);

    expect($respons->json('kecepatan_tersirat_kmh'))->toBeLessThan(180);

    $titik = PelacakanGps::latest('id')->first();

    expect($titik->status_anomali)->toBe('normal')
        ->and($titik->alasan_anomali)->toBeNull();
});

test('zona lingkaran lama tetap bekerja setelah ada poligon', function () {
    $admin = penggunaPoligon('admin');

    // Permintaan tanpa field tipe tetap dianggap lingkaran.
    $this->actingAs($admin)
        ->post(route('admin.geofence.store'), [
            'nama' => 'Area Pool Jakarta',
            'latitude' => -6.20,
            'longitude' => 106.8166667,
            'radius_meter' => 5000,
            'aktif' => 1,
        ])
        ->assertRedirect(route('admin.geofence.index'));

    $zona = Geofence::sole();

    expect($zona->tipe)->toBe('lingkaran')
        ->and($zona->poligon)->toBeNull()
        ->and($zona->radius_meter)->toBe(5000);

    $kendaraan = kendaraanPoligon();
    [$customer, $penyewaan] = penyewaanBerlangsungPoligon($kendaraan);

    $this->actingAs($customer)
        ->postJson(route('customer.penyewaan.lokasi', $penyewaan), [
            'latitude' => -6.21,
            'longitude' => 106.82,
            'akurasi' => 12,
        ])
        ->assertOk()
        ->assertJsonPath('status_geofence', 'di_dalam')
        ->assertJsonPath('nama_geofence', 'Area Pool Jakarta');

    $titik = PelacakanGps::sole();

    expect((float) $titik->jarak_dari_pusat_meter)->toBeGreaterThan(0)
        ->and((float) $titik->jarak_dari_pusat_meter)->toBeLessThan(5000);
});
