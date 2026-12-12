<?php

use App\Models\Kendaraan;
use App\Models\User;

function buatKendaraanHomepage(array $ubah = []): Kendaraan
{
    return Kendaraan::create(array_merge([
        'kode_kendaraan' => 'KDR-'.fake()->unique()->numerify('####'),
        'nama_kendaraan' => 'Avanza',
        'jenis_kendaraan' => 'Mobil',
        'merek' => 'Toyota',
        'nomor_polisi' => fake()->unique()->bothify('B #### ??'),
        'tahun' => 2022,
        'transmisi' => 'Manual',
        'kapasitas_penumpang' => 7,
        'harga_sewa_harian' => 300000,
        'status' => 'tersedia',
    ], $ubah));
}

test('tamu dapat membuka homepage dan melihat katalog kendaraan tersedia', function () {
    buatKendaraanHomepage(['nama_kendaraan' => 'Avanza Homepage']);

    $this->get('/')
        ->assertOk()
        ->assertSee('RENTALKU')
        ->assertSee('Kendaraan Tersedia')
        ->assertSee('Avanza Homepage')
        ->assertSee('Rp 300.000')
        ->assertSee('0822-1081-8086');
});

test('kendaraan yang disewa atau dalam perawatan tidak tampil di katalog publik', function () {
    buatKendaraanHomepage(['nama_kendaraan' => 'Mobil Tersedia']);
    buatKendaraanHomepage(['nama_kendaraan' => 'Mobil Disewa', 'status' => 'disewa']);
    buatKendaraanHomepage(['nama_kendaraan' => 'Mobil Perawatan', 'status' => 'perawatan']);

    $this->get('/')
        ->assertOk()
        ->assertSee('Mobil Tersedia')
        ->assertDontSee('Mobil Disewa')
        ->assertDontSee('Mobil Perawatan');
});

test('homepage menampilkan empty state bila tidak ada kendaraan tersedia', function () {
    $this->get('/')
        ->assertOk()
        ->assertSee('Belum ada kendaraan yang tersedia saat ini.');
});

test('customer yang sudah login diarahkan ke dashboard customer dari homepage', function () {
    $customer = User::factory()->create(['role' => 'customer']);

    $this->actingAs($customer)
        ->get('/')
        ->assertRedirect(route('customer.dashboard'));
});

test('admin yang sudah login diarahkan ke dashboard admin dari homepage', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)
        ->get('/')
        ->assertRedirect(route('admin.dashboard'));
});
