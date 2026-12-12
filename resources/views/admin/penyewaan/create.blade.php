@extends('layouts.admin')

@section('title', 'Buat Penyewaan | RENTALKU')
@section('heading', 'Buat Penyewaan')
@section('menu', 'penyewaan')

@section('content')
    <section class="content">
        @include('admin.penyewaan._form', [
            'action' => route('admin.penyewaan.store'),
            'method' => 'POST',
        ])
    </section>
@endsection
