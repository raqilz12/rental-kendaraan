<x-guest-layout>
    <h1 class="auth-title">Masuk ke RENTALKU</h1>
    <p class="auth-subtitle">Masuk dengan akun admin, petugas, atau customer untuk melanjutkan.</p>

    @if (session('status'))
        <div class="auth-status">{{ session('status') }}</div>
    @endif

    <form method="POST" action="{{ route('login') }}">
        @csrf

        <div class="auth-field">
            <label for="email">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}"
                   required autofocus autocomplete="username" placeholder="nama@email.com">
            @error('email')
                <p class="auth-error">{{ $message }}</p>
            @enderror
        </div>

        <div class="auth-field">
            <label for="password">Kata Sandi</label>
            <input id="password" type="password" name="password"
                   required autocomplete="current-password" placeholder="Masukkan kata sandi">
            @error('password')
                <p class="auth-error">{{ $message }}</p>
            @enderror
        </div>

        <div class="auth-row">
            <label for="remember_me" class="auth-remember">
                <input id="remember_me" type="checkbox" name="remember">
                Ingat saya
            </label>

            @if (Route::has('password.request'))
                <a href="{{ route('password.request') }}" class="auth-link">Lupa kata sandi?</a>
            @endif
        </div>

        <button type="submit" class="auth-btn">Masuk</button>

        <p class="auth-alt">
            Belum punya akun?
            <a href="{{ route('register') }}" class="auth-link">Daftar di sini</a>
        </p>
    </form>
</x-guest-layout>
