@extends('layouts.admin')

@section('title', 'Edit Zona Geofence | RENTALKU')
@section('heading', 'Edit Zona Geofence')
@section('menu', 'geofence')

@section('content')
    <section class="content">
        <form action="{{ route('admin.geofence.update', $geofence) }}" method="POST">
            @csrf
            @method('PUT')
            @include('admin.geofence._form', ['geofence' => $geofence])
            <div class="actions">
                <a href="{{ route('admin.geofence.index') }}" class="btn btn-muted">Kembali</a>
                <button type="submit" class="btn">Simpan Perubahan</button>
            </div>
        </form>
    </section>
@endsection
