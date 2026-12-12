<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;

// Helper khusus file ini; akhiran Petugas agar tidak bentrok
// dengan helper di file test lain.
function penggunaPetugas(string $role, array $ubah = []): User
{
    return User::factory()->create(array_merge(['role' => $role], $ubah));
}

function isianPetugas(array $ubah = []): array
{
    return array_merge([
        'name' => 'Budi Petugas',
        'email' => 'budi.petugas@rentalku.test',
        'password' => 'rahasia-petugas',
        'password_confirmation' => 'rahasia-petugas',
    ], $ubah);
}

test('admin membuat akun petugas dengan role dipaksa petugas dan password ter-hash', function () {
    $admin = penggunaPetugas('admin');

    // Role yang dikirim lewat input tidak boleh dipakai server.
    $this->actingAs($admin)
        ->post(route('admin.petugas.store'), isianPetugas(['role' => 'admin']))
        ->assertRedirect(route('admin.petugas.index'))
        ->assertSessionHas('success');

    $petugas = User::where('email', 'budi.petugas@rentalku.test')->first();

    expect($petugas)->not->toBeNull()
        ->and($petugas->name)->toBe('Budi Petugas')
        ->and($petugas->role)->toBe('petugas')
        ->and($petugas->password)->not->toBe('rahasia-petugas')
        ->and(Hash::check('rahasia-petugas', $petugas->password))->toBeTrue();
});

test('index hanya menampilkan petugas dan pencarian nama email bekerja', function () {
    $admin = penggunaPetugas('admin', ['name' => 'Admin Utama']);
    penggunaPetugas('petugas', ['name' => 'Budi Petugas', 'email' => 'budi@rentalku.test']);
    penggunaPetugas('petugas', ['name' => 'Sari Petugas', 'email' => 'sari@rentalku.test']);
    penggunaPetugas('customer', ['name' => 'Citra Customer', 'email' => 'citra@rentalku.test']);

    $this->actingAs($admin)
        ->get(route('admin.petugas.index'))
        ->assertOk()
        ->assertSee('Data Petugas')
        ->assertSee('Budi Petugas')
        ->assertSee('sari@rentalku.test')
        ->assertDontSee('Citra Customer')
        ->assertDontSee('citra@rentalku.test');

    $this->actingAs($admin)
        ->get(route('admin.petugas.index', ['q' => 'sari']))
        ->assertOk()
        ->assertSee('Sari Petugas')
        ->assertDontSee('Budi Petugas');
});

test('email duplikat ditolak saat membuat petugas', function () {
    $admin = penggunaPetugas('admin');
    penggunaPetugas('customer', ['email' => 'sudah.ada@rentalku.test']);

    $this->actingAs($admin)
        ->post(route('admin.petugas.store'), isianPetugas(['email' => 'sudah.ada@rentalku.test']))
        ->assertSessionHasErrors('email');

    expect(User::where('email', 'sudah.ada@rentalku.test')->count())->toBe(1)
        ->and(User::where('role', 'petugas')->count())->toBe(0);
});

test('password tanpa konfirmasi berbeda atau terlalu pendek ditolak', function () {
    $admin = penggunaPetugas('admin');

    $tanpaKonfirmasi = isianPetugas();
    unset($tanpaKonfirmasi['password_confirmation']);

    foreach ([
        $tanpaKonfirmasi,
        isianPetugas(['password_confirmation' => 'tidak-sama-sekali']),
        isianPetugas(['password' => 'pendek', 'password_confirmation' => 'pendek']),
    ] as $isian) {
        $this->actingAs($admin)
            ->post(route('admin.petugas.store'), $isian)
            ->assertSessionHasErrors('password');
    }

    expect(User::where('role', 'petugas')->count())->toBe(0);
});

test('update tanpa password tidak mengubah password dan email sendiri tetap diterima', function () {
    $admin = penggunaPetugas('admin');
    $petugas = penggunaPetugas('petugas', [
        'name' => 'Nama Lama',
        'email' => 'petugas.lama@rentalku.test',
    ]);
    $hashLama = $petugas->password;

    $this->actingAs($admin)
        ->put(route('admin.petugas.update', $petugas), [
            'name' => 'Nama Baru',
            // Email yang sama dengan miliknya sendiri bukan duplikat.
            'email' => 'petugas.lama@rentalku.test',
            'password' => '',
            'password_confirmation' => '',
            // Role dari input tetap tidak boleh mengubah role.
            'role' => 'admin',
        ])
        ->assertRedirect(route('admin.petugas.index'))
        ->assertSessionHas('success');

    $petugas->refresh();

    expect($petugas->name)->toBe('Nama Baru')
        ->and($petugas->role)->toBe('petugas')
        ->and($petugas->password)->toBe($hashLama);
});

test('update dengan password mengubah password dan email milik akun lain ditolak', function () {
    $admin = penggunaPetugas('admin');
    $petugas = penggunaPetugas('petugas', ['email' => 'petugas@rentalku.test']);
    penggunaPetugas('customer', ['email' => 'customer@rentalku.test']);

    // Email milik akun lain tidak boleh dipakai.
    $this->actingAs($admin)
        ->put(route('admin.petugas.update', $petugas), [
            'name' => $petugas->name,
            'email' => 'customer@rentalku.test',
        ])
        ->assertSessionHasErrors('email');

    // Password baru tanpa konfirmasi yang sama ditolak.
    $this->actingAs($admin)
        ->put(route('admin.petugas.update', $petugas), [
            'name' => $petugas->name,
            'email' => 'petugas@rentalku.test',
            'password' => 'password-baru-petugas',
        ])
        ->assertSessionHasErrors('password');

    $this->actingAs($admin)
        ->put(route('admin.petugas.update', $petugas), [
            'name' => $petugas->name,
            'email' => 'petugas.baru@rentalku.test',
            'password' => 'password-baru-petugas',
            'password_confirmation' => 'password-baru-petugas',
        ])
        ->assertRedirect(route('admin.petugas.index'));

    $petugas->refresh();

    expect($petugas->email)->toBe('petugas.baru@rentalku.test')
        ->and(Hash::check('password-baru-petugas', $petugas->password))->toBeTrue()
        // Password bawaan factory tidak berlaku lagi.
        ->and(Hash::check('password', $petugas->password))->toBeFalse();
});

test('petugas dan customer ditolak 403 dari manajemen petugas', function () {
    $target = penggunaPetugas('petugas', ['email' => 'target@rentalku.test']);

    foreach (['petugas', 'customer'] as $role) {
        $pengguna = penggunaPetugas($role);

        $this->actingAs($pengguna)
            ->get(route('admin.petugas.index'))
            ->assertForbidden();

        $this->actingAs($pengguna)
            ->post(route('admin.petugas.store'), isianPetugas([
                'email' => 'baru.'.$role.'@rentalku.test',
            ]))
            ->assertForbidden();

        $this->actingAs($pengguna)
            ->delete(route('admin.petugas.destroy', $target))
            ->assertForbidden();
    }

    expect(User::where('email', 'target@rentalku.test')->exists())->toBeTrue()
        ->and(User::where('email', 'like', 'baru.%@rentalku.test')->count())->toBe(0);
});

test('admin mengakses user non-petugas lewat route petugas mendapat 404', function () {
    $admin = penggunaPetugas('admin');
    $adminLain = penggunaPetugas('admin', ['email' => 'admin.lain@rentalku.test']);
    $customer = penggunaPetugas('customer', ['email' => 'customer@rentalku.test']);

    foreach ([$adminLain, $customer, $admin] as $bukanPetugas) {
        $this->actingAs($admin)
            ->get(route('admin.petugas.show', $bukanPetugas))
            ->assertNotFound();

        $this->actingAs($admin)
            ->get(route('admin.petugas.edit', $bukanPetugas))
            ->assertNotFound();

        $this->actingAs($admin)
            ->put(route('admin.petugas.update', $bukanPetugas), [
                'name' => 'Diubah Paksa',
                'email' => 'diubah.'.$bukanPetugas->id.'@rentalku.test',
            ])
            ->assertNotFound();

        // Termasuk menghapus dirinya sendiri: tetap 404 dan akun utuh.
        $this->actingAs($admin)
            ->delete(route('admin.petugas.destroy', $bukanPetugas))
            ->assertNotFound();
    }

    expect(User::whereIn('id', [$admin->id, $adminLain->id, $customer->id])->count())->toBe(3)
        ->and(User::where('name', 'Diubah Paksa')->count())->toBe(0);
});

test('admin menghapus akun petugas', function () {
    $admin = penggunaPetugas('admin');
    $petugas = penggunaPetugas('petugas', ['email' => 'dihapus@rentalku.test']);

    $this->actingAs($admin)
        ->delete(route('admin.petugas.destroy', $petugas))
        ->assertRedirect(route('admin.petugas.index'))
        ->assertSessionHas('success');

    expect(User::where('email', 'dihapus@rentalku.test')->exists())->toBeFalse();
});

test('tamu diarahkan ke login saat membuka data petugas', function () {
    $this->get(route('admin.petugas.index'))
        ->assertRedirect(route('login'));
});
