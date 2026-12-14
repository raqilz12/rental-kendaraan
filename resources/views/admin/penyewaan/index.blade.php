@extends('layouts.admin')

@section('title', 'Data Penyewaan | RENTALKU')
@section('heading', 'Data Penyewaan')
@section('menu', 'penyewaan')

@section('content')
    <section class="content">
        <div class="header">
            <h3>Riwayat Penyewaan</h3>
            @if(auth()->user()->role === 'petugas')
                <a href="{{ route('admin.penyewaan.create') }}" class="btn">+ Buat Penyewaan</a>
            @endif
        </div>

        <form method="GET" action="{{ route('admin.penyewaan.index') }}" class="filters">
            <input type="search" name="q" value="{{ request('q') }}" placeholder="Cari kode, pelanggan, atau kendaraan">
            <select name="status">
                <option value="">Semua status</option>
                @foreach(['menunggu', 'dikonfirmasi', 'berlangsung', 'selesai', 'dibatalkan'] as $status)
                    <option value="{{ $status }}" @selected(request('status') === $status)>{{ ucfirst($status) }}</option>
                @endforeach
            </select>
            <button type="submit" class="btn">Cari</button>
            <a href="{{ route('admin.penyewaan.index') }}" class="btn btn-muted">Reset</a>
        </form>

        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Kode</th>
                        <th>Pelanggan</th>
                        <th>Kendaraan</th>
                        <th>Periode</th>
                        <th>Durasi</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($penyewaan as $item)
                        <tr>
                            <td>{{ $loop->iteration + ($penyewaan->currentPage() - 1) * $penyewaan->perPage() }}</td>
                            <td>{{ $item->kode_penyewaan }}</td>
                            <td>{{ $item->pelanggan->nama_lengkap ?? '-' }}</td>
                            <td>{{ $item->kendaraan->nama_kendaraan ?? '-' }}</td>
                            <td>{{ $item->tanggal_sewa?->format('d/m/Y') }} – {{ $item->tanggal_rencana_kembali?->format('d/m/Y') }}</td>
                            <td>{{ $item->durasi_sewa }} hari</td>
                            <td>Rp {{ number_format($item->total_biaya, 0, ',', '.') }}</td>
                            <td><span class="status {{ $item->status }}">{{ ucfirst($item->status) }}</span></td>
                            <td>
                                <div class="action">
                                    <a href="{{ route('admin.penyewaan.show', $item) }}" class="edit">Detail</a>
                                    <a href="{{ route('admin.penyewaan.dokumentasi.index', $item) }}" class="edit">Dokumentasi Kondisi</a>
                                    @if($item->status === 'menunggu' && auth()->user()->role === 'petugas')
                                        <a href="{{ route('admin.penyewaan.edit', $item) }}" class="edit">Edit</a>
                                    @endif
                                    @if($item->status === 'menunggu')
                                        @if(auth()->user()->role === 'admin')
                                        <form action="{{ route('admin.penyewaan.destroy', $item) }}" method="POST" onsubmit="return confirm('Hapus penyewaan menunggu ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="delete">Hapus</button>
                                        </form>
                                        @endif
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="empty">Belum ada data penyewaan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $penyewaan->links() }}
    </section>
@endsection
