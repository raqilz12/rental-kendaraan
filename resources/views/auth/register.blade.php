<x-guest-layout>
    <h1 class="auth-title">Buat Akun Customer</h1>
    <p class="auth-subtitle">Daftar untuk memesan kendaraan dan memantau penyewaanmu di RENTALKU.</p>

    <form method="POST" action="{{ route('register') }}">
        @csrf

        <div class="auth-field">
            <label for="name">Nama Lengkap</label>
            <input id="name" type="text" name="name" value="{{ old('name') }}"
                   required autofocus autocomplete="name" placeholder="Nama lengkap">
            @error('name')
                <p class="auth-error">{{ $message }}</p>
            @enderror
        </div>

        <div class="auth-field">
            <label for="email">Alamat Email</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}"
                   required autocomplete="username" placeholder="nama@email.com">
            @error('email')
                <p class="auth-error">{{ $message }}</p>
            @enderror
        </div>

        <div class="auth-field">
            <label for="password">Kata Sandi</label>
            <input id="password" type="password" name="password"
                   required autocomplete="new-password" placeholder="Buat kata sandi">
            @error('password')
                <p class="auth-error">{{ $message }}</p>
            @enderror
        </div>

        <div class="auth-field">
            <label for="password_confirmation">Konfirmasi Kata Sandi</label>
            <input id="password_confirmation" type="password" name="password_confirmation"
                   required autocomplete="new-password" placeholder="Ulangi kata sandi">
            @error('password_confirmation')
                <p class="auth-error">{{ $message }}</p>
            @enderror
        </div>

        <button type="submit" class="auth-btn">Daftar Sekarang</button>

        <p class="auth-alt">
            Sudah punya akun?
            <a href="{{ route('login') }}" class="auth-link">Masuk</a>
        </p>
    </form>
</x-guest-layout>
