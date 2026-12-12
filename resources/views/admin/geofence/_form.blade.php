{{-- Form bersama tambah/edit zona geofence.
     Variabel: $geofence (null saat tambah), $lokasiTerakhir (opsional, saat tambah). --}}
@php
    $geofence = $geofence ?? null;
    $lokasiTerakhir = $lokasiTerakhir ?? null;
    $latAwal = old('latitude', $geofence?->latitude ?? $lokasiTerakhir?->latitude);
    $lngAwal = old('longitude', $geofence?->longitude ?? $lokasiTerakhir?->longitude);
    $radiusAwal = old('radius_meter', $geofence?->radius_meter ?? 5000);
@endphp

@push('styles')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
<style>
    #peta-geofence { height: 420px; border-radius: 12px; border: 1px solid #e2e8f0; z-index: 1; margin-bottom: 8px; }
    @media (max-width: 768px) { #peta-geofence { height: 340px; } }
</style>
@endpush

<div class="grid">
    <div class="field">
        <label for="nama">Nama Zona</label>
        <input type="text" id="nama" name="nama" value="{{ old('nama', $geofence?->nama) }}"
               placeholder="Mis. Area Pool Jakarta" required>
    </div>
    <div class="field">
        <label for="radius_meter">Radius (meter)</label>
        <input type="number" id="radius_meter" name="radius_meter" min="100" max="100000" step="50"
               value="{{ $radiusAwal }}" required>
        <small>Antara 100 dan 100.000 meter. Radius terlalu kecil mudah berfluktuasi karena akurasi GPS.</small>
    </div>
    <div class="field">
        <label for="latitude">Latitude Pusat</label>
        <input type="number" id="latitude" name="latitude" step="any" min="-90" max="90"
               value="{{ $latAwal }}" required>
    </div>
    <div class="field">
        <label for="longitude">Longitude Pusat</label>
        <input type="number" id="longitude" name="longitude" step="any" min="-180" max="180"
               value="{{ $lngAwal }}" required>
    </div>
    <div class="field full">
        <label>Pilih Titik Pusat di Peta</label>
        <div id="peta-geofence" role="img" aria-label="Peta pemilih titik pusat geofence"></div>
        <small>
            Klik peta atau geser penanda untuk mengisi latitude/longitude.
            Lingkaran mengikuti radius yang diisi. Input manual di atas tetap bisa dipakai.
            @if(! $geofence && ! $lokasiTerakhir)
                Peta awal menampilkan Indonesia tengah hanya sebagai posisi kamera,
                bukan titik yang tersimpan.
            @endif
        </small>
    </div>
    <div class="field full">
        <label for="keterangan">Keterangan</label>
        <textarea id="keterangan" name="keterangan" rows="3">{{ old('keterangan', $geofence?->keterangan) }}</textarea>
    </div>
    <div class="field full">
        <label>
            <input type="hidden" name="aktif" value="0">
            <input type="checkbox" name="aktif" value="1"
                   @checked(old('aktif', $geofence?->aktif ?? true))>
            Zona aktif (dipakai mengevaluasi titik GPS baru)
        </label>
    </div>
</div>

@push('scripts')
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
    (function () {
        const inputLat = document.getElementById('latitude');
        const inputLng = document.getElementById('longitude');
        const inputRadius = document.getElementById('radius_meter');

        const latAwal = parseFloat(inputLat.value);
        const lngAwal = parseFloat(inputLng.value);
        const punyaTitik = Number.isFinite(latAwal) && Number.isFinite(lngAwal);

        // Tanpa titik awal, kamera peta mulai di Indonesia tengah.
        // Ini hanya tampilan awal, tidak tersimpan sebagai data.
        const pusatAwal = punyaTitik ? [latAwal, lngAwal] : [-2.5, 118.0];

        const peta = L.map('peta-geofence').setView(pusatAwal, punyaTitik ? 13 : 5);

        L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
        }).addTo(peta);

        let penanda = null;
        let lingkaran = null;

        function radiusValid() {
            const radius = parseFloat(inputRadius.value);
            return Number.isFinite(radius) && radius > 0 ? radius : 5000;
        }

        function gambar(lat, lng) {
            if (!penanda) {
                penanda = L.marker([lat, lng], { draggable: true }).addTo(peta);
                penanda.on('dragend', function () {
                    const posisi = penanda.getLatLng();
                    isiInput(posisi.lat, posisi.lng);
                    gambar(posisi.lat, posisi.lng);
                });
            } else {
                penanda.setLatLng([lat, lng]);
            }

            if (!lingkaran) {
                lingkaran = L.circle([lat, lng], {
                    radius: radiusValid(),
                    color: '#2563eb',
                    fillColor: '#3b82f6',
                    fillOpacity: 0.15
                }).addTo(peta);
            } else {
                lingkaran.setLatLng([lat, lng]);
                lingkaran.setRadius(radiusValid());
            }
        }

        function isiInput(lat, lng) {
            inputLat.value = lat.toFixed(7);
            inputLng.value = lng.toFixed(7);
        }

        if (punyaTitik) {
            gambar(latAwal, lngAwal);
        }

        peta.on('click', function (event) {
            isiInput(event.latlng.lat, event.latlng.lng);
            gambar(event.latlng.lat, event.latlng.lng);
        });

        [inputLat, inputLng].forEach(function (input) {
            input.addEventListener('change', function () {
                const lat = parseFloat(inputLat.value);
                const lng = parseFloat(inputLng.value);
                if (Number.isFinite(lat) && Number.isFinite(lng)) {
                    gambar(lat, lng);
                    peta.setView([lat, lng], Math.max(peta.getZoom(), 13));
                }
            });
        });

        inputRadius.addEventListener('input', function () {
            if (lingkaran) {
                lingkaran.setRadius(radiusValid());
            }
        });
    })();
</script>
@endpush
