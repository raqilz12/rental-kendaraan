@extends('layouts.admin')

@section('title', 'Edit Kendaraan | RENTALKU')
@section('heading', 'Edit Kendaraan')
@section('menu', 'kendaraan')

@section('content')
    <section class="content">
        @if($errors->any())
            <ul class="error-list">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        @endif

        <form action="{{ route('admin.kendaraan.update', $kendaraan) }}" method="POST" enctype="multipart/form-data">
            @csrf
            @method('PUT')
            <div class="grid">
                <div class="field">
                    <label>Kode Kendaraan</label>
                    <input type="text" name="kode_kendaraan" value="{{ old('kode_kendaraan', $kendaraan->kode_kendaraan) }}" required>
                </div>
                <div class="field">
                    <label>Nama Kendaraan</label>
                    <input type="text" name="nama_kendaraan" value="{{ old('nama_kendaraan', $kendaraan->nama_kendaraan) }}" required>
                </div>
                <div class="field">
                    <label>Jenis Kendaraan</label>
                    <select name="jenis_kendaraan" required>
                        <option value="Mobil" @selected(old('jenis_kendaraan', $kendaraan->jenis_kendaraan) === 'Mobil')>Mobil</option>
                        <option value="Motor" @selected(old('jenis_kendaraan', $kendaraan->jenis_kendaraan) === 'Motor')>Motor</option>
                    </select>
                </div>
                <div class="field">
                    <label>Merek</label>
                    <input type="text" name="merek" value="{{ old('merek', $kendaraan->merek) }}" required>
                </div>
                <div class="field">
                    <label>Nomor Polisi</label>
                    <input type="text" name="nomor_polisi" value="{{ old('nomor_polisi', $kendaraan->nomor_polisi) }}" required>
                </div>
                <div class="field">
                    <label>Tahun</label>
                    <input type="number" name="tahun" value="{{ old('tahun', $kendaraan->tahun) }}" min="1900" max="{{ date('Y') }}" required>
                </div>
                <div class="field">
                    <label>Transmisi</label>
                    <select name="transmisi">
                        <option value="">Pilih Transmisi</option>
                        <option value="Manual" @selected(old('transmisi', $kendaraan->transmisi) === 'Manual')>Manual</option>
                        <option value="Automatic" @selected(old('transmisi', $kendaraan->transmisi) === 'Automatic')>Automatic</option>
                    </select>
                </div>
                <div class="field">
                    <label>Kapasitas Penumpang</label>
                    <input type="number" name="kapasitas_penumpang" value="{{ old('kapasitas_penumpang', $kendaraan->kapasitas_penumpang) }}" min="1">
                </div>
                <div class="field">
                    <label>Harga Sewa per Hari (Rp)</label>
                    <input type="number" name="harga_sewa_harian" value="{{ old('harga_sewa_harian', $kendaraan->harga_sewa_harian) }}" min="0" step="1000" required>
                </div>
                <div class="field">
                    <label>Status Kendaraan</label>
                    <select name="status" required>
                        @foreach(['tersedia', 'disewa', 'perawatan'] as $status)
                            <option value="{{ $status }}" @selected(old('status', $kendaraan->status) === $status)>{{ ucfirst($status) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field full">
                    <label>Foto Kendaraan</label>
                    <input type="file" name="foto" accept="image/jpeg,image/png,image/webp" id="foto">
                    @if($kendaraan->foto && \Illuminate\Support\Facades\Storage::disk('public')->exists($kendaraan->foto))
                        <img class="preview" src="{{ asset('storage/'.$kendaraan->foto) }}" alt="Foto kendaraan">
                    @endif
                    <img id="preview-foto" class="preview" alt="Pratinjau foto baru" hidden>
                    <small>Kosongkan jika tidak ingin mengganti foto. Maksimal 2 MB.</small>
                </div>
                <div class="field full">
                    <label>Deskripsi</label>
                    <textarea name="deskripsi" rows="4">{{ old('deskripsi', $kendaraan->deskripsi) }}</textarea>
                </div>
            </div>
            <div class="actions">
                <a href="{{ route('admin.kendaraan.index') }}" class="btn btn-muted">Kembali</a>
                <button type="submit" class="btn">Simpan Perubahan</button>
            </div>
        </form>
    </section>
@endsection

@push('scripts')
<script>
    document.getElementById('foto')?.addEventListener('change', function (event) {
        const file = event.target.files[0];
        const preview = document.getElementById('preview-foto');
        if (!file) {
            preview.hidden = true;
            return;
        }
        preview.src = URL.createObjectURL(file);
        preview.hidden = false;
    });
</script>
@endpush
