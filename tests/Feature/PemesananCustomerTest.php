<?php

use App\Models\Kendaraan;
use App\Models\Pembayaran;
use App\Models\Pelanggan;
use App\Models\Penyewaan;
use App\Models\User;

// Helper khusus file ini; namanya diberi akhiran Booking agar tidak
// bentrok dengan helper di PenyewaanTest/PembayaranTest/RoleAksesTest.
function customerBooking(): User
{
    $user = User::factory()->create(['role' => 'customer']);

    Pelanggan::create([
        'user_id' => $user->id,
        'kode_pelanggan' => 'PLG-'.fake()->unique()->numerify('####'),
        'nama_lengkap' => 'Customer Booking',
        'nik' => fake()->unique()->numerify('320101##########'),
        'nomor_hp' => '081234567890',
        'alamat' => 'Jl. Melati',
        'status' => 'aktif',
    ]);

    return $user;
}

function kendaraanBooking(array $ubah = []): Kendaraan
{
    return Kendaraan::create(array_merge([
        'kode_kendaraan' => 'KDR-'.fake()->unique()->numerify('####'),
        'nama_kendaraan' => 'Avanza',
        'jenis_kendaraan' => 'Mobil',
        'merek' => 'Toyota',
        'nomor_polisi' => fake()->unique()->bothify('B #### ??'),
        'tahun' => 2022,
        'harga_sewa_harian' => 300000,
        'status' => 'tersedia',
    ], $ubah));
}

function penyewaanBooking(Kendaraan $kendaraan, array $ubah = []): Penyewaan
{
    $pelanggan = Pelanggan::create([
        'kode_pelanggan' => 'PLG-'.fake()->unique()->numerify('####'),
        'nama_lengkap' => 'Penyewa Lain',
        'nik' => fake()->unique()->numerify('320101##########'),
        'nomor_hp' => '081234567891',
        'alamat' => 'Jl. Kenanga',
        'status' => 'aktif',
    ]);

    return Penyewaan::create(array_merge([
        'kode_penyewaan' => 'SW-'.fake()->unique()->numerify('#####'),
        'pelanggan_id' => $pelanggan->id,
        'kendaraan_id' => $kendaraan->id,
        'tanggal_sewa' => now()->addDays(5)->toDateString(),
        'tanggal_rencana_kembali' => now()->addDays(7)->toDateString(),
        'durasi_sewa' => 2,
        'harga_sewa_harian' => 300000,
        'total_biaya' => 600000,
        'status' => 'menunggu',
    ], $ubah));
}

function pembayaranBooking(Penyewaan $penyewaan, array $ubah = []): Pembayaran
{
    return Pembayaran::create(array_merge([
        'kode_pembayaran' => 'BYR-'.fake()->unique()->numerify('#####'),
        'penyewaan_id' => $penyewaan->id,
        'tanggal_pembayaran' => now(),
        'jumlah_bayar' => 600000,
        'metode_pembayaran' => 'tunai',
        'status_pembayaran' => 'berhasil',
    ], $ubah));
}

test('customer dapat memesan kendaraan pada tanggal yang bebas', function () {
    $customer = customerBooking();
    $kendaraan = kendaraanBooking();

    $this->actingAs($customer)
        ->post(route('customer.penyewaan.store', $kendaraan), [
            'tanggal_sewa' => now()->addDays(5)->toDateString(),
            'tanggal_rencana_kembali' => now()->addDays(8)->toDateString(),
            'catatan' => 'Untuk perjalanan keluarga',
        ])
        ->assertRedirect(route('customer.penyewaan.riwayat'))
        ->assertSessionHas('success');

    $penyewaan = Penyewaan::first();

    expect($penyewaan)->not->toBeNull()
        ->and($penyewaan->pelanggan_id)->toBe($customer->pelanggan->id)
        ->and($penyewaan->durasi_sewa)->toBe(3)
        ->and((float) $penyewaan->total_biaya)->toBe(900000.0)
        ->and($penyewaan->status)->toBe('menunggu');
});

test('pemesanan customer yang bertabrakan ditolak', function (string $statusLain) {
    $customer = customerBooking();
    $kendaraan = kendaraanBooking();
    penyewaanBooking($kendaraan, ['status' => $statusLain]);

    $this->actingAs($customer)
        ->from(route('customer.penyewaan.create', $kendaraan))
        ->post(route('customer.penyewaan.store', $kendaraan), [
            'tanggal_sewa' => now()->addDays(6)->toDateString(),
            'tanggal_rencana_kembali' => now()->addDays(9)->toDateString(),
        ])
        ->assertRedirect(route('customer.penyewaan.create', $kendaraan))
        ->assertSessionHasErrors('kendaraan_id');

    // Tidak ada penyewaan baru yang tersimpan.
    expect(Penyewaan::count())->toBe(1);
})->with(['menunggu', 'dikonfirmasi', 'berlangsung']);

test('tanggal mulai yang sama dengan tanggal kembali penyewaan lain tetap bentrok', function () {
    $customer = customerBooking();
    $kendaraan = kendaraanBooking();
    // Penyewaan lain: +5 s.d. +7. Batas tanggal bersifat inklusif,
    // jadi mulai pada +7 masih bertabrakan.
    penyewaanBooking($kendaraan, ['status' => 'dikonfirmasi']);

    $this->actingAs($customer)
        ->from(route('customer.penyewaan.create', $kendaraan))
        ->post(route('customer.penyewaan.store', $kendaraan), [
            'tanggal_sewa' => now()->addDays(7)->toDateString(),
            'tanggal_rencana_kembali' => now()->addDays(9)->toDateString(),
        ])
        ->assertSessionHasErrors('kendaraan_id');

    expect(Penyewaan::count())->toBe(1);
});

test('customer dapat memesan setelah penyewaan lain selesai periodenya', function () {
    $customer = customerBooking();
    $kendaraan = kendaraanBooking();
    penyewaanBooking($kendaraan, ['status' => 'dikonfirmasi']);

    $this->actingAs($customer)
        ->post(route('customer.penyewaan.store', $kendaraan), [
            'tanggal_sewa' => now()->addDays(8)->toDateString(),
            'tanggal_rencana_kembali' => now()->addDays(10)->toDateString(),
        ])
        ->assertRedirect(route('customer.penyewaan.riwayat'))
        ->assertSessionHas('success');

    expect(Penyewaan::count())->toBe(2);
});

test('kendaraan perawatan tidak dapat dipesan customer', function () {
    $customer = customerBooking();
    $kendaraan = kendaraanBooking(['status' => 'perawatan']);

    $this->actingAs($customer)
        ->get(route('customer.penyewaan.create', $kendaraan))
        ->assertRedirect(route('customer.dashboard'))
        ->assertSessionHas('error');

    $this->actingAs($customer)
        ->from(route('customer.dashboard'))
        ->post(route('customer.penyewaan.store', $kendaraan), [
            'tanggal_sewa' => now()->addDays(5)->toDateString(),
            'tanggal_rencana_kembali' => now()->addDays(7)->toDateString(),
        ])
        ->assertSessionHasErrors('kendaraan_id');

    expect(Penyewaan::count())->toBe(0);
});

test('kendaraan yang sedang disewa dapat dipesan untuk periode yang tidak bertabrakan', function () {
    $customer = customerBooking();
    $kendaraan = kendaraanBooking(['status' => 'disewa']);
    penyewaanBooking($kendaraan, [
        'status' => 'berlangsung',
        'tanggal_sewa' => now()->addDay()->toDateString(),
        'tanggal_rencana_kembali' => now()->addDays(3)->toDateString(),
    ]);

    $this->actingAs($customer)
        ->get(route('customer.penyewaan.create', $kendaraan))
        ->assertOk();

    $this->actingAs($customer)
        ->post(route('customer.penyewaan.store', $kendaraan), [
            'tanggal_sewa' => now()->addDays(5)->toDateString(),
            'tanggal_rencana_kembali' => now()->addDays(7)->toDateString(),
        ])
        ->assertRedirect(route('customer.penyewaan.riwayat'))
        ->assertSessionHas('success');

    expect(Penyewaan::count())->toBe(2);
});

test('konfirmasi tidak menghalangi pemesanan periode lain yang tidak bertabrakan', function () {
    $petugas = User::factory()->create(['role' => 'petugas']);
    $customer = customerBooking();
    $kendaraan = kendaraanBooking();
    $penyewaan = penyewaanBooking($kendaraan);

    $this->actingAs($petugas)
        ->post(route('admin.penyewaan.konfirmasi', $penyewaan))
        ->assertRedirect();

    // Kendaraan baru menjadi disewa saat penyewaan dimulai.
    expect($penyewaan->fresh()->status)->toBe('dikonfirmasi')
        ->and($kendaraan->fresh()->status)->toBe('tersedia');

    $this->actingAs($customer)
        ->post(route('customer.penyewaan.store', $kendaraan), [
            'tanggal_sewa' => now()->addDays(8)->toDateString(),
            'tanggal_rencana_kembali' => now()->addDays(10)->toDateString(),
        ])
        ->assertRedirect(route('customer.penyewaan.riwayat'))
        ->assertSessionHas('success');

    expect(Penyewaan::count())->toBe(2);
});

test('mulai sewa ditolak bila pembayaran belum lunas', function () {
    $petugas = User::factory()->create(['role' => 'petugas']);
    $kendaraan = kendaraanBooking();
    $penyewaan = penyewaanBooking($kendaraan, ['status' => 'dikonfirmasi']);

    // Bukti sudah diunggah tetapi belum diverifikasi admin: pembayaran
    // masih menunggu dan tidak dihitung sebagai lunas.
    pembayaranBooking($penyewaan, [
        'metode_pembayaran' => 'qris',
        'status_pembayaran' => 'menunggu',
    ]);

    $this->actingAs($petugas)
        ->from(route('admin.penyewaan.show', $penyewaan))
        ->post(route('admin.penyewaan.mulai', $penyewaan))
        ->assertRedirect(route('admin.penyewaan.show', $penyewaan))
        ->assertSessionHasErrors('status');

    expect($penyewaan->fresh()->status)->toBe('dikonfirmasi')
        ->and($kendaraan->fresh()->status)->toBe('tersedia');
});

test('mulai sewa berhasil bila pembayaran berhasil sudah lunas', function () {
    $petugas = User::factory()->create(['role' => 'petugas']);
    $kendaraan = kendaraanBooking();
    $penyewaan = penyewaanBooking($kendaraan, [
        'status' => 'dikonfirmasi',
        'tanggal_sewa' => now()->toDateString(),
        'tanggal_rencana_kembali' => now()->addDays(2)->toDateString(),
    ]);

    // Lunas boleh dari beberapa pembayaran berhasil.
    pembayaranBooking($penyewaan, ['jumlah_bayar' => 200000]);
    pembayaranBooking($penyewaan, ['jumlah_bayar' => 400000]);

    $this->actingAs($petugas)
        ->post(route('admin.penyewaan.mulai', $penyewaan))
        ->assertRedirect()
        ->assertSessionHas('success');

    expect($penyewaan->fresh()->status)->toBe('berlangsung')
        ->and($kendaraan->fresh()->status)->toBe('disewa');
});
