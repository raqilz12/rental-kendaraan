@extends('layouts.admin')

@section('title', 'Detail Dokumentasi Kondisi | RENTALKU')
@section('heading', 'Detail Dokumentasi '.ucfirst($dokumentasi->jenis).' Penyewaan')
@section('menu', 'penyewaan')

@push('styles')
<style>
    .dok-foto-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 14px; margin-top: 18px; }
    .dok-foto img { width: 100%; height: 190px; object-fit: cover; border-radius: 8px; border: 1px solid #e2e8f0; }
    .dok-foto p { font-size: 12px; color: #64748b; margin-top: 5px; text-align: center; }
    .dok-kosong { height: 190px; display: flex; align-items: center; justify-content: center; background: #f1f5f9; color: #94a3b8; border-radius: 8px; font-size: 12px; }
    @media (max-width: 900px) { .dok-foto-grid { grid-template-columns: 1fr 1fr; } }
    @media (max-width: 560px) { .dok-foto-grid { grid-template-columns: 1fr; } }
</style>
@endpush

@section('content')
    <section class="content">
        <div class="header">
            <h3>{{ $dokumentasi->penyewaan->kode_penyewaan ?? '-' }} —
                {{ $dokumentasi->kendaraan->nama_kendaraan ?? '-' }}
                ({{ $dokumentasi->kendaraan->nomor_polisi ?? '-' }})</h3>
            <div class="action">
                @if(auth()->user()->role === 'petugas')
                    <a href="{{ route('admin.dokumentasi.edit', $dokumentasi) }}" class="btn">Ubah</a>
                @endif
                <a href="{{ route('admin.penyewaan.dokumentasi.index', $dokumentasi->penyewaan_id) }}" class="btn btn-muted">
                    Perbandingan Sebelum/Sesudah
                </a>
            </div>
        </div>

        <dl class="detail-grid">
            <dt>Jenis</dt>
            <dd>{{ ucfirst($dokumentasi->jenis) }} penyewaan</dd>
            <dt>Pelanggan</dt>
            <dd>{{ $dokumentasi->penyewaan->pelanggan->nama_lengkap ?? '-' }}</dd>
            <dt>Waktu Dokumentasi</dt>
            <dd>{{ $dokumentasi->waktu_dokumentasi?->format('d/m/Y H:i') }}</dd>
            <dt>Petugas Pemeriksa</dt>
            <dd>{{ $dokumentasi->petugas->name ?? '-' }}</dd>
            <dt>Catatan Kondisi</dt>
            <dd>{{ $dokumentasi->catatan ?: '-' }}</dd>
        </dl>

        <div class="dok-foto-grid">
            @foreach([
                'foto_depan' => 'Depan',
                'foto_belakang' => 'Belakang',
                'foto_samping_kanan' => 'Samping Kanan',
                'foto_samping_kiri' => 'Samping Kiri',
                'foto_interior' => 'Interior',
                'foto_tambahan' => 'Tambahan / Kerusakan',
            ] as $field => $label)
                <div class="dok-foto">
                    @if($dokumentasi->{$field})
                        <a href="{{ route('admin.dokumentasi-kendaraan.foto', [$dokumentasi, $field]) }}" target="_blank" rel="noopener">
                            <img src="{{ route('admin.dokumentasi-kendaraan.foto', [$dokumentasi, $field]) }}" alt="Foto {{ $label }}">
                        </a>
                    @else
                        <div class="dok-kosong">Tidak ada foto</div>
                    @endif
                    <p>{{ $label }}</p>
                </div>
            @endforeach
        </div>
    </section>
@endsection
