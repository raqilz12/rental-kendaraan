@extends('layouts.admin')

@section('title', 'Data Kendaraan | RENTALKU')
@section('heading', 'Data Kendaraan')
@section('menu', 'kendaraan')

@section('content')
    <section class="content">
        <div class="header">
            <h3>Daftar Kendaraan</h3>
            @if(auth()->user()->role === 'admin')
                <a href="{{ route('admin.kendaraan.create') }}" class="btn">+ Tambah Kendaraan</a>
            @endif
        </div>

        <form method="GET" action="{{ route('admin.kendaraan.index') }}" class="filters">
            <input type="search" name="q" value="{{ request('q') }}" placeholder="Cari kode, nama, merek, atau polisi">
            <select name="jenis">
                <option value="">Semua jenis</option>
                <option value="Mobil" @selected(request('jenis') === 'Mobil')>Mobil</option>
                <option value="Motor" @selected(request('jenis') === 'Motor')>Motor</option>
            </select>
            <select name="status">
                <option value="">Semua status</option>
                @foreach(['tersedia', 'disewa', 'perawatan'] as $status)
                    <option value="{{ $status }}" @selected(request('status') === $status)>{{ ucfirst($status) }}</option>
                @endforeach
            </select>
            <button type="submit" class="btn">Cari</button>
            <a href="{{ route('admin.kendaraan.index') }}" class="btn btn-muted">Reset</a>
        </form>

        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Foto</th>
                        <th>Kode</th>
                        <th>Nama Kendaraan</th>
                        <th>Merek</th>
                        <th>Nomor Polisi</th>
                        <th>Harga/Hari</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($kendaraan as $item)
                        <tr>
                            <td>{{ $loop->iteration + ($kendaraan->currentPage() - 1) * $kendaraan->perPage() }}</td>
                            <td>
                                @if($item->foto && \Illuminate\Support\Facades\Storage::disk('public')->exists($item->foto))
                                    <img src="{{ asset('storage/'.$item->foto) }}" alt="{{ $item->nama_kendaraan }}" class="foto-kendaraan">
                                @else
                                    <div class="foto-kosong">Belum ada foto</div>
                                @endif
                            </td>
                            <td>{{ $item->kode_kendaraan }}</td>
                            <td>{{ $item->nama_kendaraan }}</td>
                            <td>{{ $item->merek }}</td>
                            <td>{{ $item->nomor_polisi }}</td>
                            <td>Rp {{ number_format($item->harga_sewa_harian, 0, ',', '.') }}</td>
                            <td><span class="status {{ $item->status }}">{{ ucfirst($item->status) }}</span></td>
                            <td>
                                <div class="action">
                                    <a href="{{ route('admin.kendaraan.show', $item) }}" class="edit">Detail</a>
                                    @if(auth()->user()->role === 'admin')
                                    <a href="{{ route('admin.kendaraan.edit', $item) }}" class="edit">Edit</a>
                                    <form action="{{ route('admin.kendaraan.destroy', $item) }}" method="POST" onsubmit="return confirm('Yakin ingin menghapus kendaraan ini?')">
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
                            <td colspan="9" class="empty">Belum ada data kendaraan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $kendaraan->links() }}
    </section>
@endsection
