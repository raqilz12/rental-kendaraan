
@extends('layouts.admin')

@section('title', 'Dashboard Petugas | RENTALKU')
@section('heading', 'Dashboard Petugas')
@section('menu', 'dashboard')

@section('content')
    <section class="welcome">
        <h2>Selamat Datang, {{ Auth::user()->name }}!</h2>
        <p>Kelola operasional penyewaan kendaraan RENTALKU.</p>
    </section>

    <section class="stats">
        <div class="stat">
            <p>Total Penyewaan</p>
            <h2>{{ $stats['total_penyewaan'] }}</h2>
        </div>

        <div class="stat">
            <p>Penyewaan Aktif</p>
            <h2>{{ $stats['penyewaan_aktif'] }}</h2>
        </div>

        <div class="stat">
            <p>Menunggu Pembayaran</p>
            <h2>{{ $stats['menunggu_pembayaran'] }}</h2>
        </div>

        <div class="stat">
            <p>Total Pengembalian Selesai</p>
            <h2>{{ $stats['total_pengembalian'] }}</h2>
        </div>
    </section>
@endsection
