@extends('layouts.admin')

@section('title', 'Edit Pelanggan | RENTALKU')
@section('heading', 'Edit Pelanggan')
@section('menu', 'pelanggan')

@section('content')
    <section class="content">
        @include('admin.pelanggan._form', [
            'action' => route('admin.pelanggan.update', $pelanggan),
            'method' => 'PUT',
            'pelanggan' => $pelanggan,
            'kodeSaran' => $pelanggan->kode_pelanggan,
        ])
    </section>
@endsection
