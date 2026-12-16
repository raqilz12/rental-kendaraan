@extends('layouts.admin')

@section('title', 'Data Pengembalian | RENTALKU')
@section('heading', 'Data Pengembalian')
@section('menu', 'pengembalian')

@section('content')
    <section class="content">
        <div class="header">
            <h3>Belum Kembali ({{ $belumKembali->count() }})</h3>
        </div>
        <p>Kendaraan yang masih disewa dan belum dicatat pengembaliannya. Estimasi denda berjalan dihitung hari terlambat dikali harga sewa per hari, sama seperti denda saat pengembalian dicatat.</p>
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>Kode Sewa</th>
                        <th>Pelanggan</th>
                        <th>Kendaraan</th>
                        <th>Batas Kembali</th>
                        <th>Status</th>
                        <th>Estimasi Denda</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($belumKembali as $item)
                        <tr>
                            <td>{{ $item->kode_penyewaan }}</td>
                            <td>{{ $item->pelanggan->nama_lengkap ?? '-' }}</td>
                            <td>{{ $item->kendaraan->nama_kendaraan ?? '-' }}</td>
                            <td>{{ $item->tanggal_rencana_kembali?->format('d/m/Y') }}</td>
                            <td>
                                @if($item->apakahTerlambat())
                                    <span class="status ditolak">Terlambat {{ $item->hariTerlambat() }} hari</span>
                                @elseif($item->tanggal_rencana_kembali?->isToday())
                                    <span class="status menunggu">Kembali hari ini</span>
                                @else
                                    <span class="status berlangsung">Berlangsung</span>
                                @endif
                            </td>
                            <td>Rp {{ number_format($item->estimasiDendaKeterlambatan(), 0, ',', '.') }}</td>
                            <td class="action">
                                @if(auth()->user()->role === 'petugas')
                                    <a href="{{ route('admin.pengembalian.create', ['penyewaan_id' => $item->id]) }}" class="edit">Catat Pengembalian</a>
                                @else
                                    -
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7"><div class="empty">Semua kendaraan sudah kembali.</div></td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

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
