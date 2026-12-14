@extends('layouts.admin')

@section('title', 'Dashboard Admin | RENTALKU')
@section('heading', 'Dashboard')
@section('menu', 'dashboard')

@push('styles')
<style>
    .grafik-pendapatan { display: flex; align-items: flex-end; gap: 14px; height: 220px; padding-top: 10px; }
    .grafik-kolom { flex: 1; display: flex; flex-direction: column; align-items: center; justify-content: flex-end; height: 100%; min-width: 0; }
    .grafik-nilai { font-size: 12px; font-weight: 600; color: #1e40af; margin-bottom: 6px; text-align: center; word-break: break-word; }
    .grafik-batang { width: 100%; max-width: 72px; background: linear-gradient(180deg, #3b82f6, #1d4ed8); border-radius: 8px 8px 0 0; min-height: 3px; }
    .grafik-label { font-size: 12px; color: #64748b; margin-top: 8px; text-align: center; }
    @media (max-width: 768px) {
        .grafik-pendapatan { gap: 6px; height: 180px; }
        .grafik-nilai { font-size: 10px; }
        .grafik-label { font-size: 10px; }
    }
</style>
@endpush

@section('content')
    <section class="welcome">
        <h2>Selamat Datang, {{ Auth::user()->name }}!</h2>
        <p>Pantau operasional rental, verifikasi pembayaran, dan awasi kinerja petugas dari satu tempat.</p>
    </section>

    <section class="stats">
        <div class="stat">
            <p>Total Kendaraan</p>
            <h2>{{ $stats['total_kendaraan'] }}</h2>
        </div>
        <div class="stat">
            <p>Kendaraan Tersedia</p>
            <h2>{{ $stats['kendaraan_tersedia'] }}</h2>
        </div>
        <div class="stat">
            <p>Kendaraan Disewa</p>
            <h2>{{ $stats['kendaraan_disewa'] }}</h2>
        </div>
        <div class="stat">
            <p>Total Pelanggan</p>
            <h2>{{ $stats['total_pelanggan'] }}</h2>
        </div>
        <div class="stat">
            <p>Total Penyewaan</p>
            <h2>{{ $stats['total_penyewaan'] }}</h2>
        </div>
        <div class="stat">
            <p>Penyewaan Aktif</p>
            <h2>{{ $stats['penyewaan_aktif'] }}</h2>
        </div>
        <div class="stat">
            <p>Total Pembayaran</p>
            <h2>{{ $stats['total_pembayaran'] }}</h2>
        </div>
        <div class="stat">
            <p>Kendaraan di Luar Area Geofence</p>
            <h2>{{ $stats['kendaraan_di_luar_area'] ?? 0 }}</h2>
            <p style="margin-top:8px;">
                <a href="{{ route('admin.peta.index') }}" class="edit">Lihat Peta Pelacakan</a>
            </p>
        </div>
        <div class="stat">
            <p>Titik GPS Mencurigakan (7 Hari Terakhir)</p>
            <h2>{{ $stats['titik_gps_mencurigakan'] ?? 0 }}</h2>
            <p style="margin-top:8px;">
                <a href="{{ route('admin.peta.index') }}" class="edit">Lihat Peta Pelacakan</a>
            </p>
        </div>
        <div class="stat">
            <p>Pembayaran Menunggu Verifikasi</p>
            <h2>{{ $stats['pembayaran_menunggu_verifikasi'] ?? 0 }}</h2>
            <p style="margin-top:8px;">
                <a href="{{ route('admin.pembayaran.index', ['status' => 'menunggu_verifikasi']) }}" class="edit">Verifikasi Pembayaran</a>
            </p>
        </div>
        <div class="stat">
            <p>Penyewaan Menunggu Konfirmasi</p>
            <h2>{{ $stats['penyewaan_menunggu_konfirmasi'] ?? 0 }}</h2>
            <p style="margin-top:8px;">
                <a href="{{ route('admin.penyewaan.index', ['status' => 'menunggu']) }}" class="edit">Pantau Penyewaan</a>
            </p>
        </div>
        <div class="stat">
            <p>Pendapatan</p>
            <h2>Rp {{ number_format($stats['pendapatan'], 0, ',', '.') }}</h2>
        </div>
    </section>

    <section class="content" style="margin-bottom:22px;">
        <h3 style="margin-bottom:6px;">Pendapatan 6 Bulan Terakhir</h3>
        <p style="color:#64748b;font-size:13px;">Hanya pembayaran berstatus berhasil, berdasarkan tanggal pembayaran.</p>

        @if(($grafikPendapatan ?? collect())->sum('total') <= 0)
            <div class="empty" style="margin-top:16px;">Belum ada pendapatan dari pembayaran berhasil dalam 6 bulan terakhir.</div>
        @else
            <div class="grafik-pendapatan" role="img" aria-label="Grafik batang pendapatan enam bulan terakhir">
                @foreach($grafikPendapatan as $bulan)
                    <div class="grafik-kolom" title="{{ $bulan['label'] }}: Rp {{ number_format($bulan['total'], 0, ',', '.') }}">
                        <div class="grafik-nilai">Rp {{ number_format($bulan['total'], 0, ',', '.') }}</div>
                        <div class="grafik-batang" style="height: {{ max(2, round($bulan['total'] / $maksimumGrafik * 72)) }}%;"></div>
                        <div class="grafik-label">{{ $bulan['label_singkat'] }}</div>
                    </div>
                @endforeach
            </div>
        @endif
    </section>

    <section class="content">
        <h3 style="margin-bottom:16px;">Aktivitas Penyewaan Terbaru</h3>

        @if($aktivitas->isEmpty())
            <div class="empty">Belum ada data penyewaan.</div>
        @else
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>Kode</th>
                            <th>Pelanggan</th>
                            <th>Kendaraan</th>
                            <th>Mulai</th>
                            <th>Total</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($aktivitas as $item)
                            <tr>
                                <td><a href="{{ route('admin.penyewaan.show', $item) }}" class="edit">{{ $item->kode_penyewaan }}</a></td>
                                <td>{{ $item->pelanggan->nama_lengkap ?? '-' }}</td>
                                <td>{{ $item->kendaraan->nama_kendaraan ?? '-' }}</td>
                                <td>{{ $item->tanggal_sewa?->format('d/m/Y') }}</td>
                                <td>Rp {{ number_format($item->total_biaya, 0, ',', '.') }}</td>
                                <td><span class="status {{ $item->status }}">{{ ucfirst($item->status) }}</span></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
@endsection
