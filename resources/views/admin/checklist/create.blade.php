@extends('layouts.admin')

@section('title', 'Buat Checklist Serah Terima | RENTALKU')
@section('heading', 'Checklist Serah Terima '.ucfirst($jenis).' Penyewaan')
@section('menu', 'penyewaan')

@section('content')
    <section class="content">
        <div class="header">
            <h3>{{ $penyewaan->kode_penyewaan }} — {{ $penyewaan->kendaraan->nama_kendaraan ?? '-' }}
                ({{ $penyewaan->kendaraan->nomor_polisi ?? '-' }})</h3>
            <a href="{{ route('admin.penyewaan.checklist.index', $penyewaan) }}" class="btn btn-muted">Kembali</a>
        </div>

        <p class="hint" style="margin-bottom:16px;">
            Pelanggan: {{ $penyewaan->pelanggan->nama_lengkap ?? '-' }} |
            Status penyewaan: {{ ucfirst($penyewaan->status) }}.
            Isi kondisi kendaraan saat {{ $jenis === 'sebelum' ? 'diserahkan ke pelanggan' : 'dikembalikan pelanggan' }}.
        </p>

        @include('admin.checklist._form', [
            'checklist' => null,
            'action' => route('admin.penyewaan.checklist.store', $penyewaan),
            'method' => 'POST',
        ])
    </section>
@endsection
