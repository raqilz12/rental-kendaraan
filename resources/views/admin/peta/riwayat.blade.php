@extends('layouts.admin')

@section('title', 'Riwayat Pelacakan | RENTALKU')
@section('heading', 'Riwayat Pelacakan Kendaraan')
@section('menu', 'peta')

@push('styles')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
<style>
    #peta-riwayat { height: 520px; border-radius: 12px; border: 1px solid #e2e8f0; z-index: 1; margin-bottom: 20px; }
    .peta-catatan {
        background: #eff6ff; color: #1e3a8a; border-radius: 10px;
        padding: 13px 15px; font-size: 13px; line-height: 1.7; margin-bottom: 18px;
    }
    .peta-legenda { display: flex; flex-wrap: wrap; gap: 16px; font-size: 13px; color: #475569; margin-bottom: 16px; }
    @media (max-width: 768px) { #peta-riwayat { height: 400px; } }
</style>
@endpush

@section('content')
    <section class="content">
        <div class="header">
            <h3>
                {{ $kendaraan->nama_kendaraan }} — {{ $kendaraan->merek }}
                ({{ $kendaraan->nomor_polisi }})
            </h3>
            <a href="{{ route('admin.peta.index') }}" class="btn btn-muted">Kembali ke Peta</a>
        </div>

        <p class="hint" style="margin-bottom:14px;">
            Status kendaraan:
            <span class="status {{ $kendaraan->status }}">{{ ucfirst($kendaraan->status) }}</span>
            | Total titik GPS{{ $penyewaanId ? ' pada filter ini' : '' }}: {{ number_format($totalTitik) }}
        </p>

        <div class="peta-catatan">
            Titik perjalanan berasal dari GPS smartphone pelanggan selama penyewaan
            berlangsung, bukan tracker fisik. Garis pada peta menghubungkan titik yang
            tersimpan menurut urutan waktu; jeda pengiriman dapat membuat garis terlihat
            melompat.
        </div>

        <form method="GET" action="{{ route('admin.peta.riwayat', $kendaraan) }}" class="filters">
            <select name="penyewaan_id" aria-label="Filter penyewaan">
                <option value="">Semua penyewaan</option>
                @foreach($daftarPenyewaan as $penyewaan)
                    <option value="{{ $penyewaan->id }}" @selected((int) $penyewaanId === $penyewaan->id)>
                        {{ $penyewaan->kode_penyewaan }} —
                        {{ $penyewaan->pelanggan->nama_lengkap ?? '-' }}
                        ({{ ucfirst($penyewaan->status) }})
                    </option>
                @endforeach
            </select>
            <button type="submit" class="btn">Terapkan Filter</button>
            @if($penyewaanId)
                <a href="{{ route('admin.peta.riwayat', $kendaraan) }}" class="btn btn-muted">Reset</a>
            @endif
        </form>

        @if(!empty($titikPeta))
            <div id="peta-riwayat" role="img" aria-label="Peta riwayat perjalanan kendaraan"></div>
            <div class="peta-legenda">
                <span><strong>A</strong> = titik awal pada rentang yang ditampilkan</span>
                <span><strong>B</strong> = titik terakhir</span>
                <span>Peta menampilkan maksimal 200 titik terakhir.</span>
                <span>Titik merah = di luar area geofence.</span>
                <span>Titik oranye = anomali GPS mencurigakan.</span>
            </div>
        @else
            <div class="empty" style="margin-bottom:20px;">
                <h3 style="margin-bottom:8px;">Lokasi belum tersedia</h3>
                <p>
                    Belum ada titik GPS untuk kendaraan ini
                    {{ $penyewaanId ? 'pada penyewaan yang dipilih' : '' }}.
                </p>
            </div>
        @endif

        <h3 style="margin-bottom:12px;">50 Titik Terbaru</h3>
        @if($titikTerbaru->isNotEmpty())
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>Waktu Pelacakan</th>
                            <th>Latitude</th>
                            <th>Longitude</th>
                            <th>Akurasi</th>
                            <th>Kecepatan</th>
                            <th>Geofence</th>
                            <th>Jarak</th>
                            <th>Status Anomali</th>
                            <th>Kecepatan Tersirat</th>
                            <th>Penyewaan</th>
                            <th>Pelanggan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($titikTerbaru as $titik)
                            <tr @if($titik->status_anomali === 'mencurigakan') style="background:#fff7ed;" @endif>
                                <td>{{ $titik->waktu_pelacakan?->format('d/m/Y H:i:s') }}</td>
                                <td>{{ number_format((float) $titik->latitude, 7) }}</td>
                                <td>{{ number_format((float) $titik->longitude, 7) }}</td>
                                <td>{{ $titik->akurasi !== null ? number_format((float) $titik->akurasi, 0) . ' meter' : '-' }}</td>
                                <td>{{ $titik->kecepatan !== null ? number_format((float) $titik->kecepatan * 3.6, 1) . ' km/jam' : '-' }}</td>
                                <td>
                                    @if($titik->status_geofence)
                                        <span class="status {{ $titik->status_geofence }}">
                                            {{ $titik->status_geofence === 'di_dalam' ? 'Di dalam area' : 'Di luar area' }}
                                        </span>
                                        <br>{{ $titik->geofence?->nama }}
                                    @else
                                        Belum dievaluasi
                                    @endif
                                </td>
                                <td>
                                    {{ $titik->jarak_dari_pusat_meter !== null
                                        ? number_format((float) $titik->jarak_dari_pusat_meter, 0) . ' meter'
                                        : '-' }}
                                </td>
                                <td>
                                    @if($titik->status_anomali === 'mencurigakan')
                                        <span class="status" style="background:#ffedd5;color:#9a3412;">Mencurigakan</span>
                                        <br>{{ $titik->alasan_anomali }}
                                    @elseif($titik->status_anomali === 'normal')
                                        <span class="status">Normal</span>
                                    @else
                                        Belum dievaluasi
                                    @endif
                                </td>
                                <td>
                                    {{ $titik->kecepatan_tersirat_kmh !== null
                                        ? number_format((float) $titik->kecepatan_tersirat_kmh, 1, ',', '.') . ' km/jam'
                                        : '-' }}
                                </td>
                                <td>{{ $titik->penyewaan?->kode_penyewaan ?? '-' }}</td>
                                <td>{{ $titik->penyewaan?->pelanggan?->nama_lengkap ?? '-' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="empty">Belum ada riwayat titik GPS yang dapat ditampilkan.</div>
        @endif
    </section>
@endsection

@if(!empty($titikPeta))
    @push('scripts')
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script>
        (function () {
            const titik = {{ Illuminate\Support\Js::from($titikPeta) }};
            const zonaGeofence = {{ Illuminate\Support\Js::from($zonaPeta) }};
            const koordinat = titik.map(function (item) {
                return [item.latitude, item.longitude];
            });

            const peta = L.map('peta-riwayat');

            L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19,
                attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
            }).addTo(peta);

            function isiPopup(judul, data) {
                const wadah = document.createElement('div');
                const heading = document.createElement('strong');
                heading.textContent = judul;
                wadah.appendChild(heading);
                wadah.appendChild(document.createElement('br'));
                wadah.appendChild(document.createTextNode(
                    'Waktu: ' + (data.waktu_pelacakan || '-')
                ));
                wadah.appendChild(document.createElement('br'));
                wadah.appendChild(document.createTextNode(
                    'Akurasi: ' + (data.akurasi === null
                        ? '-'
                        : Math.round(data.akurasi) + ' meter')
                ));
                wadah.appendChild(document.createElement('br'));
                wadah.appendChild(document.createTextNode(
                    'Kecepatan: ' + (data.kecepatan === null
                        ? '-'
                        : (data.kecepatan * 3.6).toFixed(1) + ' km/jam')
                ));
                wadah.appendChild(document.createElement('br'));
                wadah.appendChild(document.createTextNode(
                    'Geofence: ' + (data.status_geofence === 'di_dalam'
                        ? 'Di dalam area'
                        : (data.status_geofence === 'di_luar' ? 'Di luar area' : 'Belum dievaluasi'))
                ));
                wadah.appendChild(document.createElement('br'));
                wadah.appendChild(document.createTextNode(
                    'Anomali GPS: ' + (data.status_anomali === 'mencurigakan'
                        ? 'Mencurigakan'
                        : (data.status_anomali === 'normal' ? 'Normal' : 'Belum dievaluasi'))
                ));
                if (data.status_anomali === 'mencurigakan' && data.alasan_anomali) {
                    wadah.appendChild(document.createElement('br'));
                    wadah.appendChild(document.createTextNode(data.alasan_anomali));
                }
                if (data.jarak_dari_pusat_meter !== null && data.jarak_dari_pusat_meter !== undefined) {
                    wadah.appendChild(document.createElement('br'));
                    wadah.appendChild(document.createTextNode(
                        'Jarak: '
                        + Math.round(data.jarak_dari_pusat_meter).toLocaleString('id-ID')
                        + ' meter'
                    ));
                }
                return wadah;
            }

            zonaGeofence.forEach(function (zona) {
                const gaya = {
                    color: '#2563eb',
                    fillColor: '#3b82f6',
                    fillOpacity: 0.10
                };
                const lingkaran = (zona.tipe === 'poligon'
                        && Array.isArray(zona.poligon) && zona.poligon.length >= 3)
                    ? L.polygon(
                        zona.poligon.map(function (t) { return [t.latitude, t.longitude]; }),
                        gaya
                    ).addTo(peta)
                    : L.circle([zona.latitude, zona.longitude], Object.assign(
                        { radius: zona.radius_meter || 0 }, gaya
                    )).addTo(peta);
                const label = document.createElement('div');
                const judul = document.createElement('strong');
                judul.textContent = zona.nama;
                label.appendChild(judul);
                label.appendChild(document.createElement('br'));
                label.appendChild(document.createTextNode(
                    zona.tipe === 'poligon'
                        ? 'Poligon ' + (zona.poligon ? zona.poligon.length : 0) + ' titik sudut'
                        : 'Radius ' + (zona.radius_meter || 0).toLocaleString('id-ID') + ' meter'
                ));
                lingkaran.bindPopup(label);
                lingkaran.bindTooltip(zona.nama);
            });

            if (koordinat.length > 1) {
                L.polyline(koordinat, { color: '#2563eb', weight: 4 }).addTo(peta);
            }

            titik.forEach(function (item) {
                if (item.status_anomali !== 'mencurigakan') return;
                L.circleMarker([item.latitude, item.longitude], {
                    radius: 10,
                    color: '#ea580c',
                    fillColor: '#fb923c',
                    fillOpacity: 0.55
                }).addTo(peta).bindPopup(isiPopup('GPS mencurigakan', item));
            });

            titik.forEach(function (item) {
                if (item.status_geofence !== 'di_luar') return;
                L.circleMarker([item.latitude, item.longitude], {
                    radius: 7,
                    color: '#dc2626',
                    fillColor: '#ef4444',
                    fillOpacity: 0.9
                }).addTo(peta).bindPopup(isiPopup('Di luar area geofence', item));
            });

            L.marker(koordinat[0])
                .addTo(peta)
                .bindPopup(isiPopup('A — Titik awal', titik[0]));

            if (koordinat.length > 1) {
                L.marker(koordinat[koordinat.length - 1])
                    .addTo(peta)
                    .bindPopup(isiPopup('B — Titik terakhir', titik[titik.length - 1]));
                peta.fitBounds(L.latLngBounds(koordinat), { padding: [40, 40] });
            } else {
                peta.setView(koordinat[0], 15);
            }
        })();
    </script>
    @endpush
@endif
