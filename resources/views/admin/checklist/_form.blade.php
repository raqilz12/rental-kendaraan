{{-- Form bersama buat/ubah checklist serah terima.
     Variabel: $penyewaan, $jenis, $checklist (null saat buat),
     $action, $method ('POST' atau 'PUT'). --}}
<form method="POST" action="{{ $action }}" enctype="multipart/form-data">
    @csrf
    @if($method === 'PUT')
        @method('PUT')
    @endif

    <input type="hidden" name="jenis" value="{{ $jenis }}">

    <div class="grid">
        <div class="field">
            <label for="odometer_km">Odometer (km)</label>
            <input id="odometer_km" type="number" name="odometer_km" min="0" step="1"
                   value="{{ old('odometer_km', $checklist->odometer_km ?? '') }}"
                   placeholder="Contoh: 45120">
            @error('odometer_km')
                <small style="color:#dc2626;">{{ $message }}</small>
            @enderror
        </div>

        <div class="field">
            <label for="bahan_bakar">Bahan Bakar</label>
            <select id="bahan_bakar" name="bahan_bakar">
                <option value="">— Belum dicatat —</option>
                @foreach(\App\Models\ChecklistSerahTerima::BAHAN_BAKAR as $nilai => $label)
                    <option value="{{ $nilai }}"
                        @selected(old('bahan_bakar', $checklist->bahan_bakar ?? '') === $nilai)>
                        {{ $label }}
                    </option>
                @endforeach
            </select>
            @error('bahan_bakar')
                <small style="color:#dc2626;">{{ $message }}</small>
            @enderror
        </div>

        @foreach(\App\Models\ChecklistSerahTerima::FIELD_KONDISI as $field => $label)
            <div class="field">
                <label>{{ $label }}</label>
                <div style="display:flex;gap:14px;flex-wrap:wrap;padding-top:6px;">
                    @foreach(\App\Models\ChecklistSerahTerima::KONDISI as $nilai => $labelKondisi)
                        <label style="font-weight:normal;display:flex;gap:5px;align-items:center;">
                            <input type="radio" name="{{ $field }}" value="{{ $nilai }}"
                                @checked(old($field, $checklist->{$field} ?? '') === $nilai)>
                            {{ $labelKondisi }}
                        </label>
                    @endforeach
                </div>
                @error($field)
                    <small style="color:#dc2626;">{{ $message }}</small>
                @enderror
            </div>
        @endforeach

        <div class="field full">
            <label>Kelengkapan Kendaraan</label>
            <div style="display:flex;gap:16px;flex-wrap:wrap;padding-top:6px;">
                @foreach(\App\Models\ChecklistSerahTerima::KELENGKAPAN as $item => $label)
                    <label style="font-weight:normal;display:flex;gap:5px;align-items:center;">
                        <input type="checkbox" name="kelengkapan[{{ $item }}]" value="1"
                            @checked(old('kelengkapan.'.$item, $checklist->kelengkapan[$item] ?? false))>
                        {{ $label }}
                    </label>
                @endforeach
            </div>
            <small>Centang item yang ada/terbawa saat serah terima.</small>
        </div>

        <div class="field">
            <label for="nama_penerima">Nama Penerima / Penyerah</label>
            <input id="nama_penerima" type="text" name="nama_penerima" maxlength="100"
                   value="{{ old('nama_penerima', $checklist->nama_penerima ?? '') }}"
                   placeholder="Nama yang menerima/menyerahkan kendaraan">
            @error('nama_penerima')
                <small style="color:#dc2626;">{{ $message }}</small>
            @enderror
        </div>

        <div class="field">
            <label for="tanda_tangan">Tanda Tangan (gambar, opsional)</label>
            <input id="tanda_tangan" type="file" name="tanda_tangan"
                   accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
            <small>JPG, JPEG, PNG, atau WebP, maksimal 2 MB. Tersimpan privat.</small>
            @if(!empty($checklist) && $checklist->tanda_tangan)
                <a href="{{ route('admin.checklist.tanda-tangan', $checklist) }}" target="_blank" rel="noopener">
                    <img class="preview" src="{{ route('admin.checklist.tanda-tangan', $checklist) }}" alt="Tanda tangan saat ini">
                </a>
                <small>Tanda tangan saat ini. Kosongkan bila tidak diganti.</small>
            @endif
            @error('tanda_tangan')
                <small style="color:#dc2626;">{{ $message }}</small>
            @enderror
        </div>

        <div class="field full">
            <label for="catatan">Catatan</label>
            <textarea id="catatan" name="catatan" rows="4"
                      placeholder="Contoh: baret halus di bumper belakang, ban serep belum pernah dipakai">{{ old('catatan', $checklist->catatan ?? '') }}</textarea>
            @error('catatan')
                <small style="color:#dc2626;">{{ $message }}</small>
            @enderror
        </div>
    </div>

    <div class="actions">
        <button type="submit" class="btn">
            {{ empty($checklist) ? 'Simpan Checklist' : 'Simpan Perubahan' }}
        </button>
        <a href="{{ route('admin.penyewaan.checklist.index', $penyewaan) }}" class="btn btn-muted">Batal</a>
    </div>
</form>
