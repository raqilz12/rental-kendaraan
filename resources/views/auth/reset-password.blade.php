<x-guest-layout>
    <h1 class="auth-title">Buat Kata Sandi Baru</h1>
    <p class="auth-subtitle">Masukkan kata sandi baru untuk akun RENTALKU milikmu.</p>

    <form method="POST" action="{{ route('password.store') }}">
        @csrf

        <input type="hidden" name="token" value="{{ $request->route('token') }}">

        <div class="auth-field">
            <label for="email">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email', $request->email) }}"
                   required autofocus autocomplete="username" placeholder="nama@email.com">
            @error('email')
                <p class="auth-error">{{ $message }}</p>
            @enderror
        </div>

        <div class="auth-field">
            <label for="password">Kata Sandi Baru</label>
            <input id="password" type="password" name="password"
                   required autocomplete="new-password" placeholder="Buat kata sandi baru">
            @error('password')
                <p class="auth-error">{{ $message }}</p>
            @enderror
        </div>

        <div class="auth-field">
            <label for="password_confirmation">Konfirmasi Kata Sandi</label>
            <input id="password_confirmation" type="password" name="password_confirmation"
                   required autocomplete="new-password" placeholder="Ulangi kata sandi baru">
            @error('password_confirmation')
                <p class="auth-error">{{ $message }}</p>
            @enderror
        </div>

        <button type="submit" class="auth-btn">Simpan Kata Sandi Baru</button>
    </form>
</x-guest-layout>
