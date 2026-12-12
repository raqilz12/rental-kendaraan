@extends('layouts.admin')

@section('title', 'Ubah Pembayaran | RENTALKU')
@section('heading', 'Ubah Pembayaran')
@section('menu', 'pembayaran')

@section('content')
    <section class="content">
        <p class="hint" style="margin-bottom:14px;">Kode {{ $pembayaran->kode_pembayaran }} tetap menunggu sampai admin menekan verifikasi.</p>
        @include('admin.pembayaran._form', [
            'action' => route('admin.pembayaran.update', $pembayaran),
            'method' => 'PUT',
        ])
    </section>
@endsection
