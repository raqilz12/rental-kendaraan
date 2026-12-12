<x-guest-layout>
    <h1 class="auth-title">Verifikasi Email</h1>
    <p class="auth-subtitle">
        Terima kasih sudah mendaftar. Sebelum mulai, verifikasi alamat emailmu
        dengan mengeklik tautan yang baru saja kami kirim. Kalau belum menerima
        emailnya, kami bisa mengirim ulang.
    </p>

    @if (session('status') == 'verification-link-sent')
        <div class="auth-status">
            Tautan verifikasi baru sudah dikirim ke alamat email yang kamu daftarkan.
        </div>
    @endif

    <div class="auth-actions">
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <button type="submit" class="auth-btn">Kirim Ulang Email Verifikasi</button>
        </form>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="auth-btn auth-btn-muted">Keluar</button>
        </form>
    </div>
</x-guest-layout>
