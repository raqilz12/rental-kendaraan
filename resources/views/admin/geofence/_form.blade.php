{{-- Form bersama tambah/edit zona geofence (lingkaran / poligon).
     Variabel: $geofence (null saat tambah), $lokasiTerakhir (opsional, saat tambah). --}}
@php
    $geofence = $geofence ?? null;
    $lokasiTerakhir = $lokasiTerakhir ?? null;
    $tipeAwal = old('tipe', $geofence?->tipe ?? 'lingkaran');
    $latAwal = old('latitude', $geofence?->latitude ?? $lokasiTerakhir?->latitude);
    $lngAwal = old('longitude', $geofence?->longitude ?? $lokasiTerakhir?->longitude);
    $radiusAwal = old('radius_meter', $geofence?->radius_meter ?? 5000);
    $poligonAwal = old('poligon');
    if (is_string($poligonAwal)) {
        $poligonAwal = json_decode($poligonAwal, true);
    }
    $poligonAwal = is_array($poligonAwal) ? $poligonAwal : ($geofence?->poligon ?? []);
@endphp

@push('styles')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
<style>
    #peta-geofence { height: 420px; border-radius: 12px; border: 1px solid #e2e8f0; z-index: 1; margin-bottom: 8px; }
    .geofence-aksi-poligon { display: flex; flex-wrap: wrap; gap: 10px; align-items: center; margin: 10px 0; }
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
        <label for="tipe">Bentuk Zona</label>
        <select id="tipe" name="tipe">
            <option value="lingkaran" @selected($tipeAwal === 'lingkaran')>Lingkaran (titik pusat + radius)</option>
            <option value="poligon" @selected($tipeAwal === 'poligon')>Poligon (gambar batas area di peta)</option>
        </select>
        <small>Poligon cocok mengikuti batas kota/kecamatan yang tidak berbentuk lingkaran.</small>
    </div>
    <div class="field field-lingkaran">
        <label for="radius_meter">Radius (meter)</label>
        <input type="number" id="radius_meter" name="radius_meter" min="100" max="100000" step="50"
               value="{{ $radiusAwal }}" @required($tipeAwal === 'lingkaran')>
        <small>Antara 100 dan 100.000 meter. Radius terlalu kecil mudah berfluktuasi karena akurasi GPS.</small>
    </div>
    <div class="field field-lingkaran">
        <label for="latitude">Latitude Pusat</label>
        <input type="number" id="latitude" name="latitude" step="any" min="-90" max="90"
               value="{{ $latAwal }}" @required($tipeAwal === 'lingkaran')>
    </div>
    <div class="field field-lingkaran">
        <label for="longitude">Longitude Pusat</label>
        <input type="number" id="longitude" name="longitude" step="any" min="-180" max="180"
               value="{{ $lngAwal }}" @required($tipeAwal === 'lingkaran')>
    </div>
    <div class="field full">
        <label id="label-peta-geofence">
            {{ $tipeAwal === 'poligon' ? 'Gambar Poligon di Peta' : 'Pilih Titik Pusat di Peta' }}
        </label>
        <div id="peta-geofence" role="img" aria-label="Peta pemilih zona geofence"></div>
        <div class="geofence-aksi-poligon" id="aksi-poligon" @if($tipeAwal !== 'poligon') style="display:none;" @endif>
            <button type="button" class="btn btn-muted" id="urungkan-titik">Urungkan Titik</button>
            <button type="button" class="btn btn-muted" id="hapus-semua-titik">Hapus Semua Titik</button>
            <span id="jumlah-titik-poligon">{{ count($poligonAwal) }} titik sudut</span>
        </div>
        <small id="petunjuk-peta-geofence">
            @if($tipeAwal === 'poligon')
                Klik peta untuk menambah titik sudut poligon (minimal 3 titik).
                Titik pusat zona dihitung otomatis dari titik-titik sudut.
            @else
                Klik peta atau geser penanda untuk mengisi latitude/longitude.
                Lingkaran mengikuti radius yang diisi. Input manual di atas tetap bisa dipakai.
            @endif
            @if(! $geofence && ! $lokasiTerakhir)
                Peta awal menampilkan Indonesia tengah hanya sebagai posisi kamera,
                bukan titik yang tersimpan.
            @endif
        </small>
        <input type="hidden" id="poligon" name="poligon" value="{{ json_encode($poligonAwal) }}">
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
        const selectTipe = document.getElementById('tipe');
        const inputLat = document.getElementById('latitude');
        const inputLng = document.getElementById('longitude');
        const inputRadius = document.getElementById('radius_meter');
        const inputPoligon = document.getElementById('poligon');
        const aksiPoligon = document.getElementById('aksi-poligon');
        const labelJumlahTitik = document.getElementById('jumlah-titik-poligon');
        const labelPeta = document.getElementById('label-peta-geofence');
        const petunjukPeta = document.getElementById('petunjuk-peta-geofence');
        const fieldLingkaran = document.querySelectorAll('.field-lingkaran');

        const poligonAwal = {{ Illuminate\Support\Js::from($poligonAwal) }};
        let titikPoligon = Array.isArray(poligonAwal)
            ? poligonAwal
                .filter(function (t) { return t && isFinite(t.latitude) && isFinite(t.longitude); })
                .map(function (t) { return [Number(t.latitude), Number(t.longitude)]; })
            : [];

        const latAwal = parseFloat(inputLat.value);
        const lngAwal = parseFloat(inputLng.value);
        const punyaTitik = Number.isFinite(latAwal) && Number.isFinite(lngAwal);
        const pusatAwal = titikPoligon.length > 0
            ? titikPoligon[0]
            : (punyaTitik ? [latAwal, lngAwal] : [-2.5, 118.0]);

        const peta = L.map('peta-geofence').setView(
            pusatAwal,
            (punyaTitik || titikPoligon.length > 0) ? 13 : 5
        );

        L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
        }).addTo(peta);

        // --- Lapisan lingkaran ---
        let penanda = null;
        let lingkaran = null;

        function radiusValid() {
            const radius = parseFloat(inputRadius.value);
            return Number.isFinite(radius) && radius > 0 ? radius : 5000;
        }

        function gambarLingkaran(lat, lng) {
            if (!penanda) {
                penanda = L.marker([lat, lng], { draggable: true });
                penanda.on('dragend', function () {
                    const posisi = penanda.getLatLng();
                    isiInput(posisi.lat, posisi.lng);
                    gambarLingkaran(posisi.lat, posisi.lng);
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
                });
            } else {
                lingkaran.setLatLng([lat, lng]);
                lingkaran.setRadius(radiusValid());
            }

            if (selectTipe.value === 'lingkaran') {
                penanda.addTo(peta);
                lingkaran.addTo(peta);
            }
        }

        function isiInput(lat, lng) {
            inputLat.value = lat.toFixed(7);
            inputLng.value = lng.toFixed(7);
        }

        // --- Lapisan poligon ---
        let lapisanPoligon = null;
        let penandaSudut = [];

        function gambarPoligon() {
            penandaSudut.forEach(function (m) { peta.removeLayer(m); });
            penandaSudut = titikPoligon.map(function (t) {
                return L.circleMarker(t, {
                    radius: 6, color: '#1d4ed8', fillColor: '#60a5fa', fillOpacity: 1
                });
            });

            if (lapisanPoligon) {
                peta.removeLayer(lapisanPoligon);
                lapisanPoligon = null;
            }
            if (titikPoligon.length >= 2) {
                lapisanPoligon = (titikPoligon.length >= 3
                    ? L.polygon(titikPoligon, {
                        color: '#2563eb', fillColor: '#3b82f6', fillOpacity: 0.15
                    })
                    : L.polyline(titikPoligon, { color: '#2563eb' }));
            }

            if (selectTipe.value === 'poligon') {
                if (lapisanPoligon) lapisanPoligon.addTo(peta);
                penandaSudut.forEach(function (m) { m.addTo(peta); });
            }

            inputPoligon.value = JSON.stringify(titikPoligon.map(function (t) {
                return {
                    latitude: Number(t[0].toFixed(7)),
                    longitude: Number(t[1].toFixed(7))
                };
            }));
            labelJumlahTitik.textContent = titikPoligon.length + ' titik sudut'
                + (titikPoligon.length < 3 ? ' (minimal 3)' : '');
        }

        function terapkanMode() {
            const modePoligon = selectTipe.value === 'poligon';

            fieldLingkaran.forEach(function (field) {
                field.style.display = modePoligon ? 'none' : '';
            });
            [inputLat, inputLng, inputRadius].forEach(function (input) {
                input.required = !modePoligon;
            });
            aksiPoligon.style.display = modePoligon ? '' : 'none';
            labelPeta.textContent = modePoligon
                ? 'Gambar Poligon di Peta'
                : 'Pilih Titik Pusat di Peta';
            petunjukPeta.textContent = modePoligon
                ? 'Klik peta untuk menambah titik sudut poligon (minimal 3 titik). '
                    + 'Titik pusat zona dihitung otomatis dari titik-titik sudut.'
                : 'Klik peta atau geser penanda untuk mengisi latitude/longitude. '
                    + 'Lingkaran mengikuti radius yang diisi. Input manual di atas tetap bisa dipakai.';

            if (modePoligon) {
                if (penanda) peta.removeLayer(penanda);
                if (lingkaran) peta.removeLayer(lingkaran);
                gambarPoligon();
                if (titikPoligon.length >= 2) {
                    peta.fitBounds(L.latLngBounds(titikPoligon), { padding: [30, 30] });
                }
            } else {
                if (lapisanPoligon) peta.removeLayer(lapisanPoligon);
                penandaSudut.forEach(function (m) { peta.removeLayer(m); });
                const lat = parseFloat(inputLat.value);
                const lng = parseFloat(inputLng.value);
                if (Number.isFinite(lat) && Number.isFinite(lng)) {
                    gambarLingkaran(lat, lng);
                }
            }
        }

        if (punyaTitik) {
            gambarLingkaran(latAwal, lngAwal);
        }
        gambarPoligon();
        terapkanMode();

        selectTipe.addEventListener('change', terapkanMode);

        peta.on('click', function (event) {
            if (selectTipe.value === 'poligon') {
                titikPoligon.push([event.latlng.lat, event.latlng.lng]);
                gambarPoligon();
            } else {
                isiInput(event.latlng.lat, event.latlng.lng);
                gambarLingkaran(event.latlng.lat, event.latlng.lng);
            }
        });

        document.getElementById('urungkan-titik').addEventListener('click', function () {
            titikPoligon.pop();
            gambarPoligon();
        });
        document.getElementById('hapus-semua-titik').addEventListener('click', function () {
            titikPoligon = [];
            gambarPoligon();
        });

        [inputLat, inputLng].forEach(function (input) {
            input.addEventListener('change', function () {
                const lat = parseFloat(inputLat.value);
                const lng = parseFloat(inputLng.value);
                if (Number.isFinite(lat) && Number.isFinite(lng)) {
                    gambarLingkaran(lat, lng);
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
