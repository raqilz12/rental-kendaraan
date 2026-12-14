<?php

use App\Models\AuditLog;
use App\Models\Kendaraan;
use App\Models\Pelanggan;
use App\Models\Pembayaran;
use App\Models\Penyewaan;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Hash;

function kendaraanPraHosting(): Kendaraan
{
    return Kendaraan::create([
        'kode_kendaraan' => 'KDR-'.fake()->unique()->numerify('####'),
        'nama_kendaraan' => 'Avanza',
        'jenis_kendaraan' => 'Mobil',
        'merek' => 'Toyota',
        'nomor_polisi' => fake()->unique()->bothify('B #### ??'),
        'tahun' => 2022,
        'harga_sewa_harian' => 300000,
        'status' => 'tersedia',
    ]);
}

function penyewaanPraHosting(Kendaraan $kendaraan, array $ubah = []): Penyewaan
{
    $pelanggan = Pelanggan::create([
        'kode_pelanggan' => 'PLG-'.fake()->unique()->numerify('####'),
        'nama_lengkap' => 'Customer Pra Hosting',
        'nik' => fake()->unique()->numerify('320101##########'),
        'nomor_hp' => '081234567890',
        'alamat' => 'Jl. Melati',
        'status' => 'aktif',
    ]);

    return Penyewaan::create(array_merge([
        'kode_penyewaan' => 'SW-'.fake()->unique()->numerify('#####'),
        'pelanggan_id' => $pelanggan->id,
        'kendaraan_id' => $kendaraan->id,
        'tanggal_sewa' => now()->addDays(3)->toDateString(),
        'tanggal_rencana_kembali' => now()->addDays(5)->toDateString(),
        'durasi_sewa' => 2,
        'harga_sewa_harian' => 300000,
        'total_biaya' => 600000,
        'status' => 'dikonfirmasi',
    ], $ubah));
}

test('halaman publik membawa header keamanan', function () {
    $this->get('/')
        ->assertOk()
        ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
});

test('penyewaan tidak dapat dimulai sebelum tanggal sewa', function () {
    $petugas = User::factory()->create(['role' => 'petugas']);
    $kendaraan = kendaraanPraHosting();
    $penyewaan = penyewaanPraHosting($kendaraan);

    Pembayaran::create([
        'kode_pembayaran' => 'BYR-'.fake()->unique()->numerify('#####'),
        'penyewaan_id' => $penyewaan->id,
        'tanggal_pembayaran' => now(),
        'jumlah_bayar' => 600000,
        'metode_pembayaran' => 'tunai',
        'status_pembayaran' => 'berhasil',
    ]);

    $this->actingAs($petugas)
        ->from(route('admin.penyewaan.show', $penyewaan))
        ->post(route('admin.penyewaan.mulai', $penyewaan))
        ->assertSessionHasErrors('status');

    expect($penyewaan->fresh()->status)->toBe('dikonfirmasi')
        ->and($kendaraan->fresh()->status)->toBe('tersedia');
});

test('pembayaran penyewaan dibatalkan tidak dapat diverifikasi', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $penyewaan = penyewaanPraHosting(kendaraanPraHosting(), [
        'status' => 'dibatalkan',
    ]);

    $pembayaran = Pembayaran::create([
        'kode_pembayaran' => 'BYR-'.fake()->unique()->numerify('#####'),
        'penyewaan_id' => $penyewaan->id,
        'tanggal_pembayaran' => now(),
        'jumlah_bayar' => 600000,
        'metode_pembayaran' => 'qris',
        'status_pembayaran' => 'menunggu_verifikasi',
    ]);

    $this->actingAs($admin)
        ->from(route('admin.pembayaran.show', $pembayaran))
        ->post(route('admin.pembayaran.verifikasi', $pembayaran))
        ->assertSessionHasErrors('status_pembayaran');

    expect($pembayaran->fresh()->status_pembayaran)
        ->toBe('menunggu_verifikasi');
});

test('seeder ulang tidak me-reset password admin yang sudah diganti', function () {
    $this->seed(DatabaseSeeder::class);

    $admin = User::where('email', 'admin@rentalku.test')->firstOrFail();
    $admin->update(['password' => Hash::make('password-baru-kuat')]);

    $this->seed(DatabaseSeeder::class);

    expect(Hash::check('password-baru-kuat', $admin->fresh()->password))
        ->toBeTrue();
});

test('audit log tidak dapat diubah atau dihapus lewat eloquent', function () {
    $log = AuditLog::create([
        'nama_pengguna' => 'Sistem',
        'aksi' => 'dibuat',
        'modul' => 'penyewaan',
        'deskripsi' => 'Uji append-only',
    ]);

    $log->update(['deskripsi' => 'diubah']);
    $log->delete();

    expect(AuditLog::find($log->id)?->deskripsi)->toBe('Uji append-only');
});

test('gps menolak kecepatan dan akurasi tidak wajar', function () {
    $customer = User::factory()->create(['role' => 'customer']);
    $penyewaan = penyewaanPraHosting(kendaraanPraHosting(), [
        'status' => 'berlangsung',
        'tanggal_sewa' => now()->toDateString(),
        'tanggal_rencana_kembali' => now()->addDays(2)->toDateString(),
    ]);
    $penyewaan->pelanggan->update(['user_id' => $customer->id]);

    $this->actingAs($customer)
        ->postJson(route('customer.penyewaan.lokasi', $penyewaan), [
            'latitude' => -6.2,
            'longitude' => 106.8,
            'kecepatan' => 9999,
            'akurasi' => 999999,
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['kecepatan', 'akurasi']);
});
