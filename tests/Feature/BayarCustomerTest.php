<?php

use App\Models\Kendaraan;
use App\Models\Pelanggan;
use App\Models\Pembayaran;
use App\Models\PengaturanQris;
use App\Models\Penyewaan;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

// Helper khusus file ini; akhiran Bayar agar tidak bentrok.

/**
 * @return array{0: User, 1: Pelanggan}
 */
function customerBayar(): array
{
    $customer = User::factory()->create(['role' => 'customer']);

    $pelanggan = Pelanggan::create([
        'user_id' => $customer->id,
        'kode_pelanggan' => 'PLG-'.fake()->unique()->numerify('####'),
        'nama_lengkap' => 'Pelanggan Bayar',
        'nik' => fake()->unique()->numerify('320101##########'),
        'nomor_hp' => '081234567890',
        'alamat' => 'Jl. Kenanga',
        'status' => 'aktif',
    ]);

    return [$customer, $pelanggan];
}

function penyewaanBayar(Pelanggan $pelanggan, string $status = 'dikonfirmasi'): Penyewaan
{
    $kendaraan = Kendaraan::create([
        'kode_kendaraan' => 'KDR-'.fake()->unique()->numerify('####'),
        'nama_kendaraan' => 'Confero Bayar',
        'jenis_kendaraan' => 'Mobil',
        'merek' => 'Wuling',
        'nomor_polisi' => fake()->unique()->bothify('B #### ??'),
        'tahun' => 2023,
        'harga_sewa_harian' => 350000,
        'status' => 'tersedia',
    ]);

    return Penyewaan::create([
        'kode_penyewaan' => 'SW-'.fake()->unique()->numerify('#####'),
        'pelanggan_id' => $pelanggan->id,
        'kendaraan_id' => $kendaraan->id,
        'tanggal_sewa' => '2026-12-20',
        'tanggal_rencana_kembali' => '2026-12-21',
        'durasi_sewa' => 1,
        'harga_sewa_harian' => 350000,
        'total_biaya' => 350000,
        'status' => $status,
    ]);
}

test('penyewaan dikonfirmasi tanpa record pembayaran menampilkan panel bayar qris', function () {
    [$customer, $pelanggan] = customerBayar();
    penyewaanBayar($pelanggan);

    PengaturanQris::create([
        'id' => 1,
        'nama_merchant' => 'RENTALKU Merchant',
        'gambar_qris' => 'qris-merchant/qris.png',
    ]);

    $this->actingAs($customer)
        ->get(route('customer.penyewaan.riwayat'))
        ->assertOk()
        ->assertSee('Bayar Sekarang via QRIS')
        ->assertSee('Pindai QRIS RENTALKU Merchant untuk Membayar')
        ->assertSee('Sisa tagihan: Rp 350.000')
        ->assertSee('Kirim Bukti Pembayaran')
        ->assertSee('Belum Lunas');
});

test('customer mengirim bukti membuat pembayaran qris menunggu verifikasi', function () {
    Storage::fake('privat');
    Storage::fake('public');
    [$customer, $pelanggan] = customerBayar();
    $penyewaan = penyewaanBayar($pelanggan);

    $this->actingAs($customer)
        ->post(route('customer.penyewaan.bayar', $penyewaan), [
            'jumlah_bayar' => 350000,
            'bukti_pembayaran' => UploadedFile::fake()->image('bukti-bayar.jpg'),
        ])
        ->assertRedirect(route('customer.penyewaan.riwayat'))
        ->assertSessionHas('success');

    $pembayaran = Pembayaran::sole();

    expect($pembayaran->penyewaan_id)->toBe($penyewaan->id)
        ->and($pembayaran->metode_pembayaran)->toBe('qris')
        ->and($pembayaran->status_pembayaran)->toBe('menunggu_verifikasi')
        ->and((float) $pembayaran->jumlah_bayar)->toBe(350000.0)
        ->and($pembayaran->kode_pembayaran)->toStartWith('BYR-')
        ->and($pembayaran->bukti_pembayaran)->not->toBeNull();

    Storage::disk('privat')->assertExists($pembayaran->bukti_pembayaran);
    Storage::disk('public')->assertMissing($pembayaran->bukti_pembayaran);
});

test('jumlah bayar melebihi sisa tagihan ditolak', function () {
    Storage::fake('privat');
    Storage::fake('public');
    [$customer, $pelanggan] = customerBayar();
    $penyewaan = penyewaanBayar($pelanggan);

    $this->actingAs($customer)
        ->from(route('customer.penyewaan.riwayat'))
        ->post(route('customer.penyewaan.bayar', $penyewaan), [
            'jumlah_bayar' => 400000,
            'bukti_pembayaran' => UploadedFile::fake()->image('bukti-bayar.jpg'),
        ])
        ->assertRedirect(route('customer.penyewaan.riwayat'))
        ->assertSessionHasErrors('jumlah_bayar');

    expect(Pembayaran::count())->toBe(0);
});

test('customer lain tidak dapat membayar penyewaan bukan miliknya', function () {
    Storage::fake('privat');
    Storage::fake('public');
    [, $pelanggan] = customerBayar();
    [$customerLain] = customerBayar();
    $penyewaan = penyewaanBayar($pelanggan);

    $this->actingAs($customerLain)
        ->post(route('customer.penyewaan.bayar', $penyewaan), [
            'jumlah_bayar' => 350000,
            'bukti_pembayaran' => UploadedFile::fake()->image('bukti-bayar.jpg'),
        ])
        ->assertNotFound();

    expect(Pembayaran::count())->toBe(0);
});

test('penyewaan menunggu konfirmasi belum dapat dibayar', function () {
    Storage::fake('privat');
    Storage::fake('public');
    [$customer, $pelanggan] = customerBayar();
    $penyewaan = penyewaanBayar($pelanggan, 'menunggu');

    $this->actingAs($customer)
        ->get(route('customer.penyewaan.riwayat'))
        ->assertOk()
        ->assertSee('menunggu konfirmasi admin')
        ->assertDontSee('Bayar Sekarang via QRIS');

    $this->actingAs($customer)
        ->from(route('customer.penyewaan.riwayat'))
        ->post(route('customer.penyewaan.bayar', $penyewaan), [
            'jumlah_bayar' => 350000,
            'bukti_pembayaran' => UploadedFile::fake()->image('bukti-bayar.jpg'),
        ])
        ->assertRedirect(route('customer.penyewaan.riwayat'))
        ->assertSessionHas('error');

    expect(Pembayaran::count())->toBe(0);
});
