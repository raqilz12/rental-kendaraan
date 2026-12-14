<?php

use App\Models\Kendaraan;
use App\Models\Pelanggan;
use App\Models\Pembayaran;
use App\Models\Pengembalian;
use App\Models\Penyewaan;
use App\Models\User;

// Helper khusus file ini; namanya diberi akhiran Role agar tidak
// bentrok dengan helper di PenyewaanTest/PembayaranTest/HomepageTest.
function penggunaRole(string $role): User
{
    return User::factory()->create(['role' => $role]);
}

function kendaraanRole(array $ubah = []): Kendaraan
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

function pelangganRole(array $ubah = []): Pelanggan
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

function penyewaanRole(array $ubah = []): Penyewaan
{
    return Penyewaan::create(array_merge([
        'kode_penyewaan' => 'SW-'.fake()->unique()->numerify('#####'),
        'pelanggan_id' => pelangganRole()->id,
        'kendaraan_id' => kendaraanRole()->id,
        'tanggal_sewa' => '2026-12-10',
        'tanggal_rencana_kembali' => '2026-12-12',
        'durasi_sewa' => 2,
        'harga_sewa_harian' => 300000,
        'total_biaya' => 600000,
        'status' => 'menunggu',
    ], $ubah));
}

function pembayaranRole(Penyewaan $penyewaan, array $ubah = []): Pembayaran
{
    return Pembayaran::create(array_merge([
        'kode_pembayaran' => 'BYR-'.fake()->unique()->numerify('#####'),
        'penyewaan_id' => $penyewaan->id,
        'tanggal_pembayaran' => '2026-12-06 10:00:00',
        'jumlah_bayar' => 600000,
        'metode_pembayaran' => 'qris',
        'status_pembayaran' => 'menunggu',
    ], $ubah));
}

test('petugas membuka dashboard petugas operasional sederhana', function () {
    $petugas = penggunaRole('petugas');
    kendaraanRole();
    kendaraanRole(['status' => 'disewa']);
    penyewaanRole();
    penyewaanRole(['status' => 'berlangsung']);

    $this->actingAs($petugas)
        ->get(route('petugas.dashboard'))
        ->assertOk()
        ->assertSee('Petugas Operasional')
        ->assertSee('Unit Tersedia')
        ->assertSee('Unit Disewa')
        ->assertSee('Unit Perawatan')
        ->assertSee('Penyewaan Berlangsung')
        ->assertSee('Tugas Hari Ini')
        ->assertSee('Dokumentasi Belum Lengkap')
        ->assertDontSee('Pendapatan');
});

test('petugas ditolak dari dashboard admin dan admin ditolak dari dashboard petugas', function () {
    $this->actingAs(penggunaRole('petugas'))
        ->get(route('admin.dashboard'))
        ->assertForbidden();

    $this->actingAs(penggunaRole('admin'))
        ->get(route('petugas.dashboard'))
        ->assertForbidden();
});

test('petugas hanya melihat kendaraan dan tidak dapat mengelolanya', function () {
    $petugas = penggunaRole('petugas');
    $kendaraan = kendaraanRole();

    $this->actingAs($petugas)
        ->get(route('admin.kendaraan.index'))
        ->assertOk();

    $this->actingAs($petugas)
        ->get(route('admin.kendaraan.show', $kendaraan))
        ->assertOk();

    $this->actingAs($petugas)
        ->get(route('admin.kendaraan.create'))
        ->assertForbidden();

    $this->actingAs($petugas)
        ->post(route('admin.kendaraan.store'), [])
        ->assertForbidden();

    $this->actingAs($petugas)
        ->get(route('admin.kendaraan.edit', $kendaraan))
        ->assertForbidden();

    $this->actingAs($petugas)
        ->put(route('admin.kendaraan.update', $kendaraan), [])
        ->assertForbidden();

    $this->actingAs($petugas)
        ->delete(route('admin.kendaraan.destroy', $kendaraan))
        ->assertForbidden();

    expect(Kendaraan::count())->toBe(1);
});

test('petugas mengelola pelanggan tetapi tidak dapat menghapusnya', function () {
    $petugas = penggunaRole('petugas');

    $this->actingAs($petugas)
        ->get(route('admin.pelanggan.index'))
        ->assertOk();

    $this->actingAs($petugas)
        ->get(route('admin.pelanggan.create'))
        ->assertOk();

    $this->actingAs($petugas)
        ->post(route('admin.pelanggan.store'), [
            'kode_pelanggan' => 'PLG-ROLE1',
            'nama_lengkap' => 'Sari Melati',
            'nik' => '3201010101010002',
            'jenis_kelamin' => 'Perempuan',
            'nomor_hp' => '081234567891',
            'email' => 'sari.role@example.com',
            'alamat' => 'Jl. Mawar No. 2',
            'status' => 'aktif',
        ])
        ->assertRedirect(route('admin.pelanggan.index'));

    $pelanggan = Pelanggan::where('kode_pelanggan', 'PLG-ROLE1')->first();

    expect($pelanggan)->not->toBeNull();

    $this->actingAs($petugas)
        ->get(route('admin.pelanggan.show', $pelanggan))
        ->assertOk();

    $this->actingAs($petugas)
        ->get(route('admin.pelanggan.edit', $pelanggan))
        ->assertOk();

    $this->actingAs($petugas)
        ->put(route('admin.pelanggan.update', $pelanggan), [
            'kode_pelanggan' => 'PLG-ROLE1',
            'nama_lengkap' => 'Sari Melati Diperbarui',
            'nik' => '3201010101010002',
            'jenis_kelamin' => 'Perempuan',
            'nomor_hp' => '081234567891',
            'email' => 'sari.role@example.com',
            'alamat' => 'Jl. Mawar No. 2',
            'status' => 'aktif',
        ])
        ->assertRedirect(route('admin.pelanggan.index'));

    expect($pelanggan->fresh()->nama_lengkap)->toBe('Sari Melati Diperbarui');

    $this->actingAs($petugas)
        ->delete(route('admin.pelanggan.destroy', $pelanggan))
        ->assertForbidden();

    expect(Pelanggan::whereKey($pelanggan->id)->exists())->toBeTrue();
});

test('petugas memproses penyewaan tetapi tidak dapat menghapusnya', function () {
    $petugas = penggunaRole('petugas');
    $pelanggan = pelangganRole();
    $kendaraan = kendaraanRole();

    $this->actingAs($petugas)
        ->get(route('admin.penyewaan.index'))
        ->assertOk();

    $this->actingAs($petugas)
        ->get(route('admin.penyewaan.create'))
        ->assertOk();

    // Route hitung tidak boleh tertangkap route show.
    $this->actingAs($petugas)
        ->getJson(route('admin.penyewaan.hitung', [
            'kendaraan_id' => $kendaraan->id,
            'tanggal_sewa' => '2026-12-10',
            'tanggal_rencana_kembali' => '2026-12-12',
        ]))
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

    expect($penyewaan)->not->toBeNull();

    $this->actingAs($petugas)
        ->get(route('admin.penyewaan.show', $penyewaan))
        ->assertOk();

    $this->actingAs($petugas)
        ->get(route('admin.penyewaan.edit', $penyewaan))
        ->assertOk();

    $this->actingAs($petugas)
        ->put(route('admin.penyewaan.update', $penyewaan), [
            'pelanggan_id' => $pelanggan->id,
            'kendaraan_id' => $kendaraan->id,
            'tanggal_sewa' => '2026-12-10',
            'tanggal_rencana_kembali' => '2026-12-13',
        ])
        ->assertRedirect();

    $this->actingAs($petugas)
        ->post(route('admin.penyewaan.konfirmasi', $penyewaan))
        ->assertRedirect();

    // Mulai sewa mensyaratkan lunas: setelah update total menjadi
    // 3 hari x Rp300.000 = Rp900.000.
    pembayaranRole($penyewaan, [
        'jumlah_bayar' => 900000,
        'metode_pembayaran' => 'tunai',
        'status_pembayaran' => 'berhasil',
    ]);

    $this->actingAs($petugas)
        ->post(route('admin.penyewaan.mulai', $penyewaan))
        ->assertRedirect();

    expect($penyewaan->fresh()->status)->toBe('berlangsung');

    $this->actingAs($petugas)
        ->delete(route('admin.penyewaan.destroy', $penyewaan))
        ->assertForbidden();

    expect(Penyewaan::count())->toBe(1);
});

test('petugas dapat membatalkan penyewaan yang menunggu', function () {
    $petugas = penggunaRole('petugas');
    $penyewaan = penyewaanRole();

    $this->actingAs($petugas)
        ->post(route('admin.penyewaan.batal', $penyewaan))
        ->assertRedirect();

    expect($penyewaan->fresh()->status)->toBe('dibatalkan');
});

test('petugas hanya melihat pembayaran dan verifikasi khusus admin', function () {
    $petugas = penggunaRole('petugas');
    $pembayaran = pembayaranRole(penyewaanRole(['status' => 'dikonfirmasi']));

    $this->actingAs($petugas)
        ->get(route('admin.pembayaran.index'))
        ->assertOk();

    $this->actingAs($petugas)
        ->get(route('admin.pembayaran.show', $pembayaran))
        ->assertOk();

    $this->actingAs($petugas)
        ->get(route('admin.pembayaran.create'))
        ->assertForbidden();

    $this->actingAs($petugas)
        ->post(route('admin.pembayaran.store'), [])
        ->assertForbidden();

    $this->actingAs($petugas)
        ->get(route('admin.pembayaran.edit', $pembayaran))
        ->assertForbidden();

    $this->actingAs($petugas)
        ->put(route('admin.pembayaran.update', $pembayaran), [])
        ->assertForbidden();

    $this->actingAs($petugas)
        ->post(route('admin.pembayaran.verifikasi', $pembayaran))
        ->assertForbidden();

    $this->actingAs($petugas)
        ->post(route('admin.pembayaran.tolak', $pembayaran))
        ->assertForbidden();

    $this->actingAs($petugas)
        ->delete(route('admin.pembayaran.destroy', $pembayaran))
        ->assertForbidden();

    expect($pembayaran->fresh()->status_pembayaran)->toBe('menunggu');
});

test('petugas dapat membuka dan memproses pengembalian', function () {
    $petugas = penggunaRole('petugas');
    $penyewaan = penyewaanRole(['status' => 'berlangsung']);
    $pengembalian = Pengembalian::create([
        'kode_pengembalian' => 'KB-ROLE1',
        'penyewaan_id' => penyewaanRole(['status' => 'selesai'])->id,
        'tanggal_pengembalian' => '2026-12-12 10:00:00',
        'kondisi_sebelum' => 'Baik',
        'kondisi_sesudah' => 'Baik',
        'keterlambatan_hari' => 0,
        'denda_keterlambatan' => 0,
        'biaya_kerusakan' => 0,
    ]);

    $this->actingAs($petugas)
        ->get(route('admin.pengembalian.index'))
        ->assertOk();

    $this->actingAs($petugas)
        ->get(route('admin.pengembalian.create'))
        ->assertOk();

    $this->actingAs($petugas)
        ->get(route('admin.pengembalian.show', $pengembalian))
        ->assertOk();

    $this->actingAs($petugas)
        ->post(route('admin.pengembalian.store'), [
            'penyewaan_id' => $penyewaan->id,
            'tanggal_pengembalian' => '2026-12-12',
            'kondisi_sebelum' => 'Baik',
            'kondisi_sesudah' => 'Baik',
            'biaya_kerusakan' => 0,
        ])
        ->assertRedirect();

    expect($penyewaan->fresh()->status)->toBe('selesai');
});

test('admin tetap dapat membuka seluruh modul staf', function () {
    $admin = penggunaRole('admin');
    $kendaraan = kendaraanRole();
    $pelanggan = pelangganRole();
    $penyewaan = penyewaanRole();
    $pembayaran = pembayaranRole($penyewaan);

    foreach ([
        route('admin.dashboard'),
        route('admin.kendaraan.index'),
        route('admin.kendaraan.create'),
        route('admin.kendaraan.show', $kendaraan),
        route('admin.kendaraan.edit', $kendaraan),
        route('admin.pelanggan.index'),
        route('admin.pelanggan.create'),
        route('admin.pelanggan.show', $pelanggan),
        route('admin.pelanggan.edit', $pelanggan),
        route('admin.penyewaan.index'),
        route('admin.penyewaan.create'),
        route('admin.penyewaan.show', $penyewaan),
        route('admin.penyewaan.edit', $penyewaan),
        route('admin.pembayaran.index'),
        route('admin.pembayaran.create'),
        route('admin.pembayaran.show', $pembayaran),
        route('admin.pembayaran.edit', $pembayaran),
        route('admin.pengembalian.index'),
        route('admin.pengembalian.create'),
    ] as $url) {
        $this->actingAs($admin)->get($url)->assertOk();
    }
});

test('customer ditolak dari seluruh area staf', function () {
    $customer = penggunaRole('customer');

    foreach ([
        route('admin.dashboard'),
        route('petugas.dashboard'),
        route('admin.kendaraan.index'),
        route('admin.pelanggan.index'),
        route('admin.penyewaan.index'),
        route('admin.pembayaran.index'),
        route('admin.pengembalian.index'),
    ] as $url) {
        $this->actingAs($customer)->get($url)->assertForbidden();
    }
});
