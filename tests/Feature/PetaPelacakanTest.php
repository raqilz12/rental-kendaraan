<?php

use App\Models\Kendaraan;
use App\Models\PelacakanGps;
use App\Models\Pelanggan;
use App\Models\Penyewaan;
use App\Models\User;
use Illuminate\Support\Facades\Route;

// Helper khusus file ini; akhiran Peta agar tidak bentrok
// dengan helper di file test lain.
function penggunaPeta(string $role): User
{
    return User::factory()->create(['role' => $role]);
}

function kendaraanPeta(string $nama = 'Avanza Peta', string $status = 'disewa'): Kendaraan
{
    return Kendaraan::create([
        'kode_kendaraan' => 'KDR-'.fake()->unique()->numerify('####'),
        'nama_kendaraan' => $nama,
        'jenis_kendaraan' => 'Mobil',
        'merek' => 'Toyota',
        'nomor_polisi' => fake()->unique()->bothify('B #### ??'),
        'tahun' => 2022,
        'harga_sewa_harian' => 300000,
        'status' => $status,
    ]);
}

function penyewaanPeta(Kendaraan $kendaraan, string $namaPelanggan = 'Pelanggan Peta'): Penyewaan
{
    $pelanggan = Pelanggan::create([
        'kode_pelanggan' => 'PLG-'.fake()->unique()->numerify('####'),
        'nama_lengkap' => $namaPelanggan,
        'nik' => fake()->unique()->numerify('320101##########'),
        'nomor_hp' => '081234567890',
        'alamat' => 'Jl. Melati',
        'status' => 'aktif',
    ]);

    return Penyewaan::create([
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
}

function titikGpsPeta(
    Kendaraan $kendaraan,
    ?Penyewaan $penyewaan,
    float $latitude,
    float $longitude,
    int $menitLalu = 0,
): PelacakanGps {
    return PelacakanGps::create([
        'kendaraan_id' => $kendaraan->id,
        'penyewaan_id' => $penyewaan?->id,
        'latitude' => $latitude,
        'longitude' => $longitude,
        'kecepatan' => 8.33,
        'akurasi' => 12,
        'waktu_pelacakan' => now()->subMinutes($menitLalu),
    ]);
}

test('admin dan petugas dapat membuka peta dan melihat kendaraan ber-GPS', function (string $role) {
    $kendaraan = kendaraanPeta('Avanza Ber-GPS');
    $penyewaan = penyewaanPeta($kendaraan, 'Budi Pelanggan Peta');
    titikGpsPeta($kendaraan, $penyewaan, -6.2000000, 106.8166667, 5);
    titikGpsPeta($kendaraan, $penyewaan, -6.2100000, 106.8200000, 0);

    $this->actingAs(penggunaPeta($role))
        ->get(route('admin.peta.index'))
        ->assertOk()
        ->assertSee('Peta Pelacakan Kendaraan')
        ->assertSee('Avanza Ber-GPS')
        ->assertSee($kendaraan->nomor_polisi)
        ->assertSee('Budi Pelanggan Peta')
        ->assertSee($penyewaan->kode_penyewaan)
        ->assertSee('-6.2100000');
})->with(['admin', 'petugas']);

test('customer ditolak dan tamu diarahkan ke login saat membuka peta', function () {
    $kendaraan = kendaraanPeta();

    $this->actingAs(penggunaPeta('customer'))
        ->get(route('admin.peta.index'))
        ->assertForbidden();

    $this->actingAs(penggunaPeta('customer'))
        ->get(route('admin.peta.riwayat', $kendaraan))
        ->assertForbidden();

    auth()->logout();

    $this->get(route('admin.peta.index'))
        ->assertRedirect(route('login'));
});

test('kendaraan tanpa GPS tampil sebagai lokasi belum tersedia', function () {
    kendaraanPeta('Innova Tanpa GPS', 'tersedia');

    $this->actingAs(penggunaPeta('admin'))
        ->get(route('admin.peta.index'))
        ->assertOk()
        ->assertSee('Innova Tanpa GPS')
        ->assertSee('Lokasi kendaraan belum tersedia')
        ->assertSee('Lokasi belum tersedia');
});

test('riwayat menampilkan titik dan filter penyewaan bekerja', function () {
    $kendaraan = kendaraanPeta('Avanza Riwayat');
    $penyewaanSatu = penyewaanPeta($kendaraan, 'Pelanggan Satu Peta');
    $penyewaanDua = penyewaanPeta($kendaraan, 'Pelanggan Dua Peta');

    titikGpsPeta($kendaraan, $penyewaanSatu, -6.1111111, 106.1111111, 20);
    titikGpsPeta($kendaraan, $penyewaanSatu, -6.1212121, 106.1212121, 10);
    titikGpsPeta($kendaraan, $penyewaanDua, -6.2222222, 106.2222222, 0);

    $petugas = penggunaPeta('petugas');

    $this->actingAs($petugas)
        ->get(route('admin.peta.riwayat', $kendaraan))
        ->assertOk()
        ->assertSee('Avanza Riwayat')
        ->assertSee('-6.1111111')
        ->assertSee('-6.2222222');

    $this->actingAs($petugas)
        ->get(route('admin.peta.riwayat', [
            'kendaraan' => $kendaraan,
            'penyewaan_id' => $penyewaanSatu->id,
        ]))
        ->assertOk()
        ->assertSee('-6.1111111')
        ->assertSee('-6.1212121')
        ->assertDontSee('-6.2222222');
});

test('riwayat kendaraan lain tidak bocor dan filter penyewaan kendaraan lain ditolak', function () {
    $kendaraan = kendaraanPeta('Avanza Utama');
    $kendaraanLain = kendaraanPeta('Brio Lain');
    $penyewaan = penyewaanPeta($kendaraan);
    $penyewaanLain = penyewaanPeta($kendaraanLain);

    titikGpsPeta($kendaraan, $penyewaan, -6.3333333, 106.3333333, 0);
    titikGpsPeta($kendaraanLain, $penyewaanLain, -6.4444444, 106.4444444, 0);

    $admin = penggunaPeta('admin');

    $this->actingAs($admin)
        ->get(route('admin.peta.riwayat', $kendaraan))
        ->assertOk()
        ->assertSee('-6.3333333')
        ->assertDontSee('-6.4444444')
        ->assertDontSee('Brio Lain');

    $this->actingAs($admin)
        ->get(route('admin.peta.riwayat', [
            'kendaraan' => $kendaraan,
            'penyewaan_id' => $penyewaanLain->id,
        ]))
        ->assertNotFound();
});

test('route kirim lokasi customer memakai throttle', function () {
    $route = Route::getRoutes()->getByName('customer.penyewaan.lokasi');

    expect($route)->not->toBeNull()
        ->and($route->gatherMiddleware())->toContain('throttle:12,1');
});
