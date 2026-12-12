@extends('layouts.admin')

@section('title', 'Detail Petugas | RENTALKU')
@section('heading', 'Detail Petugas')
@section('menu', 'petugas')

@section('content')
    <section class="content">
        <div class="header">
            <h3>{{ $petugas->name }}</h3>
            <a href="{{ route('admin.petugas.edit', $petugas) }}" class="btn">Edit Petugas</a>
        </div>

        <dl class="detail-grid">
            <dt>Nama</dt>
            <dd>{{ $petugas->name }}</dd>
            <dt>Email</dt>
            <dd>{{ $petugas->email }}</dd>
            <dt>Role</dt>
            <dd><span class="status aktif">Petugas</span></dd>
            <dt>Tanggal Dibuat</dt>
            <dd>{{ $petugas->created_at?->format('d-m-Y H:i') }}</dd>
            <dt>Terakhir Diperbarui</dt>
            <dd>{{ $petugas->updated_at?->format('d-m-Y H:i') }}</dd>
        </dl>

        <div class="actions">
            <a href="{{ route('admin.petugas.index') }}" class="btn btn-muted">Kembali</a>
            <form method="POST" action="{{ route('admin.petugas.destroy', $petugas) }}"
                  onsubmit='return confirm(@js('Hapus akun petugas '.$petugas->name.'? Petugas ini tidak akan bisa login lagi.'))'>
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-danger">Hapus Petugas</button>
            </form>
        </div>
    </section>
@endsection
