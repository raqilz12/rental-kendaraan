@extends('layouts.admin')

@section('title', 'Buat Dokumentasi Kondisi | RENTALKU')
@section('heading', 'Dokumentasi Kondisi '.ucfirst($jenis).' Penyewaan')
@section('menu', 'penyewaan')

@section('content')
    <section class="content">
        <div class="header">
            <h3>{{ $penyewaan->kode_penyewaan }} — {{ $penyewaan->kendaraan->nama_kendaraan ?? '-' }}
                ({{ $penyewaan->kendaraan->nomor_polisi ?? '-' }})</h3>
            <a href="{{ route('admin.penyewaan.dokumentasi.index', $penyewaan) }}" class="btn btn-muted">Kembali</a>
        </div>

        <p class="hint" style="margin-bottom:16px;">
            Pelanggan: {{ $penyewaan->pelanggan->nama_lengkap ?? '-' }} |
            Status penyewaan: {{ ucfirst($penyewaan->status) }}.
            Lima foto utama wajib diunggah, foto tambahan opsional.
        </p>

        @include('admin.dokumentasi._form', [
            'dokumentasi' => null,
            'action' => route('admin.penyewaan.dokumentasi.store', $penyewaan),
            'method' => 'POST',
        ])
    </section>
@endsection
