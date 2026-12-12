<?php

use App\Models\Kendaraan;
use App\Models\Pelanggan;
use App\Models\Pembayaran;
use App\Models\PengaturanQris;
use App\Models\Penyewaan;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

// Helper khusus file ini; akhiran Qris agar tidak bentrok dengan
// helper di file test lain.

/**
 * @return array{0: User, 1: Pelanggan}
 */
function customerQris(): array
{
    $customer = User::factory()->create(['role' => 'customer']);

    $pelanggan = Pelanggan::create([
        'user_id' => $customer->id,
        'kode_pelanggan' => 'PLG-'.fake()->unique()->numerify('####'),
        'nama_lengkap' => 'Pelanggan Qris',
        'nik' => fake()->unique()->numerify('320101##########'),
        'nomor_hp' => '081234567890',
        'alamat' => 'Jl. Kenanga',
        'status' => 'aktif',
    ]);

    return [$customer, $pelanggan];
}

function pembayaranQris(Pelanggan $pelanggan, array $ubah = []): Pembayaran
{
    $kendaraan = Kendaraan::create([
        'kode_kendaraan' => 'KDR-'.fake()->unique()->numerify('####'),
        'nama_kendaraan' => 'Innova Qris',
        'jenis_kendaraan' => 'Mobil',
        'merek' => 'Toyota',
        'nomor_polisi' => fake()->unique()->bothify('B #### ??'),
        'tahun' => 2023,
        'harga_sewa_harian' => 400000,
        'status' => 'tersedia',
    ]);

    $penyewaan = Penyewaan::create([
        'kode_penyewaan' => 'SW-'.fake()->unique()->numerify('#####'),
        'pelanggan_id' => $pelanggan->id,
        'kendaraan_id' => $kendaraan->id,
        'tanggal_sewa' => '2026-12-20',
        'tanggal_rencana_kembali' => '2026-12-21',
        'durasi_sewa' => 1,
        'harga_sewa_harian' => 400000,
        'total_biaya' => 400000,
        'status' => 'dikonfirmasi',
    ]);

    return Pembayaran::create(array_merge([
        'kode_pembayaran' => 'BYR-'.fake()->unique()->numerify('#####'),
        'penyewaan_id' => $penyewaan->id,
        'tanggal_pembayaran' => now(),
        'jumlah_bayar' => 400000,
        'metode_pembayaran' => 'qris',
        'status_pembayaran' => 'menunggu',
    ], $ubah));
}

test('admin menyimpan pengaturan qris merchant beserta gambar', function () {
    Storage::fake('public');
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)
        ->get(route('admin.pengaturan-qris.edit'))
        ->assertOk()
        ->assertSee('Pengaturan QRIS');

    $this->actingAs($admin)
        ->put(route('admin.pengaturan-qris.update'), [
            'nama_merchant' => 'RENTALKU Merchant',
            'gambar_qris' => UploadedFile::fake()->image('qris-merchant.png'),
            'keterangan' => 'Pastikan nama merchant RENTALKU.',
        ])
        ->assertRedirect(route('admin.pengaturan-qris.edit'));

    $pengaturan = PengaturanQris::sole();

    expect($pengaturan->nama_merchant)->toBe('RENTALKU Merchant')
        ->and($pengaturan->gambar_qris)->not->toBeNull()
        ->and($pengaturan->diperbarui_oleh)->toBe($admin->id);

    Storage::disk('public')->assertExists($pengaturan->gambar_qris);
});

test('petugas dan customer ditolak dari pengaturan qris', function () {
    $petugas = User::factory()->create(['role' => 'petugas']);
    [$customer] = customerQris();

    $this->actingAs($petugas)
        ->get(route('admin.pengaturan-qris.edit'))
        ->assertForbidden();

    $this->actingAs($petugas)
        ->put(route('admin.pengaturan-qris.update'), [
            'nama_merchant' => 'Bukan Admin',
        ])
        ->assertForbidden();

    $this->actingAs($customer)
        ->get(route('admin.pengaturan-qris.edit'))
        ->assertForbidden();

    $this->actingAs($customer)
        ->put(route('admin.pengaturan-qris.update'), [
            'nama_merchant' => 'Bukan Admin',
        ])
        ->assertForbidden();
});

test('customer melihat qris merchant tetap dan nominal di riwayat', function () {
    Storage::fake('public');
    [$customer, $pelanggan] = customerQris();
    pembayaranQris($pelanggan);

    PengaturanQris::create([
        'id' => 1,
        'nama_merchant' => 'RENTALKU Merchant',
        'gambar_qris' => 'qris-merchant/qris.png',
        'keterangan' => 'Pastikan nama merchant RENTALKU.',
    ]);

    $this->actingAs($customer)
        ->get(route('customer.penyewaan.riwayat'))
        ->assertOk()
        ->assertSee('Pindai QRIS RENTALKU Merchant untuk Membayar')
        ->assertSee('qris-merchant/qris.png')
        ->assertSee('Nominal yang harus dibayar')
        ->assertSee('Rp 400.000')
        ->assertSee('Menunggu Verifikasi');
});

test('unggah bukti mengubah status menunggu verifikasi bukan berhasil lalu admin memverifikasi', function () {
    Storage::fake('public');
    $admin = User::factory()->create(['role' => 'admin']);
    [$customer, $pelanggan] = customerQris();
    $pembayaran = pembayaranQris($pelanggan);

    $this->actingAs($customer)
        ->post(route('customer.pembayaran.bukti', $pembayaran), [
            'bukti_pembayaran' => UploadedFile::fake()->image('bukti-qris.jpg'),
        ])
        ->assertRedirect(route('customer.penyewaan.riwayat'));

    $pembayaran->refresh();

    expect($pembayaran->status_pembayaran)->toBe('menunggu_verifikasi')
        ->and($pembayaran->bukti_pembayaran)->not->toBeNull();

    $this->actingAs($admin)
        ->post(route('admin.pembayaran.verifikasi', $pembayaran))
        ->assertRedirect();

    expect($pembayaran->fresh()->status_pembayaran)->toBe('berhasil');
});

test('customer melihat pesan hubungi admin bila qris merchant belum diatur', function () {
    [$customer, $pelanggan] = customerQris();
    pembayaranQris($pelanggan);

    $this->actingAs($customer)
        ->get(route('customer.penyewaan.riwayat'))
        ->assertOk()
        ->assertSee('QRIS merchant belum diatur oleh admin')
        ->assertSee('0822-1081-8086');
});
