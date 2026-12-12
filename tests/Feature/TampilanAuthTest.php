<?php

test('halaman login memakai tampilan RENTALKU berbahasa Indonesia', function () {
    $this->get('/login')
        ->assertOk()
        ->assertSee('RENTALKU')
        ->assertSee('Masuk ke RENTALKU')
        ->assertSee('Kata Sandi')
        ->assertSee('Ingat saya')
        ->assertSee('Lupa kata sandi?')
        ->assertSee('Daftar di sini')
        ->assertDontSee('Forgot your password')
        ->assertDontSee('Remember me');
});

test('halaman register memakai tampilan RENTALKU berbahasa Indonesia', function () {
    $this->get('/register')
        ->assertOk()
        ->assertSee('RENTALKU')
        ->assertSee('Buat Akun Customer')
        ->assertSee('Daftar Sekarang')
        ->assertSee('Sudah punya akun?')
        ->assertDontSee('Forgot your password')
        ->assertDontSee('Remember me');
});
