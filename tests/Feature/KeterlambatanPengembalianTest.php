<?php

use App\Models\Kendaraan;
use App\Models\NotifikasiWhatsapp;
use App\Models\Pelanggan;
use App\Models\Pengembalian;
use App\Models\Penyewaan;
use App\Models\User;
use App\Services\PengembalianLayanan;
use Carbon\Carbon;
use Illuminate\Support\Facades\Artisan;

// Helper khusus file ini; akhiran Terlambat agar tidak bentrok
// dengan helper test lain.
function penyewaanTerlambat(array $ubah = [], string $nomorHp = '0812-3456-7890', ?User $user = null): Penyewaan
{
    $hariIni = Carbon::now('Asia/Jakarta');

    $pelanggan = Pelanggan::create([
        'user_id' => $user?->id,
        'kode_pelanggan' => 'PLG-'.fake()->unique()->numerify('####'),
        'nama_lengkap' => 'Penyewa Terlambat',
        'nik' => fake()->unique()->numerify('320101##########'),
        'nomor_hp' => $nomorHp,
        'alamat' => 'Jl. Melati',
        'status' => 'aktif',
    ]);

    $kendaraan = Kendaraan::create([
        'kode_kendaraan' => 'KDR-'.fake()->unique()->numerify('####'),
        'nama_kendaraan' => 'Ertiga Terlambat',
        'jenis_kendaraan' => 'Mobil',
        'merek' => 'Suzuki',
        'nomor_polisi' => fake()->unique()->bothify('B #### ??'),
        'tahun' => 2021,
        'transmisi' => 'Manual',
        'kapasitas_penumpang' => 7,
        'harga_sewa_harian' => 325000,
        'status' => 'disewa',
    ]);

    return Penyewaan::create(array_merge([
        'kode_penyewaan' => 'SW-'.fake()->unique()->numerify('#####'),
        'pelanggan_id' => $pelanggan->id,
        'kendaraan_id' => $kendaraan->id,
        'tanggal_sewa' => $hariIni->copy()->subDays(3)->toDateString(),
        'tanggal_rencana_kembali' => $hariIni->copy()->subDays(2)->toDateString(),
        'durasi_sewa' => 1,
        'harga_sewa_harian' => 325000,
        'total_biaya' => 325000,
        'status' => 'berlangsung',
    ], $ubah));
}

test('penyewaan berlangsung lewat batas terdeteksi terlambat dan estimasi denda konsisten dengan rumus pengembalian', function () {
    $penyewaan = penyewaanTerlambat();

    expect($penyewaan->hariTerlambat())->toBe(2)
        ->and($penyewaan->apakahTerlambat())->toBeTrue()
        ->and($penyewaan->estimasiDendaKeterlambatan())->toBe(650000.0);

    // Estimasi berjalan sama dengan denda bila dikembalikan hari ini.
    $hitung = (new PengembalianLayanan)->hitung(
        $penyewaan,
        Carbon::now('Asia/Jakarta')->toDateString()
    );
    expect($hitung['keterlambatan_hari'])->toBe(2)
        ->and($hitung['denda_keterlambatan'])->toBe(650000.0);

    // Tepat waktu (kembali hari ini) dan sudah selesai tidak terlambat.
    $hariIni = Carbon::now('Asia/Jakarta');
    $tepatWaktu = penyewaanTerlambat([
        'tanggal_rencana_kembali' => $hariIni->toDateString(),
    ]);
    $selesai = penyewaanTerlambat(['status' => 'selesai']);

    expect($tepatWaktu->hariTerlambat())->toBe(0)
        ->and($tepatWaktu->estimasiDendaKeterlambatan())->toBe(0.0)
        ->and($selesai->hariTerlambat())->toBe(0);
});

test('halaman pengembalian menampilkan daftar belum kembali dengan label terlambat dan estimasi denda', function () {
    $petugas = User::factory()->create(['role' => 'petugas']);
    $penyewaan = penyewaanTerlambat();

    // Riwayat pengembalian lama tetap tampil di bawahnya.
    $selesai = penyewaanTerlambat(['status' => 'selesai']);
    Pengembalian::create([
        'kode_pengembalian' => 'KB-'.fake()->unique()->numerify('#####'),
        'penyewaan_id' => $selesai->id,
        'tanggal_pengembalian' => now(),
        'keterlambatan_hari' => 0,
        'denda_keterlambatan' => 0,
        'biaya_kerusakan' => 0,
    ]);

    $this->actingAs($petugas)
        ->get(route('admin.pengembalian.index'))
        ->assertOk()
        ->assertSee('Belum Kembali')
        ->assertSee($penyewaan->kode_penyewaan)
        ->assertSee('Terlambat 2 hari')
        ->assertSee('Rp 650.000')
        ->assertSee('Catat Pengembalian')
        ->assertSee('Riwayat Pengembalian');

    // Owner hanya memantau: daftar terlihat, tombol catat tidak ada.
    $owner = User::factory()->create(['role' => 'admin']);
    $this->actingAs($owner)
        ->get(route('admin.pengembalian.index'))
        ->assertOk()
        ->assertSee('Belum Kembali')
        ->assertSee('Terlambat 2 hari')
        ->assertDontSee('Catat Pengembalian');
});

test('dashboard petugas dan customer menampilkan peringatan waktu sewa habis hanya untuk yang berhak', function () {
    $customer = User::factory()->create(['role' => 'customer']);
    $penyewaan = penyewaanTerlambat(user: $customer);

    $petugas = User::factory()->create(['role' => 'petugas']);
    $this->actingAs($petugas)
        ->get(route('petugas.dashboard'))
        ->assertOk()
        ->assertSee('penyewaan terlambat dikembalikan')
        ->assertSee('Terlambat 2 hari')
        ->assertSee('Rp 650.000');

    $this->actingAs($customer)
        ->get(route('customer.dashboard'))
        ->assertOk()
        ->assertSee('Waktu sewa sudah habis')
        ->assertSee($penyewaan->kode_penyewaan)
        ->assertSee('terlambat 2 hari')
        ->assertSee('Rp 650.000');

    // Customer lain tidak melihat peringatan penyewaan ini.
    $customerLain = User::factory()->create(['role' => 'customer']);
    penyewaanTerlambat([
        'tanggal_rencana_kembali' => Carbon::now('Asia/Jakarta')->addDays(2)->toDateString(),
    ], user: $customerLain);

    $this->actingAs($customerLain)
        ->get(route('customer.dashboard'))
        ->assertOk()
        ->assertDontSee('Waktu sewa sudah habis')
        ->assertDontSee($penyewaan->kode_penyewaan);
});

test('command pagi menyusun notifikasi whatsapp waktu sewa habis dan anti duplikat per hari', function () {
    $penyewaan = penyewaanTerlambat();

    Artisan::call('rentalku:notifikasi-pengingat-pengembalian');
    Artisan::call('rentalku:notifikasi-pengingat-pengembalian');

    $notifikasi = NotifikasiWhatsapp::where('penyewaan_id', $penyewaan->id)
        ->where('jenis', 'keterlambatan_pengembalian')
        ->get();

    expect($notifikasi)->toHaveCount(1)
        ->and($notifikasi->first()->nomor_tujuan)->toBe('6281234567890')
        ->and($notifikasi->first()->status)->toBe('menunggu')
        ->and($notifikasi->first()->pesan)->toContain('waktu sewa kendaraan Anda sudah habis')
        ->and($notifikasi->first()->pesan)->toContain('terlambat 2 hari')
        ->and($notifikasi->first()->pesan)->toContain('Rp650.000')
        ->and($notifikasi->first()->pesan)->toContain('0822-1081-8086')
        ->and($notifikasi->first()->labelJenis())->toBe('Waktu sewa habis (terlambat)');
});

test('penyewaan tepat waktu sudah kembali dan nomor tidak valid tidak dinotifikasi keterlambatan', function () {
    $hariIni = Carbon::now('Asia/Jakarta');

    $tepatWaktu = penyewaanTerlambat([
        'tanggal_rencana_kembali' => $hariIni->addDay()->toDateString(),
    ]);
    $sudahKembali = penyewaanTerlambat(['status' => 'selesai']);
    Pengembalian::create([
        'kode_pengembalian' => 'KB-'.fake()->unique()->numerify('#####'),
        'penyewaan_id' => $sudahKembali->id,
        'tanggal_pengembalian' => now(),
        'keterlambatan_hari' => 2,
        'denda_keterlambatan' => 650000,
        'biaya_kerusakan' => 0,
    ]);
    $nomorRusak = penyewaanTerlambat(nomorHp: '12345');

    Artisan::call('rentalku:notifikasi-pengingat-pengembalian');

    foreach ([$tepatWaktu, $sudahKembali, $nomorRusak] as $satu) {
        expect(NotifikasiWhatsapp::where('penyewaan_id', $satu->id)
            ->where('jenis', 'keterlambatan_pengembalian')->count())->toBe(0);
    }
});
