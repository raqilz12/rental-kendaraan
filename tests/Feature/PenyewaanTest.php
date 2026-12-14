<?php

use App\Models\Kendaraan;
use App\Models\Pelanggan;
use App\Models\Pembayaran;
use App\Models\Penyewaan;
use App\Models\User;

function buatPelanggan(array $ubah = []): Pelanggan
{
    return Pelanggan::create(array_merge([
        'kode_pelanggan' => 'PLG-'.fake()->unique()->numerify('####'),
        'nama_lengkap' => 'Budi Santoso',
        'nik' => fake()->unique()->numerify('320101##########'),
        'nomor_hp' => '081234567890',
        'alamat' => 'Jl. Melati',
        'status' => 'aktif',
    ], $ubah));
}

function buatKendaraan(array $ubah = []): Kendaraan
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

test('petugas membuat penyewaan dan total dihitung di server', function () {
    $petugas = User::factory()->create(['role' => 'petugas']);
    $pelanggan = buatPelanggan();
    $kendaraan = buatKendaraan();

    $this->actingAs($petugas)
        ->post(route('admin.penyewaan.store'), [
            'pelanggan_id' => $pelanggan->id,
            'kendaraan_id' => $kendaraan->id,
            'tanggal_sewa' => '2026-12-10',
            'tanggal_rencana_kembali' => '2026-12-13',
            'durasi_sewa' => 99,
            'total_biaya' => 1,
            'catatan' => 'Antar bandara',
        ])
        ->assertRedirect();

    $penyewaan = Penyewaan::first();

    expect($penyewaan)->not->toBeNull()
        ->and($penyewaan->kode_penyewaan)->toBe('SW-00001')
        ->and($penyewaan->durasi_sewa)->toBe(3)
        ->and((float) $penyewaan->total_biaya)->toBe(900000.0)
        ->and($penyewaan->status)->toBe('menunggu')
        ->and($kendaraan->fresh()->status)->toBe('tersedia');
});

test('periode penyewaan yang bertabrakan ditolak', function () {
    $petugas = User::factory()->create(['role' => 'petugas']);
    $pelanggan = buatPelanggan();
    $kendaraan = buatKendaraan();

    $this->actingAs($petugas)->post(route('admin.penyewaan.store'), [
        'pelanggan_id' => $pelanggan->id,
        'kendaraan_id' => $kendaraan->id,
        'tanggal_sewa' => '2026-12-10',
        'tanggal_rencana_kembali' => '2026-12-12',
    ])->assertRedirect();

    $this->actingAs($petugas)
        ->from(route('admin.penyewaan.create'))
        ->post(route('admin.penyewaan.store'), [
            'pelanggan_id' => $pelanggan->id,
            'kendaraan_id' => $kendaraan->id,
            'tanggal_sewa' => '2026-12-11',
            'tanggal_rencana_kembali' => '2026-12-15',
        ])
        ->assertRedirect(route('admin.penyewaan.create'))
        ->assertSessionHasErrors('kendaraan_id');

    expect(Penyewaan::count())->toBe(1);
});

test('mulai sewa mengubah status kendaraan menjadi disewa', function () {
    $petugas = User::factory()->create(['role' => 'petugas']);
    $pelanggan = buatPelanggan();
    $kendaraan = buatKendaraan();

    $this->actingAs($petugas)->post(route('admin.penyewaan.store'), [
        'pelanggan_id' => $pelanggan->id,
        'kendaraan_id' => $kendaraan->id,
        'tanggal_sewa' => '2026-12-10',
        'tanggal_rencana_kembali' => '2026-12-12',
    ]);

    $penyewaan = Penyewaan::first();

    $this->actingAs($petugas)
        ->post(route('admin.penyewaan.konfirmasi', $penyewaan))
        ->assertRedirect();

    // Konfirmasi belum menyerahkan kendaraan: status kendaraan tetap
    // tersedia sampai penyewaan dimulai.
    expect($penyewaan->fresh()->status)->toBe('dikonfirmasi')
        ->and($kendaraan->fresh()->status)->toBe('tersedia');

    // Mulai sewa mensyaratkan pembayaran lunas (2 hari x Rp300.000).
    Pembayaran::create([
        'kode_pembayaran' => 'BYR-LUNAS-1',
        'penyewaan_id' => $penyewaan->id,
        'tanggal_pembayaran' => '2026-12-09 10:00:00',
        'jumlah_bayar' => 600000,
        'metode_pembayaran' => 'tunai',
        'status_pembayaran' => 'berhasil',
    ]);

    $this->actingAs($petugas)
        ->post(route('admin.penyewaan.mulai', $penyewaan))
        ->assertRedirect();

    expect($penyewaan->fresh()->status)->toBe('berlangsung')
        ->and($kendaraan->fresh()->status)->toBe('disewa');
});

test('petugas dapat memproses penyewaan tetapi tidak dapat menghapusnya', function () {
    $petugas = User::factory()->create(['role' => 'petugas']);
    $pelanggan = buatPelanggan();
    $kendaraan = buatKendaraan();

    $this->actingAs($petugas)
        ->get(route('admin.penyewaan.index'))
        ->assertOk();

    $this->actingAs($petugas)
        ->post(route('admin.penyewaan.store'), [
            'pelanggan_id' => $pelanggan->id,
            'kendaraan_id' => $kendaraan->id,
            'tanggal_sewa' => '2026-12-10',
            'tanggal_rencana_kembali' => '2026-12-12',
        ])
        ->assertRedirect();

    $penyewaan = Penyewaan::first();

    expect($penyewaan)->not->toBeNull()
        ->and($penyewaan->status)->toBe('menunggu');

    // Konfirmasi adalah pekerjaan operasional petugas.
    $this->actingAs($petugas)
        ->post(route('admin.penyewaan.konfirmasi', $penyewaan))
        ->assertRedirect();

    expect($penyewaan->fresh()->status)->toBe('dikonfirmasi');

    // Menghapus penyewaan khusus admin.
    $this->actingAs($petugas)
        ->delete(route('admin.penyewaan.destroy', $penyewaan))
        ->assertForbidden();

    expect(Penyewaan::count())->toBe(1);
});
