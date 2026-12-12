<x-guest-layout>
    <h1 class="auth-title">Konfirmasi Kata Sandi</h1>
    <p class="auth-subtitle">
        Ini area aman aplikasi. Konfirmasi kata sandimu sebelum melanjutkan.
    </p>

    <form method="POST" action="{{ route('password.confirm') }}">
        @csrf

        <div class="auth-field">
            <label for="password">Kata Sandi</label>
            <input id="password" type="password" name="password"
                   required autocomplete="current-password" placeholder="Masukkan kata sandi">
            @error('password')
                <p class="auth-error">{{ $message }}</p>
            @enderror
        </div>

        <button type="submit" class="auth-btn">Konfirmasi</button>
    </form>
</x-guest-layout>
