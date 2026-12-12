<?php

test('registration screen can be rendered', function () {
    $response = $this->get('/register');

    $response->assertStatus(200);
});

test('new users can register', function () {
    $response = $this->post('/register', [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    // Registrasi publik selalu menjadi customer, jadi diarahkan
    // ke dashboard customer.
    $this->assertAuthenticated();
    $response->assertRedirect(route('customer.dashboard', absolute: false));
});
