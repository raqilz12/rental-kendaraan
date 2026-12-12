<x-guest-layout>
    <h1 class="auth-title">Lupa Kata Sandi</h1>
    <p class="auth-subtitle">
        Tidak masalah. Masukkan alamat email akunmu, kami akan mengirim tautan
        untuk membuat kata sandi baru.
    </p>

    @if (session('status'))
        <div class="auth-status">{{ session('status') }}</div>
    @endif

    <form method="POST" action="{{ route('password.email') }}">
        @csrf

        <div class="auth-field">
            <label for="email">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}"
                   required autofocus placeholder="nama@email.com">
            @error('email')
                <p class="auth-error">{{ $message }}</p>
            @enderror
        </div>

        <button type="submit" class="auth-btn">Kirim Tautan Atur Ulang</button>

        <p class="auth-alt">
            Ingat kata sandimu?
            <a href="{{ route('login') }}" class="auth-link">Kembali masuk</a>
        </p>
    </form>
</x-guest-layout>
