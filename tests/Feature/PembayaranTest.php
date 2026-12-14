<?php

use App\Models\Pembayaran;
use App\Models\Penyewaan;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

function buatPenyewaanBayar(array $ubah = []): Penyewaan
{
    $pelanggan = buatPelanggan();
    $kendaraan = buatKendaraan(['harga_sewa_harian' => 300000]);

    return Penyewaan::create(array_merge([
        'kode_penyewaan' => 'SW-'.fake()->unique()->numerify('#####'),
        'pelanggan_id' => $pelanggan->id,
        'kendaraan_id' => $kendaraan->id,
        'tanggal_sewa' => '2026-12-10',
        'tanggal_rencana_kembali' => '2026-12-12',
        'durasi_sewa' => 2,
        'harga_sewa_harian' => 300000,
        'total_biaya' => 600000,
        'status' => 'dikonfirmasi',
    ], $ubah));
}

test('pembayaran tunai dicatat petugas langsung berhasil dan masuk pendapatan', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $petugas = User::factory()->create(['role' => 'petugas']);
    $penyewaan = buatPenyewaanBayar();

    $this->actingAs($petugas)
        ->post(route('admin.pembayaran.store'), [
            'penyewaan_id' => $penyewaan->id,
            'tanggal_pembayaran' => '2026-12-06 10:00:00',
            'jumlah_bayar' => 200000,
            'metode_pembayaran' => 'tunai',
        ])
        ->assertRedirect();

    $bayar = Pembayaran::first();

    expect($bayar->kode_pembayaran)->toBe('BYR-00001')
        ->and($bayar->status_pembayaran)->toBe('berhasil');

    $this->actingAs($admin)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('200.000');
});

test('bukti transfer dicatat petugas menunggu verifikasi sampai admin memverifikasi', function () {
    Storage::fake('privat');
    Storage::fake('public');
    $admin = User::factory()->create(['role' => 'admin']);
    $petugas = User::factory()->create(['role' => 'petugas']);
    $penyewaan = buatPenyewaanBayar();

    $this->actingAs($petugas)
        ->post(route('admin.pembayaran.store'), [
            'penyewaan_id' => $penyewaan->id,
            'tanggal_pembayaran' => '2026-12-06 11:00:00',
            'jumlah_bayar' => 600000,
            'metode_pembayaran' => 'transfer',
            'bukti_pembayaran' => UploadedFile::fake()->image('bukti.jpg'),
        ])
        ->assertRedirect();

    $bayar = Pembayaran::first();

    // Sudah ada bukti: status eksplisit menunggu_verifikasi,
    // belum berhasil sampai admin memverifikasi.
    expect($bayar->status_pembayaran)->toBe('menunggu_verifikasi');
    Storage::disk('privat')->assertExists($bayar->bukti_pembayaran);
    Storage::disk('public')->assertMissing($bayar->bukti_pembayaran);

    $this->actingAs($admin)
        ->post(route('admin.pembayaran.verifikasi', $bayar))
        ->assertRedirect();

    expect($bayar->fresh()->status_pembayaran)->toBe('berhasil');
});

test('jumlah bayar yang melebihi sisa tagihan ditolak', function () {
    $petugas = User::factory()->create(['role' => 'petugas']);
    $penyewaan = buatPenyewaanBayar();

    $this->actingAs($petugas)
        ->from(route('admin.pembayaran.create'))
        ->post(route('admin.pembayaran.store'), [
            'penyewaan_id' => $penyewaan->id,
            'tanggal_pembayaran' => '2026-12-06 11:00:00',
            'jumlah_bayar' => 700000,
            'metode_pembayaran' => 'tunai',
        ])
        ->assertRedirect(route('admin.pembayaran.create'))
        ->assertSessionHasErrors('jumlah_bayar');

    expect(Pembayaran::count())->toBe(0);
});

test('transfer tanpa bukti ditolak, petugas mencatat pembayaran, verifikasi khusus admin', function () {
    $petugas = User::factory()->create(['role' => 'petugas']);
    $penyewaan = buatPenyewaanBayar();

    $this->actingAs($petugas)
        ->from(route('admin.pembayaran.create'))
        ->post(route('admin.pembayaran.store'), [
            'penyewaan_id' => $penyewaan->id,
            'tanggal_pembayaran' => '2026-12-06 11:00:00',
            'jumlah_bayar' => 100000,
            'metode_pembayaran' => 'e_wallet',
        ])
        ->assertSessionHasErrors('bukti_pembayaran');

    $bayar = Pembayaran::create([
        'kode_pembayaran' => 'BYR-99999',
        'penyewaan_id' => $penyewaan->id,
        'tanggal_pembayaran' => '2026-12-06 12:00:00',
        'jumlah_bayar' => 100000,
        'metode_pembayaran' => 'qris',
        'status_pembayaran' => 'menunggu',
    ]);

    // Petugas boleh melihat daftar dan detail transaksi...
    $this->actingAs($petugas)
        ->get(route('admin.pembayaran.index'))
        ->assertOk();

    $this->actingAs($petugas)
        ->get(route('admin.pembayaran.show', $bayar))
        ->assertOk();

    // Petugas boleh membuka form pencatatan pembayaran...
    $this->actingAs($petugas)
        ->get(route('admin.pembayaran.create'))
        ->assertOk();

    // ...tetapi verifikasi dan penolakan pembayaran khusus admin/owner.
    $this->actingAs($petugas)
        ->post(route('admin.pembayaran.verifikasi', $bayar))
        ->assertForbidden();

    $this->actingAs($petugas)
        ->post(route('admin.pembayaran.tolak', $bayar))
        ->assertForbidden();

    expect($bayar->fresh()->status_pembayaran)->toBe('menunggu');
});
