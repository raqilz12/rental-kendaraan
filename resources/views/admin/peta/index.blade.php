@extends('layouts.admin')

@section('title', 'Peta Pelacakan | RENTALKU')
@section('heading', 'Peta Pelacakan Kendaraan')
@section('menu', 'peta')

@push('styles')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
<style>
    .peta-layout { display: grid; grid-template-columns: minmax(0, 2fr) minmax(280px, 1fr); gap: 18px; align-items: start; }
    #peta-kendaraan { height: 560px; border-radius: 12px; border: 1px solid #e2e8f0; z-index: 1; }
    .peta-daftar { display: flex; flex-direction: column; gap: 12px; max-height: 560px; overflow-y: auto; padding-right: 2px; }
    .peta-kartu { border: 1px solid #e2e8f0; border-radius: 12px; padding: 14px; background: #fff; }
    .peta-kartu button.fokus {
        display: block; width: 100%; text-align: left; background: none; border: 0;
        padding: 0; cursor: pointer; font-size: 15px; font-weight: 700; color: #1e40af;
    }
    .peta-kartu button.fokus:hover { text-decoration: underline; }
    .peta-meta { font-size: 13px; color: #475569; line-height: 1.7; margin-top: 6px; }
    .peta-aksi { margin-top: 10px; }
    .peta-catatan {
        background: #eff6ff; color: #1e3a8a; border-radius: 10px;
        padding: 13px 15px; font-size: 13px; line-height: 1.7; margin-bottom: 18px;
    }
    @media (max-width: 1000px) {
        .peta-layout { grid-template-columns: 1fr; }
        #peta-kendaraan { height: 420px; }
        .peta-daftar { max-height: none; overflow: visible; }
    }
</style>
@endpush

@section('content')
    <section class="content">
        <div class="header">
            <h3>Lokasi Terakhir Kendaraan</h3>
            <span class="status">{{ $kendaraanBerGps->count() }} kendaraan ber-GPS</span>
        </div>

        <div class="peta-catatan">
            Lokasi pada peta berasal dari GPS smartphone pelanggan selama penyewaan
            berlangsung, sebagai perkiraan lokasi kendaraan. Ini bukan tracker GPS
            fisik yang terpasang di kendaraan, dan pengiriman berhenti bila pelanggan
            menutup browser atau mencabut izin lokasi.
        </div>

        @if($kendaraanBerGps->isNotEmpty())
            <div class="peta-layout">
                <div id="peta-kendaraan" role="img" aria-label="Peta lokasi terakhir kendaraan"></div>

                <div class="peta-daftar">
                    @foreach($kendaraanBerGps as $kendaraan)
                        @php($lokasi = $kendaraan->lokasiTerakhir)
                        <article class="peta-kartu">
                            <button type="button" class="fokus" data-fokus-marker="{{ $loop->index }}">
                                {{ $kendaraan->nama_kendaraan }}
                            </button>
                            <div class="peta-meta">
                                {{ $kendaraan->merek }} | {{ $kendaraan->nomor_polisi }}<br>
                                Status kendaraan:
                                <span class="status {{ $kendaraan->status }}">{{ ucfirst($kendaraan->status) }}</span><br>
                                Pelanggan: {{ $lokasi->penyewaan?->pelanggan?->nama_lengkap ?? '-' }}<br>
                                Penyewaan: {{ $lokasi->penyewaan?->kode_penyewaan ?? '-' }}
                                @if($lokasi->penyewaan)
                                    ({{ ucfirst($lokasi->penyewaan->status) }})
                                @endif
                                <br>
                                GPS terakhir: {{ $lokasi->waktu_pelacakan?->format('d/m/Y H:i:s') }}<br>
                                Koordinat: {{ number_format((float) $lokasi->latitude, 7) }},
                                {{ number_format((float) $lokasi->longitude, 7) }}<br>
                                Akurasi: {{ $lokasi->akurasi !== null ? number_format((float) $lokasi->akurasi, 0) . ' meter' : '-' }}<br>
                                Kecepatan: {{ $lokasi->kecepatan !== null ? number_format((float) $lokasi->kecepatan * 3.6, 1) . ' km/jam' : '-' }}
                            </div>
                            <div class="peta-aksi">
                                <a href="{{ route('admin.peta.riwayat', $kendaraan) }}" class="btn btn-muted">
                                    Lihat Riwayat Perjalanan
                                </a>
                            </div>
                        </article>
                    @endforeach
                </div>
            </div>
        @else
            <div class="empty">
                <h3 style="margin-bottom:8px;">Lokasi kendaraan belum tersedia</h3>
                <p>
                    Belum ada data GPS yang tersimpan. Lokasi akan muncul setelah pelanggan
                    dengan penyewaan berlangsung mengaktifkan pelacakan GPS dari smartphone-nya.
                </p>
            </div>
        @endif

        @if($kendaraanTanpaGps->isNotEmpty())
            <h3 style="margin: 26px 0 12px;">Kendaraan Tanpa Data GPS</h3>
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>Kendaraan</th>
                            <th>Merek</th>
                            <th>Nomor Polisi</th>
                            <th>Status</th>
                            <th>Lokasi</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($kendaraanTanpaGps as $kendaraan)
                            <tr>
                                <td>{{ $kendaraan->nama_kendaraan }}</td>
                                <td>{{ $kendaraan->merek }}</td>
                                <td>{{ $kendaraan->nomor_polisi }}</td>
                                <td>
                                    <span class="status {{ $kendaraan->status }}">
                                        {{ ucfirst($kendaraan->status) }}
                                    </span>
                                </td>
                                <td>Lokasi belum tersedia</td>
                                <td>
                                    <a href="{{ route('admin.peta.riwayat', $kendaraan) }}" class="edit">
                                        Riwayat
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
@endsection

@if($kendaraanBerGps->isNotEmpty())
    @push('scripts')
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script>
        (function () {
            const penanda = {{ Illuminate\Support\Js::from($penandaPeta) }};

            const peta = L.map('peta-kendaraan');

            L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19,
                attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
            }).addTo(peta);

            function barisPopup(label, nilai) {
                const baris = document.createElement('div');
                const judul = document.createElement('strong');
                judul.textContent = label + ': ';
                baris.appendChild(judul);
                baris.appendChild(document.createTextNode(
                    nilai === null || nilai === undefined || nilai === '' ? '-' : String(nilai)
                ));
                return baris;
            }

            function isiPopup(data) {
                const wadah = document.createElement('div');
                const judul = document.createElement('h3');
                judul.textContent = data.nama_kendaraan;
                judul.style.margin = '0 0 8px';
                wadah.appendChild(judul);

                wadah.appendChild(barisPopup('Merek', data.merek));
                wadah.appendChild(barisPopup('Nomor polisi', data.nomor_polisi));
                wadah.appendChild(barisPopup('Status kendaraan', data.status));
                wadah.appendChild(barisPopup('Pelanggan', data.nama_pelanggan));
                wadah.appendChild(barisPopup('Penyewaan', data.kode_penyewaan));
                wadah.appendChild(barisPopup('GPS terakhir', data.waktu_pelacakan));
                wadah.appendChild(barisPopup(
                    'Akurasi',
                    data.akurasi === null ? null : Math.round(data.akurasi) + ' meter'
                ));
                wadah.appendChild(barisPopup(
                    'Kecepatan',
                    data.kecepatan === null ? null : (data.kecepatan * 3.6).toFixed(1) + ' km/jam'
                ));

                const tautan = document.createElement('a');
                tautan.href = data.url_riwayat;
                tautan.textContent = 'Lihat riwayat perjalanan';
                tautan.style.display = 'inline-block';
                tautan.style.marginTop = '8px';
                wadah.appendChild(tautan);

                return wadah;
            }

            const markers = penanda.map(function (data) {
                return L.marker([data.latitude, data.longitude])
                    .addTo(peta)
                    .bindPopup(isiPopup(data));
            });

            if (markers.length === 1) {
                peta.setView(markers[0].getLatLng(), 15);
            } else if (markers.length > 1) {
                const batas = L.latLngBounds(markers.map(function (marker) {
                    return marker.getLatLng();
                }));
                peta.fitBounds(batas, { padding: [40, 40] });
            }

            document.querySelectorAll('[data-fokus-marker]').forEach(function (tombol) {
                tombol.addEventListener('click', function () {
                    const marker = markers[Number(tombol.dataset.fokusMarker)];
                    if (!marker) return;
                    peta.setView(marker.getLatLng(), Math.max(peta.getZoom(), 15));
                    marker.openPopup();
                    document.getElementById('peta-kendaraan')
                        .scrollIntoView({ behavior: 'smooth', block: 'center' });
                });
            });
        })();
    </script>
    @endpush
@endif
