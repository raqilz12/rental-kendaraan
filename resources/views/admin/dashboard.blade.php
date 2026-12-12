@extends('layouts.admin')

@section('title', 'Dashboard Admin | RENTALKU')
@section('heading', 'Dashboard')
@section('menu', 'dashboard')

@section('content')
    <section class="welcome">
        <h2>Selamat Datang, {{ Auth::user()->name }}!</h2>
        <p>Kelola penyewaan kendaraan dari data yang tersimpan di sistem.</p>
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
            <p>Pendapatan</p>
            <h2>Rp {{ number_format($stats['pendapatan'], 0, ',', '.') }}</h2>
        </div>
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
