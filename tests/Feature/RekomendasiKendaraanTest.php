<?php

use App\Models\Kendaraan;
use App\Models\Pelanggan;
use App\Models\Penyewaan;
use App\Models\User;

// Helper khusus file ini; akhiran Rekomendasi agar tidak bentrok
// dengan helper test lain.
function customerRekomendasi(): User
{
    $user = User::factory()->create(['role' => 'customer', 'name' => 'Customer Rekomendasi']);

    Pelanggan::create([
        'user_id' => $user->id,
        'kode_pelanggan' => 'PLG-'.fake()->unique()->numerify('####'),
        'nama_lengkap' => 'Customer Rekomendasi',
        'nik' => fake()->unique()->numerify('320101##########'),
        'nomor_hp' => '081234567890',
        'alamat' => 'Jl. Kenanga',
        'status' => 'aktif',
    ]);

    return $user;
}

function kendaraanRekomendasi(array $ubah = []): Kendaraan
{
    return Kendaraan::create(array_merge([
        'kode_kendaraan' => 'KDR-'.fake()->unique()->numerify('####'),
        'nama_kendaraan' => 'Kendaraan Rekomendasi',
        'jenis_kendaraan' => 'Mobil',
        'merek' => 'Toyota',
        'nomor_polisi' => fake()->unique()->bothify('B #### ??'),
        'tahun' => 2022,
        'transmisi' => 'Otomatis',
        'kapasitas_penumpang' => 5,
        'harga_sewa_harian' => 200000,
        'status' => 'tersedia',
    ], $ubah));
}

function penyewaanRekomendasi(Kendaraan $kendaraan, array $ubah = []): Penyewaan
{
    $pelanggan = Pelanggan::first() ?? Pelanggan::create([
        'kode_pelanggan' => 'PLG-'.fake()->unique()->numerify('####'),
        'nama_lengkap' => 'Penyewa Rekomendasi',
        'nik' => fake()->unique()->numerify('320101##########'),
        'nomor_hp' => '081234567890',
        'alamat' => 'Jl. Kenanga',
        'status' => 'aktif',
    ]);

    return Penyewaan::create(array_merge([
        'kode_penyewaan' => 'SW-'.fake()->unique()->numerify('#####'),
        'pelanggan_id' => $pelanggan->id,
        'kendaraan_id' => $kendaraan->id,
        'tanggal_sewa' => now()->subDays(10)->toDateString(),
        'tanggal_rencana_kembali' => now()->subDays(8)->toDateString(),
        'durasi_sewa' => 3,
        'harga_sewa_harian' => $kendaraan->harga_sewa_harian,
        'total_biaya' => $kendaraan->harga_sewa_harian * 3,
        'status' => 'selesai',
    ], $ubah));
}

test('kendaraan pas murah dan populer peringkat di atas yang mahal berlebih', function () {
    $customer = customerRekomendasi();

    $pas = kendaraanRekomendasi(['nama_kendaraan' => 'Pas Murah Rekomendasi']);
    penyewaanRekomendasi($pas);
    penyewaanRekomendasi($pas);
    penyewaanRekomendasi($pas);

    kendaraanRekomendasi([
        'nama_kendaraan' => 'Mahal Berlebih Rekomendasi',
        'kapasitas_penumpang' => 12,
        'harga_sewa_harian' => 600000,
    ]);

    $this->actingAs($customer)
        ->get(route('customer.rekomendasi.index', ['penumpang' => 5]))
        ->assertOk()
        ->assertSeeInOrder(['Pas Murah Rekomendasi', 'Mahal Berlebih Rekomendasi'])
        ->assertSee('Skor total');
});

test('kapasitas kurang dan kendaraan perawatan tidak tampil', function () {
    $customer = customerRekomendasi();

    kendaraanRekomendasi(['nama_kendaraan' => 'Muat Rekomendasi']);
    kendaraanRekomendasi(['nama_kendaraan' => 'Kecil Rekomendasi', 'kapasitas_penumpang' => 2]);
    kendaraanRekomendasi(['nama_kendaraan' => 'Rawat Rekomendasi', 'status' => 'perawatan']);

    $this->actingAs($customer)
        ->get(route('customer.rekomendasi.index', ['penumpang' => 5]))
        ->assertOk()
        ->assertSee('Muat Rekomendasi')
        ->assertDontSee('Kecil Rekomendasi')
        ->assertDontSee('Rawat Rekomendasi');
});

test('tanggal bentrok memberi skor ketersediaan nol dan badge bentrok', function () {
    $customer = customerRekomendasi();
    $kendaraan = kendaraanRekomendasi(['nama_kendaraan' => 'Bentrok Rekomendasi']);

    penyewaanRekomendasi($kendaraan, [
        'status' => 'dikonfirmasi',
        'tanggal_sewa' => now()->addDays(2)->toDateString(),
        'tanggal_rencana_kembali' => now()->addDays(4)->toDateString(),
    ]);

    $this->actingAs($customer)
        ->get(route('customer.rekomendasi.index', [
            'penumpang' => 5,
            'tanggal_mulai' => now()->addDays(3)->toDateString(),
            'tanggal_selesai' => now()->addDays(5)->toDateString(),
        ]))
        ->assertOk()
        ->assertSee('Bentrok Rekomendasi')
        ->assertSee('Bentrok jadwal')
        ->assertSee('Ketersediaan: 0,0/25');
});

test('harga di atas budget ditandai melebihi budget', function () {
    $customer = customerRekomendasi();
    kendaraanRekomendasi(['nama_kendaraan' => 'Mahal Rekomendasi', 'harga_sewa_harian' => 500000]);

    $this->actingAs($customer)
        ->get(route('customer.rekomendasi.index', ['penumpang' => 5, 'budget' => 300000]))
        ->assertOk()
        ->assertSee('Mahal Rekomendasi')
        ->assertSee('Melebihi budget');
});

test('admin dan petugas ditolak, tamu diarahkan ke login', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $petugas = User::factory()->create(['role' => 'petugas']);

    $this->actingAs($admin)->get(route('customer.rekomendasi.index'))->assertForbidden();
    $this->actingAs($petugas)->get(route('customer.rekomendasi.index'))->assertForbidden();

    auth()->logout();
    $this->get(route('customer.rekomendasi.index'))->assertRedirect(route('login'));
});
