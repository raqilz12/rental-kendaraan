@extends('layouts.admin')

@section('title', 'Data Petugas | RENTALKU')
@section('heading', 'Data Petugas')
@section('menu', 'petugas')

@section('content')
    <section class="content">
        <div class="header">
            <h3>Daftar Akun Petugas</h3>
            <a href="{{ route('admin.petugas.create') }}" class="btn">+ Tambah Petugas</a>
        </div>

        <form method="GET" action="{{ route('admin.petugas.index') }}" class="filters">
            <input type="text" name="q" value="{{ $pencarian }}"
                   placeholder="Cari nama atau email petugas">
            <button type="submit" class="btn">Cari</button>
            @if($pencarian !== '')
                <a href="{{ route('admin.petugas.index') }}" class="btn btn-muted">Reset</a>
            @endif
        </form>

        @if($daftarPetugas->isEmpty())
            <div class="empty">
                <h3 style="margin-bottom:8px;">
                    {{ $pencarian !== '' ? 'Petugas tidak ditemukan' : 'Belum ada akun petugas' }}
                </h3>
                <p>
                    {{ $pencarian !== ''
                        ? 'Tidak ada petugas yang cocok dengan pencarian tersebut.'
                        : 'Tambahkan akun petugas pertama lewat tombol Tambah Petugas.' }}
                </p>
            </div>
        @else
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>Nama</th>
                            <th>Email</th>
                            <th>Tanggal Dibuat</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($daftarPetugas as $petugas)
                            <tr>
                                <td>
                                    <a href="{{ route('admin.petugas.show', $petugas) }}" class="edit">
                                        {{ $petugas->name }}
                                    </a>
                                </td>
                                <td>{{ $petugas->email }}</td>
                                <td>{{ $petugas->created_at?->format('d-m-Y H:i') }}</td>
                                <td>
                                    <div class="action">
                                        <a href="{{ route('admin.petugas.show', $petugas) }}" class="edit">Detail</a>
                                        <a href="{{ route('admin.petugas.edit', $petugas) }}" class="edit">Edit</a>
                                        <form method="POST" action="{{ route('admin.petugas.destroy', $petugas) }}"
                                              onsubmit='return confirm(@js('Hapus akun petugas '.$petugas->name.'? Petugas ini tidak akan bisa login lagi.'))'>
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="delete">Hapus</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="pager">
                {{ $daftarPetugas->links() }}
            </div>
        @endif
    </section>
@endsection
