@extends('layouts.admin')

@section('title', 'Detail Pengembalian | RENTALKU')
@section('heading', 'Detail Pengembalian')
@section('menu', 'pengembalian')

@section('content')
    <section class="content">
        <div class="header">
            <h3>{{ $pengembalian->kode_pengembalian }}</h3>
            <div class="action">
                <a href="{{ route('admin.penyewaan.dokumentasi.index', $pengembalian->penyewaan_id) }}" class="btn">Dokumentasi Kondisi</a>
                <a href="{{ route('admin.pengembalian.index') }}" class="btn btn-muted">Kembali</a>
            </div>
        </div>

        <dl class="detail-grid">
            <dt>Penyewaan</dt>
            <dd>
                <a class="edit" href="{{ route('admin.penyewaan.show', $pengembalian->penyewaan) }}">
                    {{ $pengembalian->penyewaan->kode_penyewaan ?? '-' }}
                </a>
            </dd>
            <dt>Pelanggan</dt>
            <dd>{{ $pengembalian->penyewaan->pelanggan->nama_lengkap ?? '-' }}</dd>
            <dt>Kendaraan</dt>
            <dd>{{ $pengembalian->penyewaan->kendaraan->nama_kendaraan ?? '-' }} — {{ $pengembalian->penyewaan->kendaraan->nomor_polisi ?? '-' }}</dd>
            <dt>Tanggal Kembali</dt>
            <dd>{{ $pengembalian->tanggal_pengembalian?->format('d/m/Y H:i') }}</dd>
            <dt>Kondisi Sebelum</dt>
            <dd>{{ $pengembalian->kondisi_sebelum ?: '-' }}</dd>
            <dt>Kondisi Sesudah</dt>
            <dd>{{ $pengembalian->kondisi_sesudah ?: '-' }}</dd>
            <dt>Keterlambatan</dt>
            <dd>{{ $pengembalian->keterlambatan_hari }} hari</dd>
            <dt>Denda</dt>
            <dd>Rp {{ number_format($pengembalian->denda_keterlambatan, 0, ',', '.') }}</dd>
            <dt>Biaya Kerusakan</dt>
            <dd>Rp {{ number_format($pengembalian->biaya_kerusakan, 0, ',', '.') }}</dd>
            <dt>Catatan</dt>
            <dd>{{ $pengembalian->catatan ?: '-' }}</dd>
        </dl>
    </section>
@endsection
