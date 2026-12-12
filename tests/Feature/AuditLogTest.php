<?php

use App\Models\AuditLog;
use App\Models\Kendaraan;
use App\Models\PelacakanGps;
use App\Models\Pelanggan;
use App\Models\Pembayaran;
use App\Models\Penyewaan;
use App\Models\User;

// Helper khusus file ini; akhiran Audit agar tidak bentrok dengan
// helper di file test lain.

function pelangganAudit(): Pelanggan
{
    return Pelanggan::create([
        'kode_pelanggan' => 'PLG-'.fake()->unique()->numerify('####'),
        'nama_lengkap' => 'Pelanggan Audit',
        'nik' => fake()->unique()->numerify('320101##########'),
        'nomor_hp' => '081234567890',
        'alamat' => 'Jl. Audit',
        'status' => 'aktif',
    ]);
}

function kendaraanAudit(array $ubah = []): Kendaraan
{
    return Kendaraan::create(array_merge([
        'kode_kendaraan' => 'KDR-'.fake()->unique()->numerify('####'),
        'nama_kendaraan' => 'Avanza Audit',
        'jenis_kendaraan' => 'Mobil',
        'merek' => 'Toyota',
        'nomor_polisi' => fake()->unique()->bothify('B #### ??'),
        'tahun' => 2023,
        'harga_sewa_harian' => 300000,
        'status' => 'tersedia',
    ], $ubah));
}

function penyewaanAudit(Pelanggan $pelanggan, Kendaraan $kendaraan): Penyewaan
{
    return Penyewaan::create([
        'kode_penyewaan' => 'SW-'.fake()->unique()->numerify('#####'),
        'pelanggan_id' => $pelanggan->id,
        'kendaraan_id' => $kendaraan->id,
        'tanggal_sewa' => '2026-12-20',
        'tanggal_rencana_kembali' => '2026-12-21',
        'durasi_sewa' => 1,
        'harga_sewa_harian' => 300000,
        'total_biaya' => 300000,
        'status' => 'dikonfirmasi',
    ]);
}

test('membuat penyewaan dan pembayaran tercatat dengan pengguna admin', function () {
    $pelanggan = pelangganAudit();
    $kendaraan = kendaraanAudit();
    $admin = User::factory()->create(['role' => 'admin', 'name' => 'Admin Audit']);

    $this->actingAs($admin);
    $penyewaan = penyewaanAudit($pelanggan, $kendaraan);
    $pembayaran = Pembayaran::create([
        'kode_pembayaran' => 'BYR-'.fake()->unique()->numerify('#####'),
        'penyewaan_id' => $penyewaan->id,
        'tanggal_pembayaran' => now(),
        'jumlah_bayar' => 300000,
        'metode_pembayaran' => 'qris',
        'status_pembayaran' => 'menunggu',
    ]);

    $logPenyewaan = AuditLog::where('modul', 'penyewaan')
        ->where('aksi', 'dibuat')
        ->where('model_id', $penyewaan->id)
        ->first();
    expect($logPenyewaan)->not->toBeNull()
        ->and($logPenyewaan->user_id)->toBe($admin->id)
        ->and($logPenyewaan->nama_pengguna)->toBe('Admin Audit')
        ->and($logPenyewaan->role_pengguna)->toBe('admin')
        ->and($logPenyewaan->deskripsi)->toContain($penyewaan->kode_penyewaan);

    $logPembayaran = AuditLog::where('modul', 'pembayaran')
        ->where('aksi', 'dibuat')
        ->where('model_id', $pembayaran->id)
        ->first();
    expect($logPembayaran)->not->toBeNull()
        ->and($logPembayaran->user_id)->toBe($admin->id)
        ->and($logPembayaran->data_baru['status_pembayaran'])->toBe('menunggu');
});

test('update status pembayaran tercatat dengan data lama dan baru', function () {
    $penyewaan = penyewaanAudit(pelangganAudit(), kendaraanAudit());
    $pembayaran = Pembayaran::create([
        'kode_pembayaran' => 'BYR-'.fake()->unique()->numerify('#####'),
        'penyewaan_id' => $penyewaan->id,
        'tanggal_pembayaran' => now(),
        'jumlah_bayar' => 300000,
        'metode_pembayaran' => 'qris',
        'status_pembayaran' => 'menunggu_verifikasi',
    ]);
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin);
    $pembayaran->update(['status_pembayaran' => 'berhasil']);

    $log = AuditLog::where('modul', 'pembayaran')
        ->where('aksi', 'diperbarui')
        ->where('model_id', $pembayaran->id)
        ->latest('id')
        ->first();
    expect($log)->not->toBeNull()
        ->and($log->user_id)->toBe($admin->id)
        ->and($log->data_lama['status_pembayaran'])->toBe('menunggu_verifikasi')
        ->and($log->data_baru['status_pembayaran'])->toBe('berhasil');
});

test('menghapus kendaraan tercatat sebagai aksi dihapus', function () {
    $kendaraan = kendaraanAudit(['nama_kendaraan' => 'Kendaraan Dihapus Audit']);
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin);
    $kendaraan->delete();

    $log = AuditLog::where('modul', 'kendaraan')
        ->where('aksi', 'dihapus')
        ->where('model_id', $kendaraan->id)
        ->first();
    expect($log)->not->toBeNull()
        ->and($log->data_lama['nama_kendaraan'])->toBe('Kendaraan Dihapus Audit')
        ->and($log->data_baru)->toBeNull();
});

test('password pengguna tidak pernah masuk data audit', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin);
    $pengguna = User::factory()->create([
        'role' => 'petugas',
        'password' => 'rahasia-sekali',
    ]);
    $pengguna->update(['password' => 'rahasia-baru-sekali']);

    $logs = AuditLog::where('modul', 'pengguna')
        ->where('model_id', $pengguna->id)
        ->get();
    expect($logs)->not->toBeEmpty();

    foreach ($logs as $log) {
        expect($log->data_lama ?? [])->not->toHaveKey('password')
            ->and($log->data_baru ?? [])->not->toHaveKey('password')
            ->and(json_encode([$log->data_lama, $log->data_baru]))
            ->not->toContain($pengguna->password);
    }
});

test('nik pelanggan tidak masuk data audit', function () {
    $pelanggan = pelangganAudit();

    $log = AuditLog::where('modul', 'pelanggan')
        ->where('aksi', 'dibuat')
        ->where('model_id', $pelanggan->id)
        ->first();
    expect($log)->not->toBeNull()
        ->and($log->data_baru)->not->toHaveKey('nik');
});

test('admin membuka index dan show audit log serta filter modul bekerja', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $this->actingAs($admin);
    $kendaraan = kendaraanAudit(['nama_kendaraan' => 'Kendaraan Filter Audit']);
    penyewaanAudit(pelangganAudit(), $kendaraan);

    $this->get(route('admin.audit-log.index'))
        ->assertOk()
        ->assertSee('Audit Log')
        ->assertSee('Kendaraan Filter Audit');

    $this->get(route('admin.audit-log.index', ['modul' => 'penyewaan']))
        ->assertOk()
        ->assertSee('Penyewaan')
        ->assertDontSee('Kendaraan Filter Audit dibuat');

    $log = AuditLog::where('modul', 'kendaraan')
        ->where('model_id', $kendaraan->id)
        ->latest('id')
        ->first();
    $this->get(route('admin.audit-log.show', $log))
        ->assertOk()
        ->assertSee($log->deskripsi)
        ->assertSee('nama_kendaraan');
});

test('petugas dan customer ditolak, tamu diarahkan ke login', function () {
    $petugas = User::factory()->create(['role' => 'petugas']);
    $customer = User::factory()->create(['role' => 'customer']);
    $log = AuditLog::latest('id')->first()
        ?? AuditLog::create([
            'aksi' => 'dibuat',
            'modul' => 'kendaraan',
            'deskripsi' => 'Log contoh untuk uji akses.',
        ]);

    $this->actingAs($petugas)->get(route('admin.audit-log.index'))->assertForbidden();
    $this->actingAs($petugas)->get(route('admin.audit-log.show', $log))->assertForbidden();
    $this->actingAs($customer)->get(route('admin.audit-log.index'))->assertForbidden();
    $this->actingAs($customer)->get(route('admin.audit-log.show', $log))->assertForbidden();

    auth()->logout();
    $this->get(route('admin.audit-log.index'))->assertRedirect(route('login'));
});

test('titik gps tidak dicatat ke audit log', function () {
    $kendaraan = kendaraanAudit();
    $penyewaan = penyewaanAudit(pelangganAudit(), $kendaraan);

    PelacakanGps::create([
        'kendaraan_id' => $kendaraan->id,
        'penyewaan_id' => $penyewaan->id,
        'latitude' => -6.2,
        'longitude' => 106.8,
        'status_anomali' => 'normal',
        'waktu_pelacakan' => now(),
    ]);

    expect(AuditLog::where('model_type', PelacakanGps::class)->exists())->toBeFalse();
});
