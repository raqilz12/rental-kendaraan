@extends('layouts.admin')

@section('title', 'Detail Zona Geofence | RENTALKU')
@section('heading', 'Detail Zona Geofence')
@section('menu', 'geofence')

@push('styles')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
<style>
    #peta-geofence-detail { height: 420px; border-radius: 12px; border: 1px solid #e2e8f0; z-index: 1; margin-bottom: 20px; }
    @media (max-width: 768px) { #peta-geofence-detail { height: 340px; } }
</style>
@endpush

@section('content')
    <section class="content">
        <div class="header">
            <h3>{{ $geofence->nama }}</h3>
            <div class="action">
                @if(auth()->user()->role === 'admin')
                    <a href="{{ route('admin.geofence.edit', $geofence) }}" class="btn">Edit Zona</a>
                @endif
                <a href="{{ route('admin.geofence.index') }}" class="btn btn-muted">Kembali</a>
            </div>
        </div>

        <dl class="detail-grid" style="margin-bottom:20px;">
            <dt>Status</dt>
            <dd>
                <span class="status {{ $geofence->aktif ? 'aktif' : 'nonaktif' }}">
                    {{ $geofence->aktif ? 'Aktif' : 'Nonaktif' }}
                </span>
            </dd>
            <dt>Bentuk zona</dt>
            <dd>
                <span class="status">
                    {{ ($geofence->tipe ?? 'lingkaran') === 'poligon' ? 'Poligon' : 'Lingkaran' }}
                </span>
            </dd>
            <dt>{{ ($geofence->tipe ?? 'lingkaran') === 'poligon' ? 'Titik pusat (centroid)' : 'Titik pusat' }}</dt>
            <dd>
                {{ number_format((float) $geofence->latitude, 7) }},
                {{ number_format((float) $geofence->longitude, 7) }}
            </dd>
            @if(($geofence->tipe ?? 'lingkaran') === 'poligon')
                <dt>Titik sudut</dt>
                <dd>{{ count($geofence->poligon ?? []) }} titik sudut</dd>
            @else
                <dt>Radius</dt>
                <dd>{{ number_format((int) $geofence->radius_meter) }} meter</dd>
            @endif
            <dt>Keterangan</dt>
            <dd>{{ $geofence->keterangan ?: '-' }}</dd>
            <dt>Titik GPS tercatat</dt>
            <dd>
                {{ number_format($geofence->total_titik) }} titik
                ({{ number_format($geofence->total_di_dalam) }} di dalam area,
                {{ number_format($geofence->total_di_luar) }} di luar area)
            </dd>
        </dl>

        <div id="peta-geofence-detail" role="img" aria-label="Peta zona geofence"></div>

        <h3 style="margin-bottom:12px;">20 Titik GPS Terbaru pada Zona Ini</h3>
        @if($titikTerbaru->isNotEmpty())
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>Waktu</th>
                            <th>Kendaraan</th>
                            <th>Pelanggan</th>
                            <th>Jarak</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($titikTerbaru as $titik)
                            <tr>
                                <td>{{ $titik->waktu_pelacakan?->format('d/m/Y H:i:s') }}</td>
                                <td>
                                    {{ $titik->kendaraan?->nama_kendaraan ?? '-' }}
                                    ({{ $titik->kendaraan?->nomor_polisi ?? '-' }})
                                </td>
                                <td>{{ $titik->penyewaan?->pelanggan?->nama_lengkap ?? '-' }}</td>
                                <td>
                                    {{ $titik->jarak_dari_pusat_meter !== null
                                        ? number_format((float) $titik->jarak_dari_pusat_meter, 0) . ' meter'
                                        : '-' }}
                                </td>
                                <td>
                                    @if($titik->status_geofence)
                                        <span class="status {{ $titik->status_geofence }}">
                                            {{ $titik->status_geofence === 'di_dalam' ? 'Di dalam area' : 'Di luar area' }}
                                        </span>
                                    @else
                                        Belum dievaluasi
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="empty">Belum ada titik GPS yang dievaluasi terhadap zona ini.</div>
        @endif
    </section>
@endsection

@push('scripts')
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
    (function () {
        const zona = {{ Illuminate\Support\Js::from([
            'nama' => $geofence->nama,
            'tipe' => $geofence->tipe ?? 'lingkaran',
            'latitude' => (float) $geofence->latitude,
            'longitude' => (float) $geofence->longitude,
            'radius_meter' => $geofence->radius_meter !== null ? (int) $geofence->radius_meter : null,
            'poligon' => $geofence->poligon,
            'aktif' => (bool) $geofence->aktif,
        ]) }};

        const peta = L.map('peta-geofence-detail');
        L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
        }).addTo(peta);

        const gayaZona = {
            color: zona.aktif ? '#2563eb' : '#64748b',
            fillColor: zona.aktif ? '#3b82f6' : '#94a3b8',
            fillOpacity: 0.15
        };
        const bentukZona = (zona.tipe === 'poligon' && Array.isArray(zona.poligon) && zona.poligon.length >= 3)
            ? L.polygon(
                zona.poligon.map(function (t) { return [t.latitude, t.longitude]; }),
                gayaZona
            ).addTo(peta)
            : L.circle([zona.latitude, zona.longitude], Object.assign(
                { radius: zona.radius_meter || 0 }, gayaZona
            )).addTo(peta);

        function buatLabel() {
            const label = document.createElement('div');
            const judul = document.createElement('strong');
            judul.textContent = zona.nama;
            label.appendChild(judul);
            label.appendChild(document.createElement('br'));
            label.appendChild(document.createTextNode(
                (zona.tipe === 'poligon'
                    ? 'Poligon ' + (zona.poligon ? zona.poligon.length : 0) + ' titik sudut'
                    : 'Radius ' + (zona.radius_meter || 0).toLocaleString('id-ID') + ' meter')
                + (zona.aktif ? '' : ' (nonaktif)')
            ));
            return label;
        }
        bentukZona.bindPopup(buatLabel());
        L.marker([zona.latitude, zona.longitude]).addTo(peta).bindPopup(buatLabel());

        peta.fitBounds(bentukZona.getBounds(), { padding: [30, 30] });
    })();
</script>
@endpush
