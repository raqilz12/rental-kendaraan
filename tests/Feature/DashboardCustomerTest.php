<?php

use App\Models\Kendaraan;
use App\Models\PelacakanGps;
use App\Models\Pelanggan;
use App\Models\Pembayaran;
use App\Models\Penyewaan;
use App\Models\User;

// Helper khusus file ini; akhiran Dashboard agar tidak bentrok dengan
// helper test lain (Booking, Geofence, dan seterusnya).
function customerDashboard(string $nama = 'Customer Dashboard'): User
{
    $user = User::factory()->create(['role' => 'customer', 'name' => $nama]);

    Pelanggan::create([
        'user_id' => $user->id,
        'kode_pelanggan' => 'PLG-'.fake()->unique()->numerify('####'),
        'nama_lengkap' => $nama,
        'nik' => fake()->unique()->numerify('320101##########'),
        'nomor_hp' => '081234567890',
        'alamat' => 'Jl. Melati',
        'status' => 'aktif',
    ]);

    return $user;
}

function kendaraanDashboard(array $ubah = []): Kendaraan
{
    return Kendaraan::create(array_merge([
        'kode_kendaraan' => 'KDR-'.fake()->unique()->numerify('####'),
        'nama_kendaraan' => 'Avanza Dashboard',
        'jenis_kendaraan' => 'Mobil',
        'merek' => 'Toyota',
        'nomor_polisi' => fake()->unique()->bothify('B #### ??'),
        'tahun' => 2022,
        'transmisi' => 'Otomatis',
        'kapasitas_penumpang' => 7,
        'harga_sewa_harian' => 300000,
        'status' => 'tersedia',
    ], $ubah));
}

function penyewaanDashboard(Pelanggan $pelanggan, Kendaraan $kendaraan, array $ubah = []): Penyewaan
{
    return Penyewaan::create(array_merge([
        'kode_penyewaan' => 'SW-'.fake()->unique()->numerify('#####'),
        'pelanggan_id' => $pelanggan->id,
        'kendaraan_id' => $kendaraan->id,
        'tanggal_sewa' => now()->toDateString(),
        'tanggal_rencana_kembali' => now()->addDays(3)->toDateString(),
        'durasi_sewa' => 3,
        'harga_sewa_harian' => 300000,
        'total_biaya' => 900000,
        'status' => 'berlangsung',
    ], $ubah));
}

test('dashboard menampilkan penyewaan aktif dan sisa tagihan milik sendiri saja', function () {
    $customer = customerDashboard();
    $kendaraan = kendaraanDashboard(['status' => 'disewa']);
    $penyewaan = penyewaanDashboard($customer->pelanggan, $kendaraan);

    // Sudah dibayar berhasil 300 ribu dari total 900 ribu, dan ada bukti
    // QRIS menunggu verifikasi: sisa 600 ribu, status menunggu verifikasi.
    Pembayaran::create([
        'kode_pembayaran' => 'BYR-'.fake()->unique()->numerify('#####'),
        'penyewaan_id' => $penyewaan->id,
        'tanggal_pembayaran' => now(),
        'jumlah_bayar' => 300000,
        'metode_pembayaran' => 'qris',
        'status_pembayaran' => 'berhasil',
    ]);
    Pembayaran::create([
        'kode_pembayaran' => 'BYR-'.fake()->unique()->numerify('#####'),
        'penyewaan_id' => $penyewaan->id,
        'tanggal_pembayaran' => now(),
        'jumlah_bayar' => 600000,
        'metode_pembayaran' => 'qris',
        'bukti_pembayaran' => 'pembayaran/bukti-dashboard.jpg',
        'status_pembayaran' => 'menunggu',
    ]);

    PelacakanGps::create([
        'kendaraan_id' => $kendaraan->id,
        'penyewaan_id' => $penyewaan->id,
        'latitude' => -6.2,
        'longitude' => 106.8,
        'status_geofence' => 'di_dalam',
        'waktu_pelacakan' => now(),
    ]);

    // Penyewaan milik customer lain tidak boleh tampil.
    $customerLain = customerDashboard('Customer Lain Dashboard');
    $kendaraanLain = kendaraanDashboard([
        'nama_kendaraan' => 'Kendaraan Rahasia Lain',
        'status' => 'perawatan',
    ]);
    penyewaanDashboard($customerLain->pelanggan, $kendaraanLain, [
        'kode_penyewaan' => 'SW-MILIK-LAIN',
    ]);

    $this->actingAs($customer)
        ->get(route('customer.dashboard'))
        ->assertOk()
        ->assertSee('Avanza Dashboard')
        ->assertSee('Rp 900.000')
        ->assertSee('Rp 300.000')
        ->assertSee('Rp 600.000')
        ->assertSee('Menunggu Verifikasi')
        ->assertDontSee('Informasi Akun')
        ->assertDontSee('Pengembalian Terakhir')
        ->assertDontSee('Di dalam area')
        ->assertDontSee('SW-MILIK-LAIN')
        ->assertDontSee('Kendaraan Rahasia Lain');
});

test('katalog dashboard memuat kendaraan tersedia dan disewa, bukan perawatan', function () {
    $customer = customerDashboard();
    kendaraanDashboard(['nama_kendaraan' => 'Mobil Tersedia Dashboard', 'status' => 'tersedia']);
    kendaraanDashboard(['nama_kendaraan' => 'Mobil Disewa Dashboard', 'status' => 'disewa']);
    kendaraanDashboard(['nama_kendaraan' => 'Mobil Perawatan Dashboard', 'status' => 'perawatan']);

    $this->actingAs($customer)
        ->get(route('customer.dashboard'))
        ->assertOk()
        ->assertSee('Mobil Tersedia Dashboard')
        ->assertSee('Mobil Disewa Dashboard')
        ->assertSee('Sedang Disewa')
        ->assertDontSee('Mobil Perawatan Dashboard');
});

test('detail kendaraan tampil tanpa nomor polisi dan tanpa nama penyewa lain', function () {
    $customer = customerDashboard();
    $kendaraan = kendaraanDashboard([
        'nama_kendaraan' => 'Innova Detail Dashboard',
        'nomor_polisi' => 'B 1234 XYZ',
        'status' => 'disewa',
    ]);

    $penyewaLain = customerDashboard('Penyewa Rahasia Dashboard');
    penyewaanDashboard($penyewaLain->pelanggan, $kendaraan, [
        'tanggal_sewa' => now()->addDays(5)->toDateString(),
        'tanggal_rencana_kembali' => now()->addDays(7)->toDateString(),
        'status' => 'dikonfirmasi',
    ]);

    $this->actingAs($customer)
        ->get(route('customer.kendaraan.show', $kendaraan))
        ->assertOk()
        ->assertSee('Innova Detail Dashboard')
        ->assertSee(now()->addDays(5)->format('d/m/Y'))
        ->assertSee(now()->addDays(7)->format('d/m/Y'))
        ->assertSee('Pesan Kendaraan Ini')
        ->assertDontSee('B 1234 XYZ')
        ->assertDontSee('Penyewa Rahasia Dashboard');
});

test('detail kendaraan perawatan boleh dilihat tetapi tidak dapat dipesan', function () {
    $customer = customerDashboard();
    $kendaraan = kendaraanDashboard([
        'nama_kendaraan' => 'Mobil Bengkel Dashboard',
        'status' => 'perawatan',
    ]);

    $this->actingAs($customer)
        ->get(route('customer.kendaraan.show', $kendaraan))
        ->assertOk()
        ->assertSee('Mobil Bengkel Dashboard')
        ->assertSee('tidak dapat dipesan')
        ->assertDontSee('Pesan Kendaraan Ini');
});

test('admin dan petugas ditolak dari dashboard dan detail customer', function (string $role) {
    $pengguna = User::factory()->create(['role' => $role]);
    $kendaraan = kendaraanDashboard();

    $this->actingAs($pengguna)
        ->get(route('customer.dashboard'))
        ->assertForbidden();

    $this->actingAs($pengguna)
        ->get(route('customer.kendaraan.show', $kendaraan))
        ->assertForbidden();
})->with(['admin', 'petugas']);

test('tamu diarahkan ke login dari dashboard dan detail customer', function () {
    $kendaraan = kendaraanDashboard();

    $this->get(route('customer.dashboard'))->assertRedirect(route('login'));
    $this->get(route('customer.kendaraan.show', $kendaraan))->assertRedirect(route('login'));
});

test('customer tanpa profil pelanggan tetap dapat membuka dashboard', function () {
    $customer = User::factory()->create(['role' => 'customer']);
    kendaraanDashboard(['nama_kendaraan' => 'Mobil Katalog Tanpa Profil']);

    $this->actingAs($customer)
        ->get(route('customer.dashboard'))
        ->assertOk()
        ->assertSee('Profil pelanggan belum terhubung')
        ->assertSee('Mobil Katalog Tanpa Profil');
});
