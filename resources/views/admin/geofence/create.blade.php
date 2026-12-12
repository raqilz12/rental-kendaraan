@extends('layouts.admin')

@section('title', 'Tambah Zona Geofence | RENTALKU')
@section('heading', 'Tambah Zona Geofence')
@section('menu', 'geofence')

@section('content')
    <section class="content">
        <form action="{{ route('admin.geofence.store') }}" method="POST">
            @csrf
            @include('admin.geofence._form', ['geofence' => null, 'lokasiTerakhir' => $lokasiTerakhir])
            <div class="actions">
                <a href="{{ route('admin.geofence.index') }}" class="btn btn-muted">Kembali</a>
                <button type="submit" class="btn">Simpan Zona</button>
            </div>
        </form>
    </section>
@endsection
