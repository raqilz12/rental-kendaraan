<?php

use App\Models\Kendaraan;
use App\Models\Pelanggan;
use App\Models\Penyewaan;
use App\Models\User;
use Carbon\Carbon;

// Helper khusus file ini; akhiran PetugasDash agar tidak bentrok
// dengan helper di file test lain.
function penggunaPetugasDash(string $role): User
{
    return User::factory()->create(['role' => $role]);
}

function kendaraanPetugasDash(array $ubah = []): Kendaraan
{
    return Kendaraan::create(array_merge([
        'kode_kendaraan' => 'KDR-'.fake()->unique()->numerify('####'),
        'nama_kendaraan' => 'Avanza',
        'jenis_kendaraan' => 'Mobil',
        'merek' => 'Toyota',
        'nomor_polisi' => fake()->unique()->bothify('B #### ??'),
        'tahun' => 2022,
        'transmisi' => 'manual',
        'kapasitas_penumpang' => 7,
        'harga_sewa_harian' => 300000,
        'status' => 'tersedia',
    ], $ubah));
}

function penyewaanPetugasDash(array $ubah = []): Penyewaan
{
    $hariIni = Carbon::now('Asia/Jakarta');

    return Penyewaan::create(array_merge([
        'kode_penyewaan' => 'SW-'.fake()->unique()->numerify('#####'),
        'pelanggan_id' => Pelanggan::create([
            'kode_pelanggan' => 'PLG-'.fake()->unique()->numerify('####'),
            'nama_lengkap' => 'Budi Santoso',
            'nik' => fake()->unique()->numerify('320101##########'),
            'nomor_hp' => '081234567890',
            'alamat' => 'Jl. Melati',
            'status' => 'aktif',
        ])->id,
        'kendaraan_id' => kendaraanPetugasDash(['status' => 'disewa'])->id,
        'tanggal_sewa' => $hariIni->toDateString(),
        'tanggal_rencana_kembali' => $hariIni->copy()->addDays(2)->toDateString(),
        'durasi_sewa' => 2,
        'harga_sewa_harian' => 300000,
        'total_biaya' => 600000,
        'status' => 'dikonfirmasi',
    ], $ubah));
}

test('dashboard petugas menampilkan tugas hari ini unit tersedia dan dokumentasi belum lengkap', function () {
    $petugas = penggunaPetugasDash('petugas');
    $hariIni = Carbon::now('Asia/Jakarta');

    kendaraanPetugasDash(['nama_kendaraan' => 'Innova Siap Jalan']);
    kendaraanPetugasDash(['nama_kendaraan' => 'Unit Sedang Servis', 'status' => 'perawatan']);

    // Serah terima hari ini + dokumentasi sebelum belum ada.
    $serahTerima = penyewaanPetugasDash(['kode_penyewaan' => 'SW-SERAH1']);

    // Pengembalian terlambat.
    penyewaanPetugasDash([
        'kode_penyewaan' => 'SW-TELAT1',
        'status' => 'berlangsung',
        'tanggal_sewa' => $hariIni->copy()->subDays(3)->toDateString(),
        'tanggal_rencana_kembali' => $hariIni->copy()->subDay()->toDateString(),
    ]);

    // Menunggu konfirmasi.
    penyewaanPetugasDash(['kode_penyewaan' => 'SW-TUNGGU1', 'status' => 'menunggu']);

    $this->actingAs($petugas)
        ->get(route('petugas.dashboard'))
        ->assertOk()
        ->assertSee('Petugas Operasional')
        ->assertSee('Unit Tersedia')
        ->assertSee('Unit Perawatan')
        ->assertSee('Penyewaan Berlangsung')
        ->assertSee('Tugas Hari Ini')
        ->assertSee('Serah Terima Hari Ini')
        ->assertSee('SW-SERAH1')
        ->assertSee('Pengembalian Hari Ini')
        ->assertSee('SW-TELAT1')
        ->assertSee('Terlambat')
        ->assertSee('Menunggu Konfirmasi')
        ->assertSee('SW-TUNGGU1')
        ->assertSee('Dokumentasi Belum Lengkap')
        ->assertSee('Foto Sebelum')
        ->assertSee('Innova Siap Jalan')
        ->assertDontSee('Unit Sedang Servis')
        ->assertDontSee('Pendapatan')
        ->assertDontSee('Total Pelanggan');
});

test('admin dan customer ditolak dari dashboard petugas, tamu ke login', function () {
    $this->actingAs(penggunaPetugasDash('admin'))
        ->get(route('petugas.dashboard'))
        ->assertForbidden();

    $this->actingAs(penggunaPetugasDash('customer'))
        ->get(route('petugas.dashboard'))
        ->assertForbidden();

    auth()->logout();

    $this->get(route('petugas.dashboard'))
        ->assertRedirect(route('login'));
});
