@extends('layouts.admin')

@section('title', 'Detail Pelanggan | RENTALKU')
@section('heading', 'Detail Pelanggan')
@section('menu', 'pelanggan')

@section('content')
    <section class="content">
        <div class="header">
            <h3>{{ $pelanggan->nama_lengkap }}</h3>
            <div class="action">
                @if(auth()->user()->role === 'petugas')
                <a href="{{ route('admin.pelanggan.edit', $pelanggan) }}" class="btn">Edit</a>
                @endif
                <a href="{{ route('admin.pelanggan.index') }}" class="btn btn-muted">Kembali</a>
            </div>
        </div>

        <dl class="detail-grid">
            <dt>Kode</dt><dd>{{ $pelanggan->kode_pelanggan }}</dd>
            <dt>NIK</dt><dd>{{ $pelanggan->nik }}</dd>
            <dt>Jenis Kelamin</dt><dd>{{ $pelanggan->jenis_kelamin ?: '-' }}</dd>
            <dt>Nomor HP</dt><dd>{{ $pelanggan->nomor_hp }}</dd>
            <dt>Email</dt><dd>{{ $pelanggan->email ?: '-' }}</dd>
            <dt>Nomor SIM</dt><dd>{{ $pelanggan->nomor_sim ?: '-' }}</dd>
            <dt>Tanggal Lahir</dt><dd>{{ $pelanggan->tanggal_lahir?->format('d/m/Y') ?: '-' }}</dd>
            <dt>Status</dt><dd><span class="status {{ $pelanggan->status }}">{{ ucfirst($pelanggan->status) }}</span></dd>
            <dt>Riwayat Sewa</dt><dd>{{ $pelanggan->penyewaan_count }} transaksi</dd>
            <dt>Alamat</dt><dd>{{ $pelanggan->alamat }}</dd>
        </dl>
    </section>
@endsection
