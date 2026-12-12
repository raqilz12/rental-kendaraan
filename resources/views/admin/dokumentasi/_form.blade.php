{{-- Form bersama buat/ubah dokumentasi.
     Variabel: $penyewaan, $jenis, $dokumentasi (null saat buat),
     $action, $method ('POST' atau 'PUT'). --}}
<form method="POST" action="{{ $action }}" enctype="multipart/form-data">
    @csrf
    @if($method === 'PUT')
        @method('PUT')
    @endif

    <input type="hidden" name="jenis" value="{{ $jenis }}">

    <div class="grid">
        @foreach([
            'foto_depan' => 'Foto Depan',
            'foto_belakang' => 'Foto Belakang',
            'foto_samping_kanan' => 'Foto Samping Kanan',
            'foto_samping_kiri' => 'Foto Samping Kiri',
            'foto_interior' => 'Foto Interior',
            'foto_tambahan' => 'Foto Tambahan / Kerusakan (opsional)',
        ] as $field => $label)
            <div class="field">
                <label for="{{ $field }}">
                    {{ $label }}
                    @if($field !== 'foto_tambahan' && empty($dokumentasi))
                        *
                    @endif
                </label>
                <input id="{{ $field }}" type="file" name="{{ $field }}"
                       accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                       @required($field !== 'foto_tambahan' && empty($dokumentasi))>
                <small>JPG, JPEG, PNG, atau WebP, maksimal 2 MB.</small>
                @if(!empty($dokumentasi) && $dokumentasi->{$field})
                    <a href="{{ route('admin.dokumentasi-kendaraan.foto', [$dokumentasi, $field]) }}" target="_blank" rel="noopener">
                        <img class="preview" src="{{ route('admin.dokumentasi-kendaraan.foto', [$dokumentasi, $field]) }}" alt="{{ $label }} saat ini">
                    </a>
                    <small>Foto saat ini. Kosongkan bila tidak diganti.</small>
                @endif
                @error($field)
                    <small style="color:#dc2626;">{{ $message }}</small>
                @enderror
            </div>
        @endforeach

        <div class="field full">
            <label for="catatan">Catatan Kondisi</label>
            <textarea id="catatan" name="catatan" rows="4"
                      placeholder="Contoh: baret halus di bumper belakang, BBM 3/4, odometer 45.120 km">{{ old('catatan', $dokumentasi->catatan ?? '') }}</textarea>
        </div>
    </div>

    <div class="actions">
        <button type="submit" class="btn">
            {{ empty($dokumentasi) ? 'Simpan Dokumentasi' : 'Simpan Perubahan' }}
        </button>
        <a href="{{ route('admin.penyewaan.dokumentasi.index', $penyewaan) }}" class="btn btn-muted">Batal</a>
    </div>
</form>
