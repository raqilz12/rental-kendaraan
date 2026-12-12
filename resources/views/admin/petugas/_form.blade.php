{{-- Form bersama tambah/edit akun petugas.
     Variabel: $petugas (null saat tambah). Role tidak ada di form:
     server yang memaksa role petugas. --}}
@php($petugas = $petugas ?? null)

<div class="grid">
    <div class="field">
        <label for="name">Nama Petugas</label>
        <input type="text" id="name" name="name" value="{{ old('name', $petugas?->name) }}"
               placeholder="Mis. Budi Santoso" required>
    </div>
    <div class="field">
        <label for="email">Email</label>
        <input type="email" id="email" name="email" value="{{ old('email', $petugas?->email) }}"
               placeholder="petugas@rentalku.test" required>
        <small>Email dipakai untuk login dan harus unik.</small>
    </div>
    <div class="field">
        <label for="password">Password</label>
        <input type="password" id="password" name="password" autocomplete="new-password"
               @if(! $petugas) required @endif>
        <small>
            Minimal 8 karakter.
            @if($petugas)
                Kosongkan bila password tidak ingin diubah.
            @endif
        </small>
    </div>
    <div class="field">
        <label for="password_confirmation">Konfirmasi Password</label>
        <input type="password" id="password_confirmation" name="password_confirmation"
               autocomplete="new-password" @if(! $petugas) required @endif>
        <small>
            {{ $petugas
                ? 'Wajib diisi sama persis bila password diisi.'
                : 'Ulangi password yang sama persis.' }}
        </small>
    </div>
</div>
