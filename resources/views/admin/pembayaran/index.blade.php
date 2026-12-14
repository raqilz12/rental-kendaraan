@extends('layouts.admin')

@section('title', 'Data Pembayaran | RENTALKU')
@section('heading', 'Data Pembayaran')
@section('menu', 'pembayaran')

@section('content')
    <section class="content">
        <div class="header">
            <h3>Riwayat Pembayaran</h3>
            @if(auth()->user()->role === 'petugas')
                <a href="{{ route('admin.pembayaran.create') }}" class="btn">+ Catat Pembayaran</a>
            @endif
        </div>

        <form method="GET" action="{{ route('admin.pembayaran.index') }}" class="filters">
            <input type="search" name="q" value="{{ request('q') }}" placeholder="Cari kode bayar, kode sewa, atau pelanggan">
            <select name="metode">
                <option value="">Semua metode</option>
                <option value="tunai" @selected(request('metode') === 'tunai')>Tunai</option>
                <option value="transfer" @selected(request('metode') === 'transfer')>Transfer</option>
                <option value="e_wallet" @selected(request('metode') === 'e_wallet')>E-Wallet</option>
                <option value="qris" @selected(request('metode') === 'qris')>QRIS</option>
            </select>
            <select name="status">
                <option value="">Semua status</option>
                @foreach(['menunggu', 'menunggu_verifikasi', 'berhasil', 'ditolak'] as $status)
                    <option value="{{ $status }}" @selected(request('status') === $status)>{{ ['menunggu' => 'Menunggu', 'menunggu_verifikasi' => 'Menunggu Verifikasi', 'berhasil' => 'Berhasil', 'ditolak' => 'Ditolak'][$status] }}</option>
                @endforeach
            </select>
            <button type="submit" class="btn">Cari</button>
            <a href="{{ route('admin.pembayaran.index') }}" class="btn btn-muted">Reset</a>
        </form>

        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Kode</th>
                        <th>Penyewaan</th>
                        <th>Pelanggan</th>
                        <th>Tanggal</th>
                        <th>Jumlah</th>
                        <th>Metode</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($pembayaran as $item)
                        <tr>
                            <td>{{ $loop->iteration + ($pembayaran->currentPage() - 1) * $pembayaran->perPage() }}</td>
                            <td>{{ $item->kode_pembayaran }}</td>
                            <td>
                                @if($item->penyewaan)
                                    <a href="{{ route('admin.penyewaan.show', $item->penyewaan) }}" class="edit">{{ $item->penyewaan->kode_penyewaan }}</a>
                                @else
                                    -
                                @endif
                            </td>
                            <td>{{ $item->penyewaan->pelanggan->nama_lengkap ?? '-' }}</td>
                            <td>{{ $item->tanggal_pembayaran?->format('d/m/Y H:i') }}</td>
                            <td>Rp {{ number_format($item->jumlah_bayar, 0, ',', '.') }}</td>
                            <td>{{ $item->metode_pembayaran === 'e_wallet' ? 'E-Wallet' : ucfirst($item->metode_pembayaran) }}</td>
                            <td><span class="status {{ $item->status_pembayaran }}">{{ ['menunggu' => 'Menunggu', 'menunggu_verifikasi' => 'Menunggu Verifikasi', 'berhasil' => 'Berhasil', 'ditolak' => 'Ditolak'][$item->status_pembayaran] ?? ucfirst($item->status_pembayaran) }}</span></td>
                            <td>
                                <div class="action">
                                    <a href="{{ route('admin.pembayaran.show', $item) }}" class="edit">Detail</a>
                                    @if(auth()->user()->role === 'petugas' && in_array($item->status_pembayaran, ['menunggu', 'menunggu_verifikasi'], true))
                                        <a href="{{ route('admin.pembayaran.edit', $item) }}" class="edit">Edit</a>
                                    @endif
                                    @if(auth()->user()->role === 'admin' && $item->status_pembayaran !== 'berhasil')
                                        <form action="{{ route('admin.pembayaran.destroy', $item) }}" method="POST" onsubmit="return confirm('Hapus pembayaran ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="delete">Hapus</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="empty">Belum ada data pembayaran.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $pembayaran->links() }}
    </section>
@endsection
