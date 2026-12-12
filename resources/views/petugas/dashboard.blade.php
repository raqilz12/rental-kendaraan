@extends('layouts.admin')

@section('title', 'Dashboard Petugas | RENTALKU')
@section('heading', 'Dashboard Petugas')
@section('menu', 'dashboard')

@section('content')
    <section class="welcome">
        <h2>Selamat Datang, {{ Auth::user()->name }}!</h2>
        <p>Kelola operasional penyewaan kendaraan RENTALKU.</p>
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
            <p>Penyewaan Perlu Diproses</p>
            <h2>{{ $stats['penyewaan_perlu_diproses'] }}</h2>
        </div>

        <div class="stat">
            <p>Pengembalian Perlu Diperiksa</p>
            <h2>{{ $stats['pengembalian_perlu_diperiksa'] }}</h2>
        </div>

        <div class="stat">
            <p>Penyewaan Aktif</p>
            <h2>{{ $stats['penyewaan_aktif'] }}</h2>
        </div>

        <div class="stat">
            <p>Menunggu Pembayaran</p>
            <h2>{{ $stats['menunggu_pembayaran'] }}</h2>
        </div>
    </section>

    <section class="content">
        <h3 style="margin-bottom:16px;">Aktivitas Operasional Terbaru</h3>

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
