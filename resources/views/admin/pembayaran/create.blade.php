@extends('layouts.admin')

@section('title', 'Catat Pembayaran | RENTALKU')
@section('heading', 'Catat Pembayaran')
@section('menu', 'pembayaran')

@section('content')
    <section class="content">
        @if($daftarPenyewaan->isEmpty())
            <div class="empty">Tidak ada penyewaan dengan sisa tagihan. Buat penyewaan terlebih dahulu.</div>
            <div class="actions">
                <a href="{{ route('admin.pembayaran.index') }}" class="btn btn-muted">Kembali</a>
            </div>
        @else
            @include('admin.pembayaran._form', [
                'action' => route('admin.pembayaran.store'),
                'method' => 'POST',
            ])
        @endif
    </section>
@endsection
