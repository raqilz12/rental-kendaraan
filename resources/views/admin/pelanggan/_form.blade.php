@if($errors->any())
    <ul class="error-list">
        @foreach($errors->all() as $error)
            <li>{{ $error }}</li>
        @endforeach
    </ul>
@endif

<form action="{{ $action }}" method="POST">
    @csrf
    @if($method !== 'POST')
        @method($method)
    @endif

    <div class="grid">
        <div class="field">
            <label>Kode Pelanggan</label>
            <input type="text" name="kode_pelanggan" value="{{ old('kode_pelanggan', $kodeSaran) }}" required>
        </div>
        <div class="field">
            <label>Nama Lengkap</label>
            <input type="text" name="nama_lengkap" value="{{ old('nama_lengkap', $pelanggan->nama_lengkap ?? '') }}" required>
        </div>
        <div class="field">
            <label>NIK</label>
            <input type="text" name="nik" value="{{ old('nik', $pelanggan->nik ?? '') }}" maxlength="16" inputmode="numeric" required>
            <small>16 digit angka.</small>
        </div>
        <div class="field">
            <label>Jenis Kelamin</label>
            <select name="jenis_kelamin">
                <option value="">Pilih</option>
                @foreach(['Laki-laki', 'Perempuan'] as $jk)
                    <option value="{{ $jk }}" @selected(old('jenis_kelamin', $pelanggan->jenis_kelamin ?? '') === $jk)>{{ $jk }}</option>
                @endforeach
            </select>
        </div>
        <div class="field">
            <label>Nomor HP</label>
            <input type="text" name="nomor_hp" value="{{ old('nomor_hp', $pelanggan->nomor_hp ?? '') }}" placeholder="08xxxxxxxxxx" required>
        </div>
        <div class="field">
            <label>Email</label>
            <input type="email" name="email" value="{{ old('email', $pelanggan->email ?? '') }}">
        </div>
        <div class="field">
            <label>Nomor SIM</label>
            <input type="text" name="nomor_sim" value="{{ old('nomor_sim', $pelanggan->nomor_sim ?? '') }}">
        </div>
        <div class="field">
            <label>Tanggal Lahir</label>
            <input type="date" name="tanggal_lahir" value="{{ old('tanggal_lahir', isset($pelanggan) ? $pelanggan->tanggal_lahir?->format('Y-m-d') : '') }}">
        </div>
        <div class="field">
            <label>Status</label>
            <select name="status" required>
                @foreach(['aktif', 'nonaktif'] as $status)
                    <option value="{{ $status }}" @selected(old('status', $pelanggan->status ?? 'aktif') === $status)>{{ ucfirst($status) }}</option>
                @endforeach
            </select>
        </div>
        <div class="field full">
            <label>Alamat</label>
            <textarea name="alamat" rows="3" required>{{ old('alamat', $pelanggan->alamat ?? '') }}</textarea>
        </div>
    </div>

    <div class="actions">
        <a href="{{ route('admin.pelanggan.index') }}" class="btn btn-muted">Kembali</a>
        <button type="submit" class="btn">Simpan Pelanggan</button>
    </div>
</form>
