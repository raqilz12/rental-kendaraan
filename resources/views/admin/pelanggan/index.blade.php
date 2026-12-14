@extends('layouts.admin')

@section('title', 'Data Pelanggan | RENTALKU')
@section('heading', 'Data Pelanggan')
@section('menu', 'pelanggan')

@section('content')
    <section class="content">
        <div class="header">
            <h3>Daftar Pelanggan</h3>
            @if(auth()->user()->role === 'petugas')
                <a href="{{ route('admin.pelanggan.create') }}" class="btn">+ Tambah Pelanggan</a>
            @endif
        </div>

        <form method="GET" action="{{ route('admin.pelanggan.index') }}" class="filters">
            <input type="search" name="q" value="{{ request('q') }}" placeholder="Cari nama, kode, NIK, HP, atau email">
            <select name="status">
                <option value="">Semua status</option>
                <option value="aktif" @selected(request('status') === 'aktif')>Aktif</option>
                <option value="nonaktif" @selected(request('status') === 'nonaktif')>Nonaktif</option>
            </select>
            <button type="submit" class="btn">Cari</button>
            <a href="{{ route('admin.pelanggan.index') }}" class="btn btn-muted">Reset</a>
        </form>

        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Kode</th>
                        <th>Nama</th>
                        <th>NIK</th>
                        <th>Nomor HP</th>
                        <th>Email</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($pelanggan as $item)
                        <tr>
                            <td>{{ $loop->iteration + ($pelanggan->currentPage() - 1) * $pelanggan->perPage() }}</td>
                            <td>{{ $item->kode_pelanggan }}</td>
                            <td>{{ $item->nama_lengkap }}</td>
                            <td>{{ $item->nik }}</td>
                            <td>{{ $item->nomor_hp }}</td>
                            <td>{{ $item->email ?: '-' }}</td>
                            <td><span class="status {{ $item->status }}">{{ ucfirst($item->status) }}</span></td>
                            <td>
                                <div class="action">
                                    <a href="{{ route('admin.pelanggan.show', $item) }}" class="edit">Detail</a>
                                    @if(auth()->user()->role === 'petugas')
                                    <a href="{{ route('admin.pelanggan.edit', $item) }}" class="edit">Edit</a>
                                    @endif
                                    @if(auth()->user()->role === 'admin')
                                    <form action="{{ route('admin.pelanggan.destroy', $item) }}" method="POST" onsubmit="return confirm('Yakin ingin menghapus pelanggan ini?')">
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
                            <td colspan="8" class="empty">Belum ada data pelanggan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $pelanggan->links() }}
    </section>
@endsection
