@extends('layouts.admin')

@section('title', 'Data Pengembalian | RENTALKU')
@section('heading', 'Data Pengembalian')
@section('menu', 'pengembalian')

@section('content')
    <section class="content">
        <div class="header">
            <h3>Riwayat Pengembalian</h3>
            @if(auth()->user()->role === 'petugas')
                <a href="{{ route('admin.pengembalian.create') }}" class="btn">+ Catat Pengembalian</a>
            @endif
        </div>

        <form method="GET" action="{{ route('admin.pengembalian.index') }}" class="filters">
            <input type="search" name="q" value="{{ request('q') }}" placeholder="Cari kode kembali, kode sewa, atau pelanggan">
            <button type="submit" class="btn">Cari</button>
            <a href="{{ route('admin.pengembalian.index') }}" class="btn btn-muted">Reset</a>
        </form>

        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Kode</th>
                        <th>Penyewaan</th>
                        <th>Pelanggan</th>
                        <th>Kendaraan</th>
                        <th>Tanggal</th>
                        <th>Terlambat</th>
                        <th>Denda</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($pengembalian as $item)
                        <tr>
                            <td>{{ $loop->iteration + ($pengembalian->currentPage() - 1) * $pengembalian->perPage() }}</td>
                            <td>{{ $item->kode_pengembalian }}</td>
                            <td>{{ $item->penyewaan->kode_penyewaan ?? '-' }}</td>
                            <td>{{ $item->penyewaan->pelanggan->nama_lengkap ?? '-' }}</td>
                            <td>{{ $item->penyewaan->kendaraan->nama_kendaraan ?? '-' }}</td>
                            <td>{{ $item->tanggal_pengembalian?->format('d/m/Y H:i') }}</td>
                            <td>{{ $item->keterlambatan_hari }} hari</td>
                            <td>Rp {{ number_format($item->denda_keterlambatan, 0, ',', '.') }}</td>
                            <td class="action">
                                <a href="{{ route('admin.pengembalian.show', $item) }}" class="edit">Detail</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9"><div class="empty">Belum ada data pengembalian.</div></td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="pager">{{ $pengembalian->links('pagination.rentalku') }}</div>
    </section>
@endsection
