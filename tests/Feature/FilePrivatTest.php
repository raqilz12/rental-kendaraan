<?php

use App\Models\DokumentasiKendaraan;
use App\Models\Kendaraan;
use App\Models\Pelanggan;
use App\Models\Pembayaran;
use App\Models\Penyewaan;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

// Helper khusus file ini; akhiran Privat agar tidak bentrok.

/**
 * @return array{0: User, 1: Pelanggan}
 */
function customerPrivat(): array
{
    $customer = User::factory()->create(['role' => 'customer']);

    $pelanggan = Pelanggan::create([
        'user_id' => $customer->id,
        'kode_pelanggan' => 'PLG-'.fake()->unique()->numerify('####'),
        'nama_lengkap' => 'Pelanggan Privat',
        'nik' => fake()->unique()->numerify('320101##########'),
        'nomor_hp' => '081234567890',
        'alamat' => 'Jl. Privat',
        'status' => 'aktif',
    ]);

    return [$customer, $pelanggan];
}

function penyewaanPrivat(Pelanggan $pelanggan, string $status = 'dikonfirmasi'): Penyewaan
{
    $kendaraan = Kendaraan::create([
        'kode_kendaraan' => 'KDR-'.fake()->unique()->numerify('####'),
        'nama_kendaraan' => 'Avanza Privat',
        'jenis_kendaraan' => 'Mobil',
        'merek' => 'Toyota',
        'nomor_polisi' => fake()->unique()->bothify('B #### ??'),
        'tahun' => 2022,
        'harga_sewa_harian' => 300000,
        'status' => 'tersedia',
    ]);

    return Penyewaan::create([
        'kode_penyewaan' => 'SW-'.fake()->unique()->numerify('#####'),
        'pelanggan_id' => $pelanggan->id,
        'kendaraan_id' => $kendaraan->id,
        'tanggal_sewa' => now()->addDay()->toDateString(),
        'tanggal_rencana_kembali' => now()->addDays(3)->toDateString(),
        'durasi_sewa' => 2,
        'harga_sewa_harian' => 300000,
        'total_biaya' => 600000,
        'status' => $status,
    ]);
}

function pembayaranPrivat(Penyewaan $penyewaan, string $pathBukti): Pembayaran
{
    return Pembayaran::create([
        'kode_pembayaran' => 'BYR-'.fake()->unique()->numerify('#####'),
        'penyewaan_id' => $penyewaan->id,
        'tanggal_pembayaran' => now(),
        'jumlah_bayar' => 600000,
        'metode_pembayaran' => 'qris',
        'bukti_pembayaran' => $pathBukti,
        'status_pembayaran' => 'menunggu_verifikasi',
    ]);
}

test('upload bukti customer tersimpan di disk privat bukan public', function () {
    Storage::fake('privat');
    Storage::fake('public');
    [$customer, $pelanggan] = customerPrivat();
    $penyewaan = penyewaanPrivat($pelanggan);

    $this->actingAs($customer)
        ->post(route('customer.penyewaan.bayar', $penyewaan), [
            'jumlah_bayar' => 600000,
            'bukti_pembayaran' => UploadedFile::fake()->image('bukti-privat.jpg'),
        ])
        ->assertRedirect(route('customer.penyewaan.riwayat'));

    $pembayaran = Pembayaran::sole();

    Storage::disk('privat')->assertExists($pembayaran->bukti_pembayaran);
    Storage::disk('public')->assertMissing($pembayaran->bukti_pembayaran);
});

test('admin petugas dan customer pemilik dapat membuka bukti, customer lain 404, tamu ke login', function () {
    Storage::fake('privat');
    Storage::fake('public');
    [$customer, $pelanggan] = customerPrivat();
    [$customerLain] = customerPrivat();
    $penyewaan = penyewaanPrivat($pelanggan);

    Storage::disk('privat')->put('pembayaran/bukti-rahasia.jpg', 'isi-bukti');
    $pembayaran = pembayaranPrivat($penyewaan, 'pembayaran/bukti-rahasia.jpg');

    $admin = User::factory()->create(['role' => 'admin']);
    $petugas = User::factory()->create(['role' => 'petugas']);

    $this->actingAs($admin)
        ->get(route('admin.pembayaran.bukti', $pembayaran))
        ->assertOk()
        ->assertHeaderContains('Content-Disposition', 'inline');

    $this->actingAs($petugas)
        ->get(route('admin.pembayaran.bukti', $pembayaran))
        ->assertOk();

    $this->actingAs($customer)
        ->get(route('customer.pembayaran.bukti.lihat', $pembayaran))
        ->assertOk();

    $this->actingAs($customerLain)
        ->get(route('customer.pembayaran.bukti.lihat', $pembayaran))
        ->assertNotFound();

    // Customer tidak boleh memakai route staf.
    $this->actingAs($customer)
        ->get(route('admin.pembayaran.bukti', $pembayaran))
        ->assertForbidden();

    auth()->logout();

    $this->get(route('admin.pembayaran.bukti', $pembayaran))
        ->assertRedirect(route('login'));
});

test('bukti lama di disk public tidak dilayani sebelum dipindah ke privat', function () {
    Storage::fake('privat');
    Storage::fake('public');
    [, $pelanggan] = customerPrivat();
    $penyewaan = penyewaanPrivat($pelanggan);

    Storage::disk('public')->put('pembayaran/bukti-lama.jpg', 'bukti-lama');
    $pembayaran = pembayaranPrivat($penyewaan, 'pembayaran/bukti-lama.jpg');

    $admin = User::factory()->create(['role' => 'admin']);

    // Fallback public dicabut demi keamanan: jalankan
    // rentalku:pindah-file-privat agar bukti lama pindah ke privat.
    $this->actingAs($admin)
        ->get(route('admin.pembayaran.bukti', $pembayaran))
        ->assertNotFound();
});

test('bukti yang filenya hilang menghasilkan 404', function () {
    Storage::fake('privat');
    Storage::fake('public');
    [, $pelanggan] = customerPrivat();
    $pembayaran = pembayaranPrivat(penyewaanPrivat($pelanggan), 'pembayaran/hilang.jpg');

    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)
        ->get(route('admin.pembayaran.bukti', $pembayaran))
        ->assertNotFound();
});

test('foto dokumentasi tersimpan privat, petugas dapat membuka, customer ditolak, posisi tidak valid 404', function () {
    Storage::fake('privat');
    Storage::fake('public');
    $petugas = User::factory()->create(['role' => 'petugas']);
    [, $pelanggan] = customerPrivat();
    $penyewaan = penyewaanPrivat($pelanggan, 'dikonfirmasi');

    $this->actingAs($petugas)
        ->post(route('admin.penyewaan.dokumentasi.store', $penyewaan), [
            'jenis' => 'sebelum',
            'foto_depan' => UploadedFile::fake()->image('depan.jpg'),
            'foto_belakang' => UploadedFile::fake()->image('belakang.jpg'),
            'foto_samping_kanan' => UploadedFile::fake()->image('kanan.jpg'),
            'foto_samping_kiri' => UploadedFile::fake()->image('kiri.jpg'),
            'foto_interior' => UploadedFile::fake()->image('interior.jpg'),
        ])
        ->assertRedirect(route('admin.penyewaan.dokumentasi.index', $penyewaan));

    $dokumentasi = DokumentasiKendaraan::sole();

    Storage::disk('privat')->assertExists($dokumentasi->foto_depan);
    Storage::disk('public')->assertMissing($dokumentasi->foto_depan);

    $this->actingAs($petugas)
        ->get(route('admin.dokumentasi-kendaraan.foto', [$dokumentasi, 'foto_depan']))
        ->assertOk();

    $this->actingAs($petugas)
        ->get(route('admin.dokumentasi-kendaraan.foto', [$dokumentasi, 'foto_rahasia']))
        ->assertNotFound();

    $customer = User::factory()->create(['role' => 'customer']);

    $this->actingAs($customer)
        ->get(route('admin.dokumentasi-kendaraan.foto', [$dokumentasi, 'foto_depan']))
        ->assertForbidden();
});

test('command pindah file privat memindahkan file lama dan idempoten', function () {
    Storage::fake('privat');
    Storage::fake('public');
    $petugas = User::factory()->create(['role' => 'petugas']);
    [, $pelanggan] = customerPrivat();
    $penyewaan = penyewaanPrivat($pelanggan);

    Storage::disk('public')->put('pembayaran/bukti-lama.jpg', 'bukti-lama');
    pembayaranPrivat($penyewaan, 'pembayaran/bukti-lama.jpg');

    Storage::disk('public')->put('dokumentasi-kendaraan/1/sebelum/depan.jpg', 'foto-lama');
    DokumentasiKendaraan::create([
        'penyewaan_id' => $penyewaan->id,
        'kendaraan_id' => $penyewaan->kendaraan_id,
        'petugas_id' => $petugas->id,
        'jenis' => 'sebelum',
        'foto_depan' => 'dokumentasi-kendaraan/1/sebelum/depan.jpg',
        'waktu_dokumentasi' => now(),
    ]);

    // QRIS merchant publik tidak boleh ikut dipindahkan.
    Storage::disk('public')->put('qris-merchant/qris.png', 'qris');

    $this->artisan('rentalku:pindah-file-privat')->assertSuccessful();

    Storage::disk('privat')->assertExists('pembayaran/bukti-lama.jpg');
    Storage::disk('public')->assertMissing('pembayaran/bukti-lama.jpg');
    Storage::disk('privat')->assertExists('dokumentasi-kendaraan/1/sebelum/depan.jpg');
    Storage::disk('public')->assertMissing('dokumentasi-kendaraan/1/sebelum/depan.jpg');
    Storage::disk('public')->assertExists('qris-merchant/qris.png');
    Storage::disk('privat')->assertMissing('qris-merchant/qris.png');

    // Jalan kedua tidak mengubah apa pun dan tetap sukses.
    $this->artisan('rentalku:pindah-file-privat')->assertSuccessful();

    Storage::disk('privat')->assertExists('pembayaran/bukti-lama.jpg');
    Storage::disk('privat')->assertExists('dokumentasi-kendaraan/1/sebelum/depan.jpg');
});
