<?php

use App\Models\DokumentasiKendaraan;
use App\Models\Kendaraan;
use App\Models\Pelanggan;
use App\Models\Penyewaan;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

// Helper khusus file ini; akhiran Dokumentasi agar tidak bentrok
// dengan helper di file test lain.
function petugasDokumentasi(): User
{
    return User::factory()->create(['role' => 'petugas']);
}

function penyewaanDokumentasi(string $status = 'dikonfirmasi'): Penyewaan
{
    $pelanggan = Pelanggan::create([
        'kode_pelanggan' => 'PLG-'.fake()->unique()->numerify('####'),
        'nama_lengkap' => 'Pelanggan Dokumentasi',
        'nik' => fake()->unique()->numerify('320101##########'),
        'nomor_hp' => '081234567890',
        'alamat' => 'Jl. Melati',
        'status' => 'aktif',
    ]);

    $kendaraan = Kendaraan::create([
        'kode_kendaraan' => 'KDR-'.fake()->unique()->numerify('####'),
        'nama_kendaraan' => 'Avanza',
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

function fotoDokumentasi(string $jenis = 'sebelum'): array
{
    return [
        'jenis' => $jenis,
        'foto_depan' => UploadedFile::fake()->image('depan.jpg'),
        'foto_belakang' => UploadedFile::fake()->image('belakang.jpg'),
        'foto_samping_kanan' => UploadedFile::fake()->image('kanan.jpg'),
        'foto_samping_kiri' => UploadedFile::fake()->image('kiri.jpg'),
        'foto_interior' => UploadedFile::fake()->image('interior.jpg'),
        'catatan' => 'Kondisi baik, BBM 3/4.',
    ];
}

function dokumentasiTersimpan(Penyewaan $penyewaan, User $petugas, string $jenis = 'sebelum'): DokumentasiKendaraan
{
    Storage::disk('public')->put('dokumentasi-kendaraan/lama-depan.jpg', 'foto-lama');

    return DokumentasiKendaraan::create([
        'penyewaan_id' => $penyewaan->id,
        'kendaraan_id' => $penyewaan->kendaraan_id,
        'petugas_id' => $petugas->id,
        'jenis' => $jenis,
        'foto_depan' => 'dokumentasi-kendaraan/lama-depan.jpg',
        'catatan' => 'Catatan awal.',
        'waktu_dokumentasi' => now()->subHour(),
    ]);
}

test('petugas dapat membuat dokumentasi sebelum penyewaan lengkap', function () {
    Storage::fake('privat');
    Storage::fake('public');
    $petugas = petugasDokumentasi();
    $penyewaan = penyewaanDokumentasi('dikonfirmasi');

    $this->actingAs($petugas)
        ->post(route('admin.penyewaan.dokumentasi.store', $penyewaan), fotoDokumentasi('sebelum'))
        ->assertRedirect(route('admin.penyewaan.dokumentasi.index', $penyewaan))
        ->assertSessionHas('success');

    $dokumentasi = DokumentasiKendaraan::first();

    expect($dokumentasi)->not->toBeNull()
        ->and($dokumentasi->penyewaan_id)->toBe($penyewaan->id)
        ->and($dokumentasi->kendaraan_id)->toBe($penyewaan->kendaraan_id)
        ->and($dokumentasi->petugas_id)->toBe($petugas->id)
        ->and($dokumentasi->jenis)->toBe('sebelum')
        ->and($dokumentasi->waktu_dokumentasi)->not->toBeNull();

    foreach (['foto_depan', 'foto_belakang', 'foto_samping_kanan', 'foto_samping_kiri', 'foto_interior'] as $kolom) {
        expect($dokumentasi->{$kolom})->not->toBeNull();
        Storage::disk('privat')->assertExists($dokumentasi->{$kolom});
        Storage::disk('public')->assertMissing($dokumentasi->{$kolom});
    }
});

test('dokumentasi jenis yang sama untuk penyewaan yang sama ditolak', function () {
    Storage::fake('privat');
    Storage::fake('public');
    $petugas = petugasDokumentasi();
    $penyewaan = penyewaanDokumentasi('dikonfirmasi');
    dokumentasiTersimpan($penyewaan, $petugas, 'sebelum');

    $this->actingAs($petugas)
        ->from(route('admin.penyewaan.dokumentasi.create', [$penyewaan, 'jenis' => 'sebelum']))
        ->post(route('admin.penyewaan.dokumentasi.store', $penyewaan), fotoDokumentasi('sebelum'))
        ->assertSessionHasErrors('jenis');

    expect(DokumentasiKendaraan::count())->toBe(1);
});

test('dokumentasi sesudah ditolak saat penyewaan belum berlangsung', function (string $status) {
    Storage::fake('privat');
    Storage::fake('public');
    $petugas = petugasDokumentasi();
    $penyewaan = penyewaanDokumentasi($status);

    $this->actingAs($petugas)
        ->from(route('admin.penyewaan.dokumentasi.index', $penyewaan))
        ->post(route('admin.penyewaan.dokumentasi.store', $penyewaan), fotoDokumentasi('sesudah'))
        ->assertSessionHasErrors('jenis');

    expect(DokumentasiKendaraan::count())->toBe(0);
})->with(['menunggu', 'dikonfirmasi']);

test('dokumentasi sebelum ditolak saat penyewaan masih menunggu', function () {
    Storage::fake('privat');
    Storage::fake('public');
    $petugas = petugasDokumentasi();
    $penyewaan = penyewaanDokumentasi('menunggu');

    $this->actingAs($petugas)
        ->from(route('admin.penyewaan.dokumentasi.index', $penyewaan))
        ->post(route('admin.penyewaan.dokumentasi.store', $penyewaan), fotoDokumentasi('sebelum'))
        ->assertSessionHasErrors('jenis');

    expect(DokumentasiKendaraan::count())->toBe(0);
});

test('foto tidak valid dan foto terlalu besar ditolak', function () {
    Storage::fake('privat');
    Storage::fake('public');
    $petugas = petugasDokumentasi();
    $penyewaan = penyewaanDokumentasi('dikonfirmasi');

    $data = fotoDokumentasi('sebelum');
    $data['foto_depan'] = UploadedFile::fake()->create('depan.txt', 10, 'text/plain');

    $this->actingAs($petugas)
        ->from(route('admin.penyewaan.dokumentasi.create', [$penyewaan, 'jenis' => 'sebelum']))
        ->post(route('admin.penyewaan.dokumentasi.store', $penyewaan), $data)
        ->assertSessionHasErrors('foto_depan');

    $data = fotoDokumentasi('sebelum');
    $data['foto_depan'] = UploadedFile::fake()->image('depan.jpg')->size(3000);

    $this->actingAs($petugas)
        ->from(route('admin.penyewaan.dokumentasi.create', [$penyewaan, 'jenis' => 'sebelum']))
        ->post(route('admin.penyewaan.dokumentasi.store', $penyewaan), $data)
        ->assertSessionHasErrors('foto_depan');

    expect(DokumentasiKendaraan::count())->toBe(0);
});

test('update mengganti satu foto menghapus file lama dan mencatat pemeriksa terakhir', function () {
    Storage::fake('privat');
    Storage::fake('public');
    $petugasAwal = petugasDokumentasi();
    $petugasBaru = petugasDokumentasi();
    $penyewaan = penyewaanDokumentasi('berlangsung');
    $dokumentasi = dokumentasiTersimpan($penyewaan, $petugasAwal, 'sebelum');

    $this->actingAs($petugasBaru)
        ->put(route('admin.dokumentasi.update', $dokumentasi), [
            'jenis' => 'sebelum',
            'foto_depan' => UploadedFile::fake()->image('depan-baru.jpg'),
            'catatan' => 'Catatan diperbarui.',
        ])
        ->assertRedirect(route('admin.penyewaan.dokumentasi.index', $penyewaan))
        ->assertSessionHas('success');

    $dokumentasi->refresh();

    expect($dokumentasi->foto_depan)->not->toBe('dokumentasi-kendaraan/lama-depan.jpg')
        ->and($dokumentasi->catatan)->toBe('Catatan diperbarui.')
        ->and($dokumentasi->petugas_id)->toBe($petugasBaru->id);

    Storage::disk('public')->assertMissing('dokumentasi-kendaraan/lama-depan.jpg');
    Storage::disk('privat')->assertExists($dokumentasi->foto_depan);
});

test('customer tidak dapat mengakses dokumentasi kondisi', function () {
    Storage::fake('privat');
    Storage::fake('public');
    $customer = User::factory()->create(['role' => 'customer']);
    $penyewaan = penyewaanDokumentasi('dikonfirmasi');

    $this->actingAs($customer)
        ->get(route('admin.penyewaan.dokumentasi.index', $penyewaan))
        ->assertForbidden();

    $this->actingAs($customer)
        ->post(route('admin.penyewaan.dokumentasi.store', $penyewaan), fotoDokumentasi('sebelum'))
        ->assertForbidden();

    expect(DokumentasiKendaraan::count())->toBe(0);
});

test('petugas tidak dapat menghapus dokumentasi tetapi admin dapat', function () {
    Storage::fake('privat');
    Storage::fake('public');
    $petugas = petugasDokumentasi();
    $admin = User::factory()->create(['role' => 'admin']);
    $penyewaan = penyewaanDokumentasi('dikonfirmasi');
    $dokumentasi = dokumentasiTersimpan($penyewaan, $petugas, 'sebelum');

    $this->actingAs($petugas)
        ->delete(route('admin.dokumentasi.destroy', $dokumentasi))
        ->assertForbidden();

    expect(DokumentasiKendaraan::count())->toBe(1);
    Storage::disk('public')->assertExists('dokumentasi-kendaraan/lama-depan.jpg');

    $this->actingAs($admin)
        ->delete(route('admin.dokumentasi.destroy', $dokumentasi))
        ->assertRedirect(route('admin.penyewaan.dokumentasi.index', $penyewaan))
        ->assertSessionHas('success');

    expect(DokumentasiKendaraan::count())->toBe(0);
    Storage::disk('public')->assertMissing('dokumentasi-kendaraan/lama-depan.jpg');
});
