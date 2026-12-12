@extends('layouts.admin')

@section('title', 'Tambah Kendaraan | RENTALKU')
@section('heading', 'Tambah Kendaraan')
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

        <form action="{{ route('admin.kendaraan.store') }}" method="POST" enctype="multipart/form-data">
            @csrf
            <div class="grid">
                <div class="field">
                    <label>Kode Kendaraan</label>
                    <input type="text" name="kode_kendaraan" value="{{ old('kode_kendaraan') }}" required>
                </div>
                <div class="field">
                    <label>Nama Kendaraan</label>
                    <input type="text" name="nama_kendaraan" value="{{ old('nama_kendaraan') }}" required>
                </div>
                <div class="field">
                    <label>Jenis Kendaraan</label>
                    <select name="jenis_kendaraan" required>
                        <option value="">Pilih Jenis</option>
                        <option value="Mobil" @selected(old('jenis_kendaraan') === 'Mobil')>Mobil</option>
                        <option value="Motor" @selected(old('jenis_kendaraan') === 'Motor')>Motor</option>
                    </select>
                </div>
                <div class="field">
                    <label>Merek</label>
                    <input type="text" name="merek" value="{{ old('merek') }}" required>
                </div>
                <div class="field">
                    <label>Nomor Polisi</label>
                    <input type="text" name="nomor_polisi" value="{{ old('nomor_polisi') }}" required>
                </div>
                <div class="field">
                    <label>Tahun</label>
                    <input type="number" name="tahun" min="1900" max="{{ date('Y') }}" value="{{ old('tahun') }}" required>
                </div>
                <div class="field">
                    <label>Transmisi</label>
                    <select name="transmisi">
                        <option value="">Pilih Transmisi</option>
                        <option value="Manual" @selected(old('transmisi') === 'Manual')>Manual</option>
                        <option value="Automatic" @selected(old('transmisi') === 'Automatic')>Automatic</option>
                    </select>
                </div>
                <div class="field">
                    <label>Kapasitas Penumpang</label>
                    <input type="number" name="kapasitas_penumpang" min="1" value="{{ old('kapasitas_penumpang') }}">
                </div>
                <div class="field">
                    <label>Harga Sewa per Hari (Rp)</label>
                    <input type="number" name="harga_sewa_harian" min="0" step="1000" value="{{ old('harga_sewa_harian') }}" required>
                </div>
                <div class="field">
                    <label>Status Kendaraan</label>
                    <select name="status" required>
                        @foreach(['tersedia', 'disewa', 'perawatan'] as $status)
                            <option value="{{ $status }}" @selected(old('status', 'tersedia') === $status)>{{ ucfirst($status) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field full">
                    <label>Foto Kendaraan</label>
                    <input type="file" name="foto" accept="image/jpeg,image/png,image/webp" id="foto">
                    <img id="preview-foto" class="preview" alt="Pratinjau foto" hidden>
                    <small>JPG, PNG, atau WEBP. Maksimal 2 MB.</small>
                </div>
                <div class="field full">
                    <label>Deskripsi</label>
                    <textarea name="deskripsi" rows="4">{{ old('deskripsi') }}</textarea>
                </div>
            </div>
            <div class="actions">
                <a href="{{ route('admin.kendaraan.index') }}" class="btn btn-muted">Kembali</a>
                <button type="submit" class="btn">Simpan Kendaraan</button>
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
