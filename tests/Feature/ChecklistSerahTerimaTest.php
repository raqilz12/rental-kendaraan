<?php

use App\Models\ChecklistSerahTerima;
use App\Models\Kendaraan;
use App\Models\Pelanggan;
use App\Models\Penyewaan;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

// Helper khusus file ini; akhiran Checklist agar tidak bentrok
// dengan helper di file test lain.
function petugasChecklist(): User
{
    return User::factory()->create(['role' => 'petugas']);
}

function penyewaanChecklist(string $status = 'dikonfirmasi'): Penyewaan
{
    $pelanggan = Pelanggan::create([
        'kode_pelanggan' => 'PLG-'.fake()->unique()->numerify('####'),
        'nama_lengkap' => 'Pelanggan Checklist',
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

function dataChecklist(string $jenis = 'sebelum', array $timpah = []): array
{
    return array_merge([
        'jenis' => $jenis,
        'odometer_km' => 45120,
        'bahan_bakar' => 'tiga_perempat',
        'kondisi_ban' => 'baik',
        'kondisi_bodi' => 'cukup',
        'kondisi_interior' => 'baik',
        'kondisi_mesin' => 'baik',
        'kelistrikan_ac' => 'baik',
        'kelengkapan' => [
            'stnk' => '1',
            'kunci_cadangan' => '1',
            'dongkrak' => '1',
            'ban_serep' => '1',
            'segitiga_pengaman' => '1',
            'p3k' => '1',
            // apar sengaja tidak dicentang.
        ],
        'catatan' => 'Baret halus di bumper belakang.',
        'nama_penerima' => 'Pelanggan Checklist',
    ], $timpah);
}

function checklistTersimpan(Penyewaan $penyewaan, User $petugas, string $jenis = 'sebelum', array $timpah = []): ChecklistSerahTerima
{
    return ChecklistSerahTerima::create(array_merge([
        'penyewaan_id' => $penyewaan->id,
        'kendaraan_id' => $penyewaan->kendaraan_id,
        'petugas_id' => $petugas->id,
        'jenis' => $jenis,
        'odometer_km' => 45120,
        'bahan_bakar' => 'tiga_perempat',
        'kondisi_ban' => 'baik',
        'kelengkapan' => ['stnk' => true, 'apar' => false],
        'waktu_serah_terima' => now()->subHour(),
    ], $timpah));
}

test('petugas dapat membuat checklist sebelum penyewaan lengkap', function () {
    Storage::fake('privat');
    Storage::fake('public');
    $petugas = petugasChecklist();
    $penyewaan = penyewaanChecklist('dikonfirmasi');

    $this->actingAs($petugas)
        ->post(route('admin.penyewaan.checklist.store', $penyewaan), dataChecklist('sebelum'))
        ->assertRedirect(route('admin.penyewaan.checklist.index', $penyewaan))
        ->assertSessionHas('success');

    $checklist = ChecklistSerahTerima::first();

    expect($checklist)->not->toBeNull()
        ->and($checklist->penyewaan_id)->toBe($penyewaan->id)
        ->and($checklist->kendaraan_id)->toBe($penyewaan->kendaraan_id)
        ->and($checklist->petugas_id)->toBe($petugas->id)
        ->and($checklist->jenis)->toBe('sebelum')
        ->and($checklist->odometer_km)->toBe(45120)
        ->and($checklist->bahan_bakar)->toBe('tiga_perempat')
        ->and($checklist->kondisi_bodi)->toBe('cukup')
        ->and($checklist->kelengkapan['stnk'])->toBeTrue()
        ->and($checklist->kelengkapan['apar'])->toBeFalse()
        ->and($checklist->nama_penerima)->toBe('Pelanggan Checklist')
        ->and($checklist->waktu_serah_terima)->not->toBeNull();
});

test('checklist jenis yang sama untuk penyewaan yang sama ditolak', function () {
    $petugas = petugasChecklist();
    $penyewaan = penyewaanChecklist('dikonfirmasi');
    checklistTersimpan($penyewaan, $petugas, 'sebelum');

    $this->actingAs($petugas)
        ->from(route('admin.penyewaan.checklist.create', [$penyewaan, 'jenis' => 'sebelum']))
        ->post(route('admin.penyewaan.checklist.store', $penyewaan), dataChecklist('sebelum'))
        ->assertSessionHasErrors('jenis');

    expect(ChecklistSerahTerima::count())->toBe(1);
});

test('checklist sesudah ditolak saat penyewaan belum berlangsung', function (string $status) {
    $petugas = petugasChecklist();
    $penyewaan = penyewaanChecklist($status);

    $this->actingAs($petugas)
        ->from(route('admin.penyewaan.checklist.index', $penyewaan))
        ->post(route('admin.penyewaan.checklist.store', $penyewaan), dataChecklist('sesudah'))
        ->assertSessionHasErrors('jenis');

    expect(ChecklistSerahTerima::count())->toBe(0);
})->with(['menunggu', 'dikonfirmasi']);

test('checklist sebelum ditolak saat penyewaan masih menunggu', function () {
    $petugas = petugasChecklist();
    $penyewaan = penyewaanChecklist('menunggu');

    $this->actingAs($petugas)
        ->from(route('admin.penyewaan.checklist.index', $penyewaan))
        ->post(route('admin.penyewaan.checklist.store', $penyewaan), dataChecklist('sebelum'))
        ->assertSessionHasErrors('jenis');

    expect(ChecklistSerahTerima::count())->toBe(0);
});

test('index menampilkan perbandingan dan selisih odometer', function () {
    $petugas = petugasChecklist();
    $penyewaan = penyewaanChecklist('selesai');
    checklistTersimpan($penyewaan, $petugas, 'sebelum', ['odometer_km' => 45120]);
    checklistTersimpan($penyewaan, $petugas, 'sesudah', [
        'odometer_km' => 45470,
        'bahan_bakar' => 'setengah',
    ]);

    $this->actingAs($petugas)
        ->get(route('admin.penyewaan.checklist.index', $penyewaan))
        ->assertOk()
        ->assertSee('Sebelum Penyewaan')
        ->assertSee('Sesudah Penyewaan')
        ->assertSee('350 km')
        ->assertSee('45.120')
        ->assertSee('45.470');
});

test('tanda tangan tersimpan privat dan hanya staf yang dapat membuka', function () {
    Storage::fake('privat');
    Storage::fake('public');
    $petugas = petugasChecklist();
    $customer = User::factory()->create(['role' => 'customer']);
    $penyewaan = penyewaanChecklist('dikonfirmasi');

    $this->actingAs($petugas)
        ->post(route('admin.penyewaan.checklist.store', $penyewaan), dataChecklist('sebelum', [
            'tanda_tangan' => UploadedFile::fake()->image('tanda-tangan.jpg'),
        ]))
        ->assertSessionHas('success');

    $checklist = ChecklistSerahTerima::first();

    expect($checklist->tanda_tangan)->not->toBeNull();
    Storage::disk('privat')->assertExists($checklist->tanda_tangan);
    Storage::disk('public')->assertMissing($checklist->tanda_tangan);

    $this->actingAs($petugas)
        ->get(route('admin.checklist.tanda-tangan', $checklist))
        ->assertOk();

    $this->actingAs($customer)
        ->get(route('admin.checklist.tanda-tangan', $checklist))
        ->assertForbidden();
});

test('customer ditolak dari checklist dan tamu diarahkan ke login', function () {
    $petugas = petugasChecklist();
    $customer = User::factory()->create(['role' => 'customer']);
    $penyewaan = penyewaanChecklist('dikonfirmasi');
    $checklist = checklistTersimpan($penyewaan, $petugas);

    $this->actingAs($customer)
        ->get(route('admin.penyewaan.checklist.index', $penyewaan))
        ->assertForbidden();
    $this->actingAs($customer)
        ->post(route('admin.penyewaan.checklist.store', $penyewaan), dataChecklist())
        ->assertForbidden();
    $this->actingAs($customer)
        ->get(route('admin.checklist.edit', $checklist))
        ->assertForbidden();
    $this->actingAs($customer)
        ->delete(route('admin.checklist.destroy', $checklist))
        ->assertForbidden();

    auth()->logout();

    $this->get(route('admin.penyewaan.checklist.index', $penyewaan))
        ->assertRedirect(route('login'));
});

test('petugas tidak dapat menghapus checklist tetapi admin dapat', function () {
    Storage::fake('privat');
    Storage::fake('public');
    $petugas = petugasChecklist();
    $admin = User::factory()->create(['role' => 'admin']);
    $penyewaan = penyewaanChecklist('dikonfirmasi');
    Storage::disk('privat')->put('checklist-serah-terima/ttd.jpg', 'ttd');
    $checklist = checklistTersimpan($penyewaan, $petugas, 'sebelum', [
        'tanda_tangan' => 'checklist-serah-terima/ttd.jpg',
    ]);

    $this->actingAs($petugas)
        ->delete(route('admin.checklist.destroy', $checklist))
        ->assertForbidden();

    expect(ChecklistSerahTerima::count())->toBe(1);

    $this->actingAs($admin)
        ->delete(route('admin.checklist.destroy', $checklist))
        ->assertRedirect(route('admin.penyewaan.checklist.index', $penyewaan))
        ->assertSessionHas('success');

    expect(ChecklistSerahTerima::count())->toBe(0);
    Storage::disk('privat')->assertMissing('checklist-serah-terima/ttd.jpg');
});

test('validasi odometer negatif dan kondisi tidak valid ditolak', function () {
    $petugas = petugasChecklist();
    $penyewaan = penyewaanChecklist('dikonfirmasi');

    $this->actingAs($petugas)
        ->from(route('admin.penyewaan.checklist.create', [$penyewaan, 'jenis' => 'sebelum']))
        ->post(route('admin.penyewaan.checklist.store', $penyewaan), dataChecklist('sebelum', [
            'odometer_km' => -10,
            'kondisi_ban' => 'hancur',
            'bahan_bakar' => 'meluap',
        ]))
        ->assertSessionHasErrors(['odometer_km', 'kondisi_ban', 'bahan_bakar']);

    expect(ChecklistSerahTerima::count())->toBe(0);
});
