<?php

use App\Models\DokumentasiKendaraan;
use App\Models\Geofence;
use App\Models\Kendaraan;
use App\Models\PelacakanGps;
use App\Models\Pelanggan;
use App\Models\Pembayaran;
use App\Models\Pengembalian;
use App\Models\Penyewaan;
use App\Models\User;

// Helper khusus file ini; akhiran Laporan agar tidak bentrok
// dengan helper di file test lain.
function penggunaLaporan(string $role): User
{
    return User::factory()->create(['role' => $role]);
}

function kendaraanLaporan(array $ubah = []): Kendaraan
{
    return Kendaraan::create(array_merge([
        'kode_kendaraan' => 'KDR-'.fake()->unique()->numerify('####'),
        'nama_kendaraan' => 'Avanza Laporan',
        'jenis_kendaraan' => 'Mobil',
        'merek' => 'Toyota',
        'nomor_polisi' => fake()->unique()->bothify('B #### ??'),
        'tahun' => 2022,
        'harga_sewa_harian' => 300000,
        'status' => 'tersedia',
    ], $ubah));
}

function pelangganLaporan(array $ubah = []): Pelanggan
{
    return Pelanggan::create(array_merge([
        'kode_pelanggan' => 'PLG-'.fake()->unique()->numerify('####'),
        'nama_lengkap' => 'Pelanggan Laporan',
        'nik' => fake()->unique()->numerify('320101##########'),
        'nomor_hp' => '081234567890',
        'alamat' => 'Jl. Melati',
        'status' => 'aktif',
    ], $ubah));
}

function penyewaanLaporan(Kendaraan $kendaraan, Pelanggan $pelanggan, array $ubah = []): Penyewaan
{
    return Penyewaan::create(array_merge([
        'kode_penyewaan' => 'SW-'.fake()->unique()->numerify('#####'),
        'pelanggan_id' => $pelanggan->id,
        'kendaraan_id' => $kendaraan->id,
        'tanggal_sewa' => '2026-12-05',
        'tanggal_rencana_kembali' => '2026-12-07',
        'durasi_sewa' => 2,
        'harga_sewa_harian' => 300000,
        'total_biaya' => 600000,
        'status' => 'selesai',
    ], $ubah));
}

function pembayaranLaporan(Penyewaan $penyewaan, array $ubah = []): Pembayaran
{
    return Pembayaran::create(array_merge([
        'kode_pembayaran' => 'BYR-'.fake()->unique()->numerify('#####'),
        'penyewaan_id' => $penyewaan->id,
        'tanggal_pembayaran' => '2026-12-06 10:00:00',
        'jumlah_bayar' => 600000,
        'metode_pembayaran' => 'qris',
        'status_pembayaran' => 'berhasil',
    ], $ubah));
}

/**
 * Data Desember 2026: pendapatan berhasil 600.000 (QRIS) + 300.000 (tunai)
 * = 900.000. Pembayaran menunggu 999.000 dan pembayaran berhasil
 * November 500.000 tidak boleh ikut terhitung.
 */
function dataLaporanDesember(): array
{
    $kendaraan = kendaraanLaporan();
    $pelanggan = pelangganLaporan();
    $penyewaan = penyewaanLaporan($kendaraan, $pelanggan, ['kode_penyewaan' => 'SW-LAPORAN-1']);

    pembayaranLaporan($penyewaan, [
        'kode_pembayaran' => 'BYR-LAPORAN-1',
        'jumlah_bayar' => 600000,
        'metode_pembayaran' => 'qris',
        'status_pembayaran' => 'berhasil',
        'tanggal_pembayaran' => '2026-12-06 10:00:00',
    ]);
    pembayaranLaporan($penyewaan, [
        'kode_pembayaran' => 'BYR-LAPORAN-2',
        'jumlah_bayar' => 300000,
        'metode_pembayaran' => 'tunai',
        'status_pembayaran' => 'berhasil',
        'tanggal_pembayaran' => '2026-12-20 10:00:00',
    ]);
    pembayaranLaporan($penyewaan, [
        'kode_pembayaran' => 'BYR-LAPORAN-3',
        'jumlah_bayar' => 999000,
        'metode_pembayaran' => 'qris',
        'status_pembayaran' => 'menunggu',
        'tanggal_pembayaran' => '2026-12-21 10:00:00',
    ]);
    pembayaranLaporan($penyewaan, [
        'kode_pembayaran' => 'BYR-LAPORAN-LALU',
        'jumlah_bayar' => 500000,
        'metode_pembayaran' => 'qris',
        'status_pembayaran' => 'berhasil',
        'tanggal_pembayaran' => '2026-11-30 10:00:00',
    ]);

    Pengembalian::create([
        'kode_pengembalian' => 'KB-LAPORAN-1',
        'penyewaan_id' => $penyewaan->id,
        'tanggal_pengembalian' => '2026-12-08 10:00:00',
        'kondisi_sebelum' => 'Baik',
        'kondisi_sesudah' => 'Baik, terlambat',
        'keterlambatan_hari' => 1,
        'denda_keterlambatan' => 150000,
        'biaya_kerusakan' => 0,
    ]);

    $zona = Geofence::create([
        'nama' => 'Area Pool Laporan',
        'latitude' => -6.2000000,
        'longitude' => 106.8166667,
        'radius_meter' => 5000,
        'aktif' => true,
    ]);

    PelacakanGps::create([
        'kendaraan_id' => $kendaraan->id,
        'penyewaan_id' => $penyewaan->id,
        'geofence_id' => $zona->id,
        'latitude' => -6.3000000,
        'longitude' => 106.9000000,
        'akurasi' => 15,
        'jarak_dari_pusat_meter' => 14321.50,
        'status_geofence' => 'di_luar',
        'waktu_pelacakan' => '2026-12-06 12:00:00',
    ]);

    DokumentasiKendaraan::create([
        'penyewaan_id' => $penyewaan->id,
        'kendaraan_id' => $kendaraan->id,
        'jenis' => 'sebelum',
        'waktu_dokumentasi' => '2026-12-05 09:00:00',
    ]);

    return [$kendaraan, $pelanggan, $penyewaan];
}

test('admin melihat ringkasan laporan dengan pendapatan hanya pembayaran berhasil dalam periode', function () {
    dataLaporanDesember();

    $this->actingAs(penggunaLaporan('admin'))
        ->get(route('admin.laporan.index', [
            'tanggal_mulai' => '2026-12-01',
            'tanggal_selesai' => '2026-12-31',
        ]))
        ->assertOk()
        ->assertSee('Laporan Admin')
        // 600.000 + 300.000; menunggu dan bulan lalu tidak terhitung.
        ->assertSee('Rp 900.000')
        ->assertDontSee('Rp 1.400.000')
        ->assertDontSee('Rp 1.899.000')
        // Pendapatan per metode.
        ->assertSee('Rp 600.000')
        ->assertSee('Rp 300.000')
        // Denda pengembalian periode.
        ->assertSee('Rp 150.000')
        ->assertSee('SW-LAPORAN-1')
        ->assertSee('BYR-LAPORAN-1')
        ->assertDontSee('BYR-LAPORAN-LALU')
        ->assertSee('Area Pool Laporan')
        ->assertSee('Di luar area');
});

test('filter tanggal laporan membatasi data dan rentang terbalik ditolak', function () {
    dataLaporanDesember();
    $admin = penggunaLaporan('admin');

    // Periode November hanya memuat pembayaran berhasil 500.000.
    // Tabel penyewaan periode kosong; kode SW-LAPORAN-1 tetap tampil
    // sebagai referensi pada tabel pembayaran November, jadi yang
    // diperiksa adalah pesan kosong dan kode pembayarannya.
    $this->actingAs($admin)
        ->get(route('admin.laporan.index', [
            'tanggal_mulai' => '2026-11-01',
            'tanggal_selesai' => '2026-11-30',
        ]))
        ->assertOk()
        ->assertSee('Rp 500.000')
        ->assertSee('BYR-LAPORAN-LALU')
        ->assertSee('Tidak ada penyewaan pada periode dan filter ini.')
        ->assertDontSee('BYR-LAPORAN-1');

    $this->actingAs($admin)
        ->get(route('admin.laporan.index', [
            'tanggal_mulai' => '2026-12-31',
            'tanggal_selesai' => '2026-12-01',
        ]))
        ->assertSessionHasErrors('tanggal_selesai');
});

test('admin mengekspor csv penyewaan berisi header dan baris periode', function () {
    [$kendaraan, $pelanggan] = dataLaporanDesember();

    // Nama pelanggan diawali "=" harus dinetralkan dari CSV injection.
    $pelangganRumus = pelangganLaporan(['nama_lengkap' => '=SUM(A1:A2)']);
    penyewaanLaporan($kendaraan, $pelangganRumus, ['kode_penyewaan' => 'SW-LAPORAN-2']);
    penyewaanLaporan($kendaraan, $pelanggan, [
        'kode_penyewaan' => 'SW-LAPORAN-LALU',
        'tanggal_sewa' => '2026-11-05',
        'tanggal_rencana_kembali' => '2026-11-07',
    ]);

    $respons = $this->actingAs(penggunaLaporan('admin'))
        ->get(route('admin.laporan.ekspor', [
            'jenis' => 'penyewaan',
            'tanggal_mulai' => '2026-12-01',
            'tanggal_selesai' => '2026-12-31',
        ]))
        ->assertOk();

    expect($respons->headers->get('content-type'))->toContain('text/csv')
        ->and($respons->headers->get('content-disposition'))
        ->toContain('laporan-penyewaan-2026-12-01-2026-12-31.csv');

    $isi = $respons->streamedContent();

    expect($isi)->toContain('Kode Penyewaan')
        ->toContain('SW-LAPORAN-1')
        ->toContain('SW-LAPORAN-2')
        ->toContain("'=SUM(A1:A2)")
        ->not->toContain('SW-LAPORAN-LALU');
});

test('ekspor csv jenis lain bekerja dan jenis tidak valid ditolak', function () {
    dataLaporanDesember();
    $admin = penggunaLaporan('admin');
    $filter = ['tanggal_mulai' => '2026-12-01', 'tanggal_selesai' => '2026-12-31'];

    foreach (['pembayaran', 'pengembalian', 'geofence', 'dokumentasi'] as $jenis) {
        $respons = $this->actingAs($admin)
            ->get(route('admin.laporan.ekspor', ['jenis' => $jenis] + $filter))
            ->assertOk();

        expect($respons->streamedContent())->not->toBeEmpty();
    }

    $this->actingAs($admin)
        ->get(route('admin.laporan.ekspor', ['jenis' => 'rahasia'] + $filter))
        ->assertNotFound();
});

test('petugas dan customer ditolak dari laporan', function () {
    dataLaporanDesember();

    foreach (['petugas', 'customer'] as $role) {
        $pengguna = penggunaLaporan($role);

        $this->actingAs($pengguna)
            ->get(route('admin.laporan.index'))
            ->assertForbidden();

        $this->actingAs($pengguna)
            ->get(route('admin.laporan.ekspor', ['jenis' => 'penyewaan']))
            ->assertForbidden();
    }
});

test('tamu diarahkan ke login saat membuka laporan', function () {
    $this->get(route('admin.laporan.index'))
        ->assertRedirect(route('login'));
});
