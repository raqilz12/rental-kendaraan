<?php

use App\Models\Geofence;
use App\Models\Kendaraan;
use App\Models\PelacakanGps;
use App\Models\Pelanggan;
use App\Models\Penyewaan;
use App\Models\User;
use App\Services\GeofencingLayanan;

// Helper khusus file ini; akhiran Geofence agar tidak bentrok
// dengan helper di file test lain.
function penggunaGeofence(string $role): User
{
    return User::factory()->create(['role' => $role]);
}

function kendaraanGeofence(string $nama = 'Avanza Geofence'): Kendaraan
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
function penyewaanBerlangsungGeofence(Kendaraan $kendaraan): array
{
    $customer = penggunaGeofence('customer');

    $pelanggan = Pelanggan::create([
        'user_id' => $customer->id,
        'kode_pelanggan' => 'PLG-'.fake()->unique()->numerify('####'),
        'nama_lengkap' => 'Pelanggan Geofence',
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

function zonaGeofence(array $atribut = []): Geofence
{
    return Geofence::create(array_merge([
        'nama' => 'Area Pool Jakarta',
        'latitude' => -6.2000000,
        'longitude' => 106.8166667,
        'radius_meter' => 5000,
        'aktif' => true,
    ], $atribut));
}

test('haversine menghitung jarak dua titik yang dikenal', function () {
    $layanan = app(GeofencingLayanan::class);

    // Satu derajat bujur di khatulistiwa = 2 x pi x 6.371.000 / 360
    // = kurang lebih 111.195 meter.
    expect($layanan->hitungJarakMeter(0, 0, 0, 1))
        ->toBeGreaterThan(111000)
        ->toBeLessThan(111400)
        ->and($layanan->hitungJarakMeter(0, 0, 1, 0))
        ->toBeGreaterThan(111000)
        ->toBeLessThan(111400)
        ->and($layanan->hitungJarakMeter(-6.2, 106.8166667, -6.2, 106.8166667))
        ->toBeLessThan(0.01);
});

test('gps customer di dalam zona tersimpan di_dalam beserta jaraknya', function () {
    $zona = zonaGeofence();
    $kendaraan = kendaraanGeofence();
    [$customer, $penyewaan] = penyewaanBerlangsungGeofence($kendaraan);

    $this->actingAs($customer)
        ->postJson(route('customer.penyewaan.lokasi', $penyewaan), [
            'latitude' => -6.2100000,
            'longitude' => 106.8200000,
            'kecepatan' => 30,
            'akurasi' => 12,
        ])
        ->assertOk()
        ->assertJsonPath('status_geofence', 'di_dalam')
        ->assertJsonPath('nama_geofence', 'Area Pool Jakarta')
        ->assertJsonPath('peringatan', null);

    $titik = PelacakanGps::sole();

    expect($titik->geofence_id)->toBe($zona->id)
        ->and($titik->status_geofence)->toBe('di_dalam')
        ->and((float) $titik->jarak_dari_pusat_meter)->toBeGreaterThan(0)
        ->and((float) $titik->jarak_dari_pusat_meter)->toBeLessThan(5000);
});

test('gps customer di luar zona tersimpan di_luar dan respons memberi peringatan', function () {
    $zona = zonaGeofence();
    $kendaraan = kendaraanGeofence();
    [$customer, $penyewaan] = penyewaanBerlangsungGeofence($kendaraan);

    $this->actingAs($customer)
        ->postJson(route('customer.penyewaan.lokasi', $penyewaan), [
            'latitude' => -6.3000000,
            'longitude' => 106.9000000,
            'akurasi' => 15,
        ])
        ->assertOk()
        ->assertJsonPath('status_geofence', 'di_luar')
        ->assertJsonPath('nama_geofence', 'Area Pool Jakarta')
        ->assertJsonPath('peringatan', 'Kendaraan berada di luar area yang diizinkan.');

    $titik = PelacakanGps::sole();

    expect($titik->geofence_id)->toBe($zona->id)
        ->and($titik->status_geofence)->toBe('di_luar')
        ->and((float) $titik->jarak_dari_pusat_meter)->toBeGreaterThan(5000);
});

test('tanpa geofence aktif gps tetap tersimpan dengan status null', function () {
    zonaGeofence(['aktif' => false]);
    $kendaraan = kendaraanGeofence();
    [$customer, $penyewaan] = penyewaanBerlangsungGeofence($kendaraan);

    $this->actingAs($customer)
        ->postJson(route('customer.penyewaan.lokasi', $penyewaan), [
            'latitude' => -6.3000000,
            'longitude' => 106.9000000,
        ])
        ->assertOk()
        ->assertJsonPath('status_geofence', null)
        ->assertJsonPath('jarak_dari_pusat_meter', null)
        ->assertJsonPath('nama_geofence', null);

    $titik = PelacakanGps::sole();

    expect($titik->geofence_id)->toBeNull()
        ->and($titik->status_geofence)->toBeNull()
        ->and($titik->jarak_dari_pusat_meter)->toBeNull();
});

test('titik di dalam salah satu dari beberapa zona aktif dianggap di dalam area', function () {
    zonaGeofence();
    $zonaKedua = zonaGeofence([
        'nama' => 'Area Depok',
        'latitude' => -6.4000000,
        'longitude' => 106.8000000,
        'radius_meter' => 3000,
    ]);
    $kendaraan = kendaraanGeofence();
    [$customer, $penyewaan] = penyewaanBerlangsungGeofence($kendaraan);

    $this->actingAs($customer)
        ->postJson(route('customer.penyewaan.lokasi', $penyewaan), [
            'latitude' => -6.4050000,
            'longitude' => 106.8050000,
        ])
        ->assertOk()
        ->assertJsonPath('status_geofence', 'di_dalam')
        ->assertJsonPath('nama_geofence', 'Area Depok');

    expect(PelacakanGps::sole()->geofence_id)->toBe($zonaKedua->id);
});

test('admin dapat mengelola geofence termasuk aktif nonaktif dan hapus', function () {
    $admin = penggunaGeofence('admin');

    $this->actingAs($admin)
        ->post(route('admin.geofence.store'), [
            'nama' => 'Area Pool Jakarta',
            'latitude' => -6.2,
            'longitude' => 106.8166667,
            'radius_meter' => 5000,
            'aktif' => 1,
            'keterangan' => 'Radius operasional pool',
        ])
        ->assertRedirect(route('admin.geofence.index'));

    $zona = Geofence::sole();

    expect($zona->aktif)->toBeTrue()
        ->and($zona->radius_meter)->toBe(5000);

    $this->actingAs($admin)
        ->put(route('admin.geofence.update', $zona), [
            'nama' => 'Area Pool Jakarta Pusat',
            'latitude' => -6.21,
            'longitude' => 106.82,
            'radius_meter' => 7500,
            'aktif' => 1,
        ])
        ->assertRedirect(route('admin.geofence.index'));

    expect($zona->fresh()->nama)->toBe('Area Pool Jakarta Pusat')
        ->and($zona->fresh()->radius_meter)->toBe(7500);

    $this->actingAs($admin)
        ->post(route('admin.geofence.toggle-aktif', $zona))
        ->assertRedirect();

    expect($zona->fresh()->aktif)->toBeFalse();

    // Radius di bawah batas minimum ditolak validasi.
    $this->actingAs($admin)
        ->post(route('admin.geofence.store'), [
            'nama' => 'Zona Terlalu Kecil',
            'latitude' => -6.2,
            'longitude' => 106.8166667,
            'radius_meter' => 50,
            'aktif' => 1,
        ])
        ->assertSessionHasErrors('radius_meter');

    $this->actingAs($admin)
        ->delete(route('admin.geofence.destroy', $zona))
        ->assertRedirect(route('admin.geofence.index'));

    expect(Geofence::count())->toBe(0);
});

test('petugas hanya dapat melihat geofence dan customer ditolak', function () {
    $zona = zonaGeofence();
    $petugas = penggunaGeofence('petugas');

    $this->actingAs($petugas)
        ->get(route('admin.geofence.index'))
        ->assertOk()
        ->assertSee('Area Pool Jakarta');

    $this->actingAs($petugas)
        ->get(route('admin.geofence.show', $zona))
        ->assertOk()
        ->assertSee('Area Pool Jakarta');

    $this->actingAs($petugas)
        ->get(route('admin.geofence.create'))
        ->assertForbidden();

    $this->actingAs($petugas)
        ->post(route('admin.geofence.store'), [
            'nama' => 'Zona Petugas',
            'latitude' => -6.2,
            'longitude' => 106.8166667,
            'radius_meter' => 5000,
            'aktif' => 1,
        ])
        ->assertForbidden();

    $this->actingAs($petugas)
        ->get(route('admin.geofence.edit', $zona))
        ->assertForbidden();

    $this->actingAs($petugas)
        ->post(route('admin.geofence.toggle-aktif', $zona))
        ->assertForbidden();

    $this->actingAs($petugas)
        ->delete(route('admin.geofence.destroy', $zona))
        ->assertForbidden();

    $this->actingAs(penggunaGeofence('customer'))
        ->get(route('admin.geofence.index'))
        ->assertForbidden();

    expect(Geofence::count())->toBe(1)
        ->and($zona->fresh()->aktif)->toBeTrue();
});

test('peta menampilkan peringatan kendaraan di luar area', function () {
    $zona = zonaGeofence();
    $kendaraan = kendaraanGeofence('Avanza Di Luar');
    [, $penyewaan] = penyewaanBerlangsungGeofence($kendaraan);

    PelacakanGps::create([
        'kendaraan_id' => $kendaraan->id,
        'penyewaan_id' => $penyewaan->id,
        'geofence_id' => $zona->id,
        'latitude' => -6.3000000,
        'longitude' => 106.9000000,
        'akurasi' => 15,
        'jarak_dari_pusat_meter' => 14321.50,
        'status_geofence' => 'di_luar',
        'waktu_pelacakan' => now(),
    ]);

    $this->actingAs(penggunaGeofence('admin'))
        ->get(route('admin.peta.index'))
        ->assertOk()
        ->assertSee('Peringatan geofence')
        ->assertSee('Avanza Di Luar')
        ->assertSee('Di luar area')
        ->assertSee('Area Pool Jakarta');

    $this->actingAs(penggunaGeofence('admin'))
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('Kendaraan di Luar Area Geofence');
});
