<?php

use App\Models\Pelanggan;
use App\Models\User;

function customerProfil(string $nama = 'Customer Profil'): User
{
    $user = User::factory()->create(['role' => 'customer', 'name' => $nama]);

    Pelanggan::create([
        'user_id' => $user->id,
        'kode_pelanggan' => 'PLG-'.fake()->unique()->numerify('####'),
        'nama_lengkap' => $nama,
        'nik' => '3201010101010001',
        'nomor_hp' => '081234567890',
        'alamat' => 'Jl. Melati',
        'status' => 'aktif',
    ]);

    return $user;
}

test('customer melihat profil sendiri tanpa NIK penuh', function () {
    $customer = customerProfil();

    $this->actingAs($customer)
        ->get(route('customer.profil.index'))
        ->assertOk()
        ->assertSee('Informasi Akun')
        ->assertSee($customer->email)
        ->assertSee($customer->pelanggan->kode_pelanggan)
        ->assertSee('Edit Profil')
        ->assertDontSee('3201010101010001');
});

test('customer dapat mengedit nama, nomor HP, dan alamat profil sendiri', function () {
    $customer = customerProfil();
    $emailAwal = $customer->email;
    $kodeAwal = $customer->pelanggan->kode_pelanggan;

    $this->actingAs($customer)
        ->put(route('customer.profil.update'), [
            'nama_lengkap' => 'Nama Baru Profil',
            'nomor_hp' => '0812-9876-5432',
            'alamat' => 'Jl. Kenanga No. 5',
            // Field terlarang harus diabaikan.
            'email' => 'jahat@example.com',
            'role' => 'admin',
            'kode_pelanggan' => 'PLG-HACK',
            'status' => 'nonaktif',
        ])
        ->assertRedirect(route('customer.profil.index'))
        ->assertSessionHas('success');

    $customer->refresh();
    expect($customer->email)->toBe($emailAwal)
        ->and($customer->role)->toBe('customer')
        ->and($customer->pelanggan->nama_lengkap)->toBe('Nama Baru Profil')
        ->and($customer->pelanggan->nomor_hp)->toBe('081298765432')
        ->and($customer->pelanggan->alamat)->toBe('Jl. Kenanga No. 5')
        ->and($customer->pelanggan->kode_pelanggan)->toBe($kodeAwal)
        ->and($customer->pelanggan->status)->toBe('aktif');
});

test('nomor HP tidak valid ditolak', function () {
    $customer = customerProfil();

    $this->actingAs($customer)
        ->put(route('customer.profil.update'), [
            'nama_lengkap' => 'Customer Profil',
            'nomor_hp' => '12345',
        ])
        ->assertSessionHasErrors('nomor_hp');

    expect($customer->pelanggan->fresh()->nomor_hp)->toBe('081234567890');
});

test('admin dan petugas ditolak dari profil customer', function (string $role) {
    $user = User::factory()->create(['role' => $role]);

    $this->actingAs($user)->get(route('customer.profil.index'))->assertForbidden();
    $this->actingAs($user)
        ->put(route('customer.profil.update'), ['nama_lengkap' => 'X'])
        ->assertForbidden();
})->with(['admin', 'petugas']);

test('tamu diarahkan ke login dari profil customer', function () {
    $this->get(route('customer.profil.index'))->assertRedirect(route('login'));
});
