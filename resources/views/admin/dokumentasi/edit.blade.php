@extends('layouts.admin')

@section('title', 'Ubah Dokumentasi Kondisi | RENTALKU')
@section('heading', 'Ubah Dokumentasi '.ucfirst($jenis).' Penyewaan')
@section('menu', 'penyewaan')

@section('content')
    <section class="content">
        <div class="header">
            <h3>{{ $penyewaan->kode_penyewaan }} — {{ $penyewaan->kendaraan->nama_kendaraan ?? '-' }}
                ({{ $penyewaan->kendaraan->nomor_polisi ?? '-' }})</h3>
            <a href="{{ route('admin.penyewaan.dokumentasi.index', $penyewaan) }}" class="btn btn-muted">Kembali</a>
        </div>

        <p class="hint" style="margin-bottom:16px;">
            Foto yang tidak diganti akan tetap dipakai. Petugas dan waktu
            dokumentasi diperbarui menjadi pemeriksa terakhir.
        </p>

        @include('admin.dokumentasi._form', [
            'action' => route('admin.dokumentasi.update', $dokumentasi),
            'method' => 'PUT',
        ])
    </section>
@endsection
