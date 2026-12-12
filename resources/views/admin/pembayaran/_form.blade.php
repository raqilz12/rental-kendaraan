
@if($errors->any())
    <ul class="error-list">
        @foreach($errors->all() as $error)
            <li>{{ $error }}</li>
        @endforeach
    </ul>
@endif

<form action="{{ $action }}" method="POST" enctype="multipart/form-data">
    @csrf

    @if($method !== 'POST')
        @method($method)
    @endif

    <div class="grid">
        @if($pembayaran)
            <div class="field full">
                <label>Penyewaan</label>
                <input type="text"
                    value="{{ $pembayaran->penyewaan->kode_penyewaan }} - {{ $pembayaran->penyewaan->pelanggan->nama_lengkap ?? '-' }}"
                    disabled>
                <small>Sisa tagihan: Rp {{ number_format($sisa, 0, ',', '.') }}</small>
            </div>
        @else
            <div class="field full">
                <label>Penyewaan</label>
                <select name="penyewaan_id" required>
                    <option value="">Pilih penyewaan</option>
                    @foreach($daftarPenyewaan as $item)
                        <option value="{{ $item->id }}"
                            @selected((string) old('penyewaan_id', $terpilih) === (string) $item->id)>
                            {{ $item->kode_penyewaan }} -
                            {{ $item->pelanggan->nama_lengkap ?? '-' }} -
                            Sisa Rp {{ number_format($item->sisa_dicatat, 0, ',', '.') }}
                        </option>
                    @endforeach
                </select>
            </div>
        @endif

        <div class="field">
            <label>Tanggal Pembayaran</label>
            <input type="datetime-local"
                name="tanggal_pembayaran"
                value="{{ old('tanggal_pembayaran', isset($pembayaran) ? $pembayaran->tanggal_pembayaran?->format('Y-m-d\TH:i') : now()->format('Y-m-d\TH:i')) }}"
                required>
        </div>

        <div class="field">
            <label>Jumlah Bayar</label>
            <input type="number"
                name="jumlah_bayar"
                min="1"
                step="1"
                value="{{ old('jumlah_bayar', isset($pembayaran) ? (int) $pembayaran->jumlah_bayar : '') }}"
                required>
        </div>

        <div class="field full">
            <label>Metode Pembayaran</label>
            <select name="metode_pembayaran" id="metode_pembayaran" required>
                @foreach([
                    'tunai' => 'Tunai',
                    'transfer' => 'Transfer',
                    'e_wallet' => 'E-Wallet',
                    'qris' => 'QRIS GoPay'
                ] as $nilai => $label)
                    <option value="{{ $nilai }}"
                        @selected(old('metode_pembayaran', $pembayaran->metode_pembayaran ?? '') === $nilai)>
                        {{ $label }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="field full" id="field-qris">
            <label>Gambar QRIS GoPay</label>

            @if($pembayaran?->qris_image)
                <p>QRIS saat ini:</p>
                <img src="{{ asset('storage/'.$pembayaran->qris_image) }}"
                    alt="QRIS GoPay"
                    style="max-width:220px; display:block; margin:10px 0;">
            @endif

            <input type="file"
                name="qris_image"
                accept=".jpg,.jpeg,.png,.webp">

            <small>Unggah QRIS dinamis dari GoPay Merchant. Format JPG, PNG, WEBP, maksimal 2 MB.</small>
        </div>

        <div class="field full" id="field-expired">
            <label>Waktu Kedaluwarsa QRIS</label>
            <input type="datetime-local"
                name="qris_expired_at"
                value="{{ old('qris_expired_at', isset($pembayaran) ? $pembayaran->qris_expired_at?->format('Y-m-d\TH:i') : '') }}">

            <small>Isi sesuai batas waktu yang tertera pada QRIS GoPay Merchant.</small>
        </div>

        <div class="field full" id="field-bukti">
            <label>Bukti Pembayaran</label>
            <input type="file"
                name="bukti_pembayaran"
                accept=".jpg,.jpeg,.png,.webp,.pdf">

            <small>Untuk transfer dan e-wallet. Bukti QRIS akan diunggah pelanggan setelah membayar.</small>
        </div>

        <div class="field full">
            <label>Catatan</label>
            <textarea name="catatan" rows="3">{{ old('catatan', $pembayaran->catatan ?? '') }}</textarea>
        </div>
    </div>

    <div class="actions">
        <a href="{{ route('admin.pembayaran.index') }}" class="btn btn-muted">
            Kembali
        </a>
        <button type="submit" class="btn">Simpan Pembayaran</button>
    </div>
</form>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const metode = document.getElementById('metode_pembayaran');
    const fieldQris = document.getElementById('field-qris');
    const fieldExpired = document.getElementById('field-expired');
    const fieldBukti = document.getElementById('field-bukti');

    function aturForm() {
        const qris = metode.value === 'qris';
        const tunai = metode.value === 'tunai';

        fieldQris.style.display = qris ? 'block' : 'none';
        fieldExpired.style.display = qris ? 'block' : 'none';
        fieldBukti.style.display = (!qris && !tunai) ? 'block' : 'none';
    }

    metode.addEventListener('change', aturForm);
    aturForm();
});
</script>
