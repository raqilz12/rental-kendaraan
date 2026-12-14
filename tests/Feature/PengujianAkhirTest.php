<?php

use App\Models\Kendaraan;
use App\Models\PelacakanGps;
use App\Models\Pelanggan;
use App\Models\Pembayaran;
use App\Models\Pengembalian;
use App\Models\Penyewaan;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

// Helper khusus file ini; akhiran Akhir agar tidak bentrok dengan
// helper di file test lain.

function kendaraanAkhir(array $ubah = []): Kendaraan
{
    return Kendaraan::create(array_merge([
        'kode_kendaraan' => 'KDR-'.fake()->unique()->numerify('####'),
        'nama_kendaraan' => 'Avanza Akhir',
        'jenis_kendaraan' => 'Mobil',
        'merek' => 'Toyota',
        'nomor_polisi' => fake()->unique()->bothify('B #### ??'),
        'tahun' => 2022,
        'harga_sewa_harian' => 300000,
        'status' => 'disewa',
    ], $ubah));
}

/**
 * @return array{0: User, 1: Pelanggan}
 */
function customerAkhir(): array
{
    $customer = User::factory()->create(['role' => 'customer']);

    $pelanggan = Pelanggan::create([
        'user_id' => $customer->id,
        'kode_pelanggan' => 'PLG-'.fake()->unique()->numerify('####'),
        'nama_lengkap' => 'Pelanggan Akhir',
        'nik' => fake()->unique()->numerify('320101##########'),
        'nomor_hp' => '081234567890',
        'alamat' => 'Jl. Melati',
        'status' => 'aktif',
    ]);

    return [$customer, $pelanggan];
}

function penyewaanAkhir(Pelanggan $pelanggan, Kendaraan $kendaraan, array $ubah = []): Penyewaan
{
    return Penyewaan::create(array_merge([
        'kode_penyewaan' => 'SW-'.fake()->unique()->numerify('#####'),
        'pelanggan_id' => $pelanggan->id,
        'kendaraan_id' => $kendaraan->id,
        'tanggal_sewa' => '2026-12-10',
        'tanggal_rencana_kembali' => '2026-12-12',
        'durasi_sewa' => 2,
        'harga_sewa_harian' => 300000,
        'total_biaya' => 600000,
        'status' => 'berlangsung',
    ], $ubah));
}

test('customer lain tidak dapat mengirim gps untuk penyewaan bukan miliknya', function () {
    [, $pelangganPemilik] = customerAkhir();
    [$customerLain] = customerAkhir();
    $penyewaan = penyewaanAkhir($pelangganPemilik, kendaraanAkhir());

    $this->actingAs($customerLain)
        ->postJson(route('customer.penyewaan.lokasi', $penyewaan), [
            'latitude' => -6.2,
            'longitude' => 106.8166667,
            'akurasi' => 15,
        ])
        ->assertForbidden();

    expect(PelacakanGps::count())->toBe(0);
});

test('gps ditolak bila penyewaan belum berlangsung', function () {
    [$customer, $pelanggan] = customerAkhir();
    $penyewaan = penyewaanAkhir($pelanggan, kendaraanAkhir(), [
        'status' => 'dikonfirmasi',
    ]);

    $this->actingAs($customer)
        ->postJson(route('customer.penyewaan.lokasi', $penyewaan), [
            'latitude' => -6.2,
            'longitude' => 106.8166667,
            'akurasi' => 15,
        ])
        ->assertStatus(422)
        ->assertJsonPath(
            'message',
            'Pelacakan hanya dapat dilakukan selama penyewaan berlangsung.'
        );

    expect(PelacakanGps::count())->toBe(0);
});

test('pengembalian terlambat menghitung denda dan kendaraan kembali tersedia', function () {
    $petugas = User::factory()->create(['role' => 'petugas']);
    [, $pelanggan] = customerAkhir();
    $kendaraan = kendaraanAkhir();
    // Rencana kembali 12 Desember, dikembalikan 14 Desember:
    // terlambat 2 hari x Rp300.000 = denda Rp600.000.
    $penyewaan = penyewaanAkhir($pelanggan, $kendaraan);

    $this->actingAs($petugas)
        ->post(route('admin.pengembalian.store'), [
            'penyewaan_id' => $penyewaan->id,
            'tanggal_pengembalian' => '2026-12-14',
            'kondisi_sesudah' => 'Baik',
            'biaya_kerusakan' => 0,
        ])
        ->assertRedirect();

    $pengembalian = Pengembalian::sole();

    expect($pengembalian->keterlambatan_hari)->toBe(2)
        ->and((float) $pengembalian->denda_keterlambatan)->toBe(600000.0)
        ->and($penyewaan->fresh()->status)->toBe('selesai')
        ->and($kendaraan->fresh()->status)->toBe('tersedia');
});

test('unggah bukti qris oleh customer tidak mengubah status menjadi berhasil', function () {
    Storage::fake('privat');
    Storage::fake('public');

    [$customer, $pelanggan] = customerAkhir();
    $penyewaan = penyewaanAkhir($pelanggan, kendaraanAkhir(), [
        'status' => 'dikonfirmasi',
    ]);

    $pembayaran = Pembayaran::create([
        'kode_pembayaran' => 'BYR-'.fake()->unique()->numerify('#####'),
        'penyewaan_id' => $penyewaan->id,
        'tanggal_pembayaran' => now(),
        'jumlah_bayar' => 600000,
        'metode_pembayaran' => 'qris',
        'qris_image' => 'pembayaran/qris-contoh.png',
        'qris_expired_at' => now()->addHour(),
        'status_pembayaran' => 'menunggu',
    ]);

    $this->actingAs($customer)
        ->post(route('customer.pembayaran.bukti', $pembayaran), [
            'bukti_pembayaran' => UploadedFile::fake()->image('bukti-qris.jpg'),
        ])
        ->assertRedirect(route('customer.penyewaan.riwayat'));

    $pembayaran->refresh();

    // Bukti tersimpan dan status menjadi menunggu_verifikasi;
    // unggahan bukti tidak pernah membuat pembayaran berhasil.
    expect($pembayaran->status_pembayaran)->toBe('menunggu_verifikasi')
        ->and($pembayaran->bukti_pembayaran)->not->toBeNull();

    Storage::disk('privat')->assertExists($pembayaran->bukti_pembayaran);
    Storage::disk('public')->assertMissing($pembayaran->bukti_pembayaran);
});

test('dashboard admin menampilkan grafik pendapatan enam bulan terakhir', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    [, $pelanggan] = customerAkhir();
    $penyewaan = penyewaanAkhir($pelanggan, kendaraanAkhir());

    Pembayaran::create([
        'kode_pembayaran' => 'BYR-'.fake()->unique()->numerify('#####'),
        'penyewaan_id' => $penyewaan->id,
        'tanggal_pembayaran' => now()->startOfMonth()->addDays(2),
        'jumlah_bayar' => 750000,
        'metode_pembayaran' => 'qris',
        'status_pembayaran' => 'berhasil',
    ]);

    // Pembayaran menunggu tidak ikut grafik pendapatan.
    Pembayaran::create([
        'kode_pembayaran' => 'BYR-'.fake()->unique()->numerify('#####'),
        'penyewaan_id' => $penyewaan->id,
        'tanggal_pembayaran' => now(),
        'jumlah_bayar' => 999000,
        'metode_pembayaran' => 'qris',
        'status_pembayaran' => 'menunggu',
    ]);

    $namaBulan = [
        1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun',
        'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des',
    ];
    $labelBulanIni = $namaBulan[(int) now()->format('n')].' '.now()->format('y');

    $this->actingAs($admin)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('Pendapatan 6 Bulan Terakhir')
        ->assertSee($labelBulanIni)
        ->assertSee('Rp 750.000')
        ->assertDontSee('Rp 999.000');
});
