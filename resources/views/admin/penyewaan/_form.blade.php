@if($errors->any())
    <ul class="error-list">
        @foreach($errors->all() as $error)
            <li>{{ $error }}</li>
        @endforeach
    </ul>
@endif

<form id="form-penyewaan" action="{{ $action }}" method="POST">
    @csrf
    @if($method !== 'POST')
        @method($method)
    @endif

    <div class="grid">
        <div class="field">
            <label>Pelanggan</label>
            <select name="pelanggan_id" required>
                <option value="">Pilih pelanggan aktif</option>
                @foreach($pelanggan as $item)
                    <option value="{{ $item->id }}" @selected((string) old('pelanggan_id', $penyewaan->pelanggan_id ?? '') === (string) $item->id)>
                        {{ $item->kode_pelanggan }} — {{ $item->nama_lengkap }}
                    </option>
                @endforeach
            </select>
        </div>
        <div class="field">
            <label>Kendaraan</label>
            <select name="kendaraan_id" id="kendaraan_id" required>
                <option value="">Pilih kendaraan</option>
                @foreach($kendaraan as $item)
                    <option
                        value="{{ $item->id }}"
                        data-harga="{{ $item->harga_sewa_harian }}"
                        @selected((string) old('kendaraan_id', $penyewaan->kendaraan_id ?? '') === (string) $item->id)
                    >
                        {{ $item->kode_kendaraan }} — {{ $item->nama_kendaraan }} ({{ $item->nomor_polisi }})
                    </option>
                @endforeach
            </select>
            <small>Kendaraan perawatan tidak ditampilkan. Periode yang bertabrakan ditolak saat simpan.</small>
        </div>
        <div class="field">
            <label>Tanggal Sewa</label>
            <input type="date" name="tanggal_sewa" id="tanggal_sewa" value="{{ old('tanggal_sewa', isset($penyewaan) ? $penyewaan->tanggal_sewa?->format('Y-m-d') : now()->toDateString()) }}" required>
        </div>
        <div class="field">
            <label>Tanggal Rencana Kembali</label>
            <input type="date" name="tanggal_rencana_kembali" id="tanggal_rencana_kembali" value="{{ old('tanggal_rencana_kembali', isset($penyewaan) ? $penyewaan->tanggal_rencana_kembali?->format('Y-m-d') : now()->addDay()->toDateString()) }}" required>
        </div>
        <div class="field full">
            <label>Catatan</label>
            <textarea name="catatan" rows="3">{{ old('catatan', $penyewaan->catatan ?? '') }}</textarea>
        </div>
    </div>

    <div class="ringkasan" id="ringkasan-biaya">
        <strong>Perkiraan biaya</strong>
        <p id="teks-biaya">Pilih kendaraan dan tanggal, lalu tunggu perhitungan dari server.</p>
    </div>

    <div class="actions">
        <a href="{{ route('admin.penyewaan.index') }}" class="btn btn-muted">Kembali</a>
        <button type="submit" class="btn">Simpan Penyewaan</button>
    </div>
</form>

@push('scripts')
<script>
    const formBiaya = document.getElementById('form-penyewaan');
    const teksBiaya = document.getElementById('teks-biaya');
    const rupiah = new Intl.NumberFormat('id-ID');

    async function hitungBiaya() {
        const params = new URLSearchParams({
            kendaraan_id: formBiaya.kendaraan_id.value,
            tanggal_sewa: formBiaya.tanggal_sewa.value,
            tanggal_rencana_kembali: formBiaya.tanggal_rencana_kembali.value,
        });

        if (!params.get('kendaraan_id') || !params.get('tanggal_sewa') || !params.get('tanggal_rencana_kembali')) {
            teksBiaya.textContent = 'Lengkapi kendaraan dan kedua tanggal untuk menghitung biaya.';
            return;
        }

        const response = await fetch(`{{ route('admin.penyewaan.hitung') }}?${params.toString()}`, {
            headers: { 'Accept': 'application/json' },
        });
        const data = await response.json();

        if (!response.ok) {
            const pesan = data.errors
                ? Object.values(data.errors).flat().join(' ')
                : 'Perhitungan belum dapat dilakukan.';
            teksBiaya.textContent = pesan;
            return;
        }

        teksBiaya.textContent = `${data.durasi_sewa} hari × Rp ${rupiah.format(data.harga_sewa_harian)} = Rp ${rupiah.format(data.total_biaya)}. Angka final tetap dihitung ulang saat simpan.`;
    }

    ['change', 'input'].forEach((eventName) => {
        formBiaya.addEventListener(eventName, (event) => {
            if (['kendaraan_id', 'tanggal_sewa', 'tanggal_rencana_kembali'].includes(event.target.name)) {
                hitungBiaya();
            }
        });
    });

    hitungBiaya();
</script>
@endpush
