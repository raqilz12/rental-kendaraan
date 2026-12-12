@extends('layouts.admin')

@section('title', 'Tambah Pelanggan | RENTALKU')
@section('heading', 'Tambah Pelanggan')
@section('menu', 'pelanggan')

@section('content')
    <section class="content">
        @include('admin.pelanggan._form', [
            'action' => route('admin.pelanggan.store'),
            'method' => 'POST',
            'pelanggan' => null,
            'kodeSaran' => $kodeSaran,
        ])
    </section>
@endsection
