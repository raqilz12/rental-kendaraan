@extends('layouts.admin')

@section('title', 'Edit Petugas | RENTALKU')
@section('heading', 'Edit Petugas')
@section('menu', 'petugas')

@section('content')
    <section class="content">
        <form action="{{ route('admin.petugas.update', $petugas) }}" method="POST">
            @csrf
            @method('PUT')
            @include('admin.petugas._form', ['petugas' => $petugas])
            <div class="actions">
                <a href="{{ route('admin.petugas.index') }}" class="btn btn-muted">Kembali</a>
                <button type="submit" class="btn">Simpan Perubahan</button>
            </div>
        </form>
    </section>
@endsection
