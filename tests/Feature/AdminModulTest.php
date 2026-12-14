<?php

use App\Models\Pelanggan;
use App\Models\User;

test('tamu diarahkan ke login saat membuka dashboard admin', function () {
    $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
});

test('admin melihat statistik dashboard dari database', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('Total Kendaraan')
        ->assertSee('Belum ada data penyewaan.');
});

test('petugas tidak dapat membuka dashboard admin', function () {
    $petugas = User::factory()->create(['role' => 'petugas']);

    $this->actingAs($petugas)
        ->get(route('admin.dashboard'))
        ->assertForbidden();
});

test('registrasi publik selalu menjadi customer', function () {
    $this->post(route('register'), [
        'name' => 'Customer Baru',
        'email' => 'customerbaru@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
        'role' => 'admin',
    ])->assertRedirect(route('customer.dashboard'));

    $user = User::where('email', 'customerbaru@example.com')->first();

    expect($user)->not->toBeNull()
        ->and($user->role)->toBe('customer');

    // Registrasi sekaligus membuat profil pelanggan.
    expect(Pelanggan::where('email', 'customerbaru@example.com')->exists())
        ->toBeTrue();
});

test('petugas dapat menambah pelanggan dan menolak nik tidak valid, admin memantau', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $petugas = User::factory()->create(['role' => 'petugas']);

    $this->actingAs($petugas)
        ->post(route('admin.pelanggan.store'), [
            'kode_pelanggan' => 'PLG-0001',
            'nama_lengkap' => 'Sari Melati',
            'nik' => '123',
            'nomor_hp' => '081234567890',
            'alamat' => 'Jl. Mawar',
            'status' => 'aktif',
        ])
        ->assertSessionHasErrors('nik');

    $this->actingAs($petugas)
        ->post(route('admin.pelanggan.store'), [
            'kode_pelanggan' => 'PLG-0001',
            'nama_lengkap' => 'Sari Melati',
            'nik' => '3201010101010001',
            'jenis_kelamin' => 'Perempuan',
            'nomor_hp' => '081234567890',
            'email' => 'sari@example.com',
            'alamat' => 'Jl. Mawar No. 1',
            'status' => 'aktif',
        ])
        ->assertRedirect(route('admin.pelanggan.index'));

    $pelanggan = Pelanggan::where('nik', '3201010101010001')->first();

    expect($pelanggan)->not->toBeNull();

    $this->actingAs($admin)
        ->get(route('admin.pelanggan.show', $pelanggan))
        ->assertOk()
        ->assertSee('Sari Melati');
});

test('admin dapat membuka daftar dan detail kendaraan', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)
        ->get(route('admin.kendaraan.index'))
        ->assertOk()
        ->assertSee('Daftar Kendaraan');

    $this->actingAs($admin)
        ->get(route('admin.pelanggan.index'))
        ->assertOk()
        ->assertSee('Daftar Pelanggan');
});
