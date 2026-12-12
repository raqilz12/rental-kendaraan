@extends('layouts.admin')

@section('title', 'Ubah Penyewaan | RENTALKU')
@section('heading', 'Ubah Penyewaan')
@section('menu', 'penyewaan')

@section('content')
    <section class="content">
        <p class="hint" style="margin-bottom:14px;">Kode {{ $penyewaan->kode_penyewaan }} tetap. Durasi dan total biaya dihitung ulang dari harga kendaraan saat ini.</p>
        @include('admin.penyewaan._form', [
            'action' => route('admin.penyewaan.update', $penyewaan),
            'method' => 'PUT',
        ])
    </section>
@endsection
