@extends('layouts.admin')

@section('title', 'Ubah Checklist Serah Terima | RENTALKU')
@section('heading', 'Ubah Checklist Serah Terima '.ucfirst($jenis).' Penyewaan')
@section('menu', 'penyewaan')

@section('content')
    <section class="content">
        <div class="header">
            <h3>{{ $penyewaan->kode_penyewaan }} — {{ $penyewaan->kendaraan->nama_kendaraan ?? '-' }}
                ({{ $penyewaan->kendaraan->nomor_polisi ?? '-' }})</h3>
            <a href="{{ route('admin.penyewaan.checklist.index', $penyewaan) }}" class="btn btn-muted">Kembali</a>
        </div>

        <p class="hint" style="margin-bottom:16px;">
            Tanda tangan yang tidak diganti akan tetap dipakai. Petugas
            dan waktu serah terima diperbarui menjadi pemeriksa terakhir.
        </p>

        @include('admin.checklist._form', [
            'action' => route('admin.checklist.update', $checklist),
            'method' => 'PUT',
        ])
    </section>
@endsection
