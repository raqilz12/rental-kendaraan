<?php

use App\Models\Kendaraan;
use App\Models\NotifikasiWhatsapp;
use App\Models\Pelanggan;
use App\Models\Pembayaran;
use App\Models\Penyewaan;
use App\Models\User;
use App\Services\NotifikasiWhatsappLayanan;
use Illuminate\Support\Facades\Artisan;

// Helper khusus file ini; akhiran Wa agar tidak bentrok helper lain.
function penyewaanWa(string $status = 'menunggu', string $nomorHp = '0812-3456-7890', array $timpah = []): Penyewaan
{
    $pelanggan = Pelanggan::create([
        'kode_pelanggan' => 'PLG-'.fake()->unique()->numerify('####'),
        'nama_lengkap' => 'Pelanggan WA',
        'nik' => fake()->unique()->numerify('320101##########'),
        'nomor_hp' => $nomorHp,
        'alamat' => 'Jl. Melati',
        'status' => 'aktif',
    ]);

    $kendaraan = Kendaraan::create([
        'kode_kendaraan' => 'KDR-'.fake()->unique()->numerify('####'),
        'nama_kendaraan' => 'Avanza WA',
        'jenis_kendaraan' => 'Mobil',
        'merek' => 'Toyota',
        'nomor_polisi' => fake()->unique()->bothify('B #### ??'),
        'tahun' => 2022,
        'harga_sewa_harian' => 300000,
        'status' => 'tersedia',
    ]);

    return Penyewaan::create(array_merge([
        'kode_penyewaan' => 'SW-'.fake()->unique()->numerify('#####'),
        'pelanggan_id' => $pelanggan->id,
        'kendaraan_id' => $kendaraan->id,
        'tanggal_sewa' => now()->addDay()->toDateString(),
        'tanggal_rencana_kembali' => now()->addDays(3)->toDateString(),
        'durasi_sewa' => 2,
        'harga_sewa_harian' => 300000,
        'total_biaya' => 600000,
        'status' => $status,
    ], $timpah));
}

test('normalisasi nomor indonesia dan tautan wa.me benar', function () {
    expect(NotifikasiWhatsappLayanan::normalisasiNomor('0812-3456-7890'))
        ->toBe('6281234567890')
        ->and(NotifikasiWhatsappLayanan::normalisasiNomor('+62 812 3456 7890'))
        ->toBe('6281234567890')
        ->and(NotifikasiWhatsappLayanan::normalisasiNomor('12345'))->toBeNull()
        ->and(NotifikasiWhatsappLayanan::normalisasiNomor(null))->toBeNull();

    $notifikasi = new NotifikasiWhatsapp([
        'nomor_tujuan' => '6281234567890',
        'pesan' => 'Halo Pelanggan WA',
    ]);
    expect($notifikasi->tautanWa())
        ->toBe('https://wa.me/6281234567890?text=Halo%20Pelanggan%20WA');
});

test('konfirmasi penyewaan membuat notifikasi menunggu berisi kode dan kendaraan', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $penyewaan = penyewaanWa();

    $this->actingAs($admin);
    $penyewaan->update(['status' => 'dikonfirmasi']);

    $notifikasi = NotifikasiWhatsapp::where('penyewaan_id', $penyewaan->id)
        ->where('jenis', 'penyewaan_dikonfirmasi')->first();

    expect($notifikasi)->not->toBeNull()
        ->and($notifikasi->status)->toBe('menunggu')
        ->and($notifikasi->nomor_tujuan)->toBe('6281234567890')
        ->and($notifikasi->pesan)->toContain($penyewaan->kode_penyewaan)
        ->and($notifikasi->pesan)->toContain('Avanza WA')
        ->and($notifikasi->dibuat_oleh)->toBe($admin->id);
});

test('verifikasi pembayaran membuat notifikasi terverifikasi', function () {
    $penyewaan = penyewaanWa('dikonfirmasi');
    $pembayaran = Pembayaran::create([
        'kode_pembayaran' => 'BYR-'.fake()->unique()->numerify('#####'),
        'penyewaan_id' => $penyewaan->id,
        'tanggal_pembayaran' => now(),
        'jumlah_bayar' => 600000,
        'metode_pembayaran' => 'qris',
        'status_pembayaran' => 'menunggu_verifikasi',
    ]);

    $pembayaran->update(['status_pembayaran' => 'berhasil']);

    $notifikasi = NotifikasiWhatsapp::where('penyewaan_id', $penyewaan->id)
        ->where('jenis', 'pembayaran_terverifikasi')->first();

    expect($notifikasi)->not->toBeNull()
        ->and($notifikasi->pesan)->toContain('Rp600.000');
});

test('duplikat menunggu tidak dobel', function () {
    $penyewaan = penyewaanWa('dikonfirmasi');

    NotifikasiWhatsappLayanan::penyewaanDikonfirmasi($penyewaan);
    NotifikasiWhatsappLayanan::penyewaanDikonfirmasi($penyewaan);

    expect(NotifikasiWhatsapp::where('penyewaan_id', $penyewaan->id)
        ->where('jenis', 'penyewaan_dikonfirmasi')->count())->toBe(1);
});

test('nomor tidak valid tidak membuat notifikasi dan transaksi tetap berhasil', function () {
    $penyewaan = penyewaanWa('menunggu', '123');

    $penyewaan->update(['status' => 'dikonfirmasi']);

    expect($penyewaan->fresh()->status)->toBe('dikonfirmasi')
        ->and(NotifikasiWhatsapp::where('penyewaan_id', $penyewaan->id)->count())->toBe(0);
});

test('staf membuka notifikasi tercatat dibuka dan redirect wa.me', function () {
    $petugas = User::factory()->create(['role' => 'petugas']);
    $penyewaan = penyewaanWa('dikonfirmasi');
    $notifikasi = NotifikasiWhatsappLayanan::penyewaanDikonfirmasi($penyewaan);

    $this->actingAs($petugas)
        ->post(route('admin.notifikasi-whatsapp.buka', $notifikasi))
        ->assertRedirect($notifikasi->tautanWa());

    $notifikasi->refresh();
    expect($notifikasi->status)->toBe('sudah_dibuka')
        ->and($notifikasi->dibuka_oleh)->toBe($petugas->id)
        ->and($notifikasi->dibuka_pada)->not->toBeNull();
});

test('abaikan oleh petugas dan daftar tampil untuk owner memantau', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $petugas = User::factory()->create(['role' => 'petugas']);
    $penyewaan = penyewaanWa('dikonfirmasi');
    $notifikasi = NotifikasiWhatsappLayanan::penyewaanDikonfirmasi($penyewaan);

    $this->actingAs($admin)
        ->get(route('admin.notifikasi-whatsapp.index'))
        ->assertOk()
        ->assertSee('belum terkirim')
        ->assertSee($penyewaan->kode_penyewaan);

    // Owner hanya memantau: aksi abaikan/buka khusus petugas.
    $this->actingAs($admin)
        ->post(route('admin.notifikasi-whatsapp.abaikan', $notifikasi))
        ->assertForbidden();
    $this->actingAs($admin)
        ->post(route('admin.notifikasi-whatsapp.buka', $notifikasi))
        ->assertForbidden();

    $this->actingAs($petugas)
        ->post(route('admin.notifikasi-whatsapp.abaikan', $notifikasi))
        ->assertRedirect();

    expect($notifikasi->fresh()->status)->toBe('diabaikan');
});

test('customer ditolak dan tamu diarahkan ke login', function () {
    $customer = User::factory()->create(['role' => 'customer']);
    $penyewaan = penyewaanWa('dikonfirmasi');
    $notifikasi = NotifikasiWhatsappLayanan::penyewaanDikonfirmasi($penyewaan);

    $this->actingAs($customer)
        ->get(route('admin.notifikasi-whatsapp.index'))->assertForbidden();
    $this->actingAs($customer)
        ->post(route('admin.notifikasi-whatsapp.buka', $notifikasi))->assertForbidden();

    auth()->logout();
    $this->get(route('admin.notifikasi-whatsapp.index'))
        ->assertRedirect(route('login'));
});

test('command pengingat membuat untuk kembali besok dan idempoten hari sama', function () {
    $penyewaan = penyewaanWa('berlangsung', '081234567890', [
        'tanggal_sewa' => now()->subDay()->toDateString(),
        'tanggal_rencana_kembali' => now()->addDay()->toDateString(),
    ]);

    Artisan::call('rentalku:notifikasi-pengingat-pengembalian');
    Artisan::call('rentalku:notifikasi-pengingat-pengembalian');

    expect(NotifikasiWhatsapp::where('penyewaan_id', $penyewaan->id)
        ->where('jenis', 'pengingat_pengembalian')->count())->toBe(1);
});
