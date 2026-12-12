@extends('layouts.admin')

@section('title', 'Tambah Petugas | RENTALKU')
@section('heading', 'Tambah Petugas')
@section('menu', 'petugas')

@section('content')
    <section class="content">
        <form action="{{ route('admin.petugas.store') }}" method="POST">
            @csrf
            @include('admin.petugas._form', ['petugas' => null])
            <div class="actions">
                <a href="{{ route('admin.petugas.index') }}" class="btn btn-muted">Kembali</a>
                <button type="submit" class="btn">Simpan Petugas</button>
            </div>
        </form>
    </section>
@endsection
