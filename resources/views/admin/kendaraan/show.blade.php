@extends('layouts.admin')

@section('title', 'Detail Kendaraan | RENTALKU')
@section('heading', 'Detail Kendaraan')
@section('menu', 'kendaraan')

@section('content')
    <section class="content">
        <div class="header">
            <h3>{{ $kendaraan->nama_kendaraan }}</h3>
            <div class="action">
                @if(auth()->user()->role === 'admin')
                    <a href="{{ route('admin.kendaraan.edit', $kendaraan) }}" class="btn">Edit</a>
                @endif
                <a href="{{ route('admin.kendaraan.index') }}" class="btn btn-muted">Kembali</a>
            </div>
        </div>

        @if($kendaraan->foto && \Illuminate\Support\Facades\Storage::disk('public')->exists($kendaraan->foto))
            <img class="preview" src="{{ asset('storage/'.$kendaraan->foto) }}" alt="{{ $kendaraan->nama_kendaraan }}" style="max-width:320px;margin-bottom:18px;">
        @endif

        <dl class="detail-grid">
            <dt>Kode</dt><dd>{{ $kendaraan->kode_kendaraan }}</dd>
            <dt>Jenis</dt><dd>{{ $kendaraan->jenis_kendaraan }}</dd>
            <dt>Merek</dt><dd>{{ $kendaraan->merek }}</dd>
            <dt>Nomor Polisi</dt><dd>{{ $kendaraan->nomor_polisi }}</dd>
            <dt>Tahun</dt><dd>{{ $kendaraan->tahun }}</dd>
            <dt>Transmisi</dt><dd>{{ $kendaraan->transmisi ?: '-' }}</dd>
            <dt>Kapasitas</dt><dd>{{ $kendaraan->kapasitas_penumpang ?: '-' }}</dd>
            <dt>Harga Harian</dt><dd>Rp {{ number_format($kendaraan->harga_sewa_harian, 0, ',', '.') }}</dd>
            <dt>Status</dt><dd><span class="status {{ $kendaraan->status }}">{{ ucfirst($kendaraan->status) }}</span></dd>
            <dt>Riwayat Sewa</dt><dd>{{ $kendaraan->penyewaan_count }} transaksi</dd>
            <dt>Deskripsi</dt><dd>{{ $kendaraan->deskripsi ?: '-' }}</dd>
        </dl>
    </section>
@endsection
