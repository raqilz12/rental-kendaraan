@extends('layouts.admin')

@section('title', 'Dokumentasi Kondisi | RENTALKU')
@section('heading', 'Dokumentasi Kondisi Armada')
@section('menu', 'penyewaan')

@push('styles')
<style>
    .dok-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 18px; }
    .dok-kartu { border: 1px solid #e2e8f0; border-radius: 12px; padding: 18px; }
    .dok-kartu h3 { margin-bottom: 10px; }
    .dok-foto-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 12px; margin-top: 14px; }
    .dok-foto img { width: 100%; height: 150px; object-fit: cover; border-radius: 8px; border: 1px solid #e2e8f0; }
    .dok-foto p { font-size: 12px; color: #64748b; margin-top: 5px; text-align: center; }
    .dok-kosong { height: 150px; display: flex; align-items: center; justify-content: center; background: #f1f5f9; color: #94a3b8; border-radius: 8px; font-size: 12px; }
    @media (max-width: 900px) { .dok-grid { grid-template-columns: 1fr; } }
</style>
@endpush

@section('content')
    @php
        $labelFoto = [
            'foto_depan' => 'Depan',
            'foto_belakang' => 'Belakang',
            'foto_samping_kanan' => 'Samping Kanan',
            'foto_samping_kiri' => 'Samping Kiri',
            'foto_interior' => 'Interior',
            'foto_tambahan' => 'Tambahan / Kerusakan',
        ];
        $bolehSebelum = in_array($penyewaan->status, ['dikonfirmasi', 'berlangsung'], true);
        $bolehSesudah = in_array($penyewaan->status, ['berlangsung', 'selesai'], true);
    @endphp

    <section class="content">
        <div class="header">
            <h3>{{ $penyewaan->kode_penyewaan }} — {{ $penyewaan->kendaraan->nama_kendaraan ?? '-' }}
                ({{ $penyewaan->kendaraan->nomor_polisi ?? '-' }})</h3>
            <div class="action">
                <a href="{{ route('admin.penyewaan.checklist.index', $penyewaan) }}" class="btn">Checklist Serah Terima</a>
                <a href="{{ route('admin.penyewaan.show', $penyewaan) }}" class="btn btn-muted">Kembali ke Penyewaan</a>
            </div>
        </div>

        <p class="hint" style="margin-bottom:16px;">
            Pelanggan: {{ $penyewaan->pelanggan->nama_lengkap ?? '-' }} |
            Periode: {{ $penyewaan->tanggal_sewa?->format('d/m/Y') }} – {{ $penyewaan->tanggal_rencana_kembali?->format('d/m/Y') }} |
            Status: <span class="status {{ $penyewaan->status }}">{{ ucfirst($penyewaan->status) }}</span>
        </p>

        <div class="dok-grid">
            @foreach([
                ['jenis' => 'sebelum', 'judul' => 'Sebelum Penyewaan', 'data' => $sebelum, 'boleh' => $bolehSebelum],
                ['jenis' => 'sesudah', 'judul' => 'Sesudah Penyewaan', 'data' => $sesudah, 'boleh' => $bolehSesudah],
            ] as $kolom)
                <div class="dok-kartu">
                    <div class="header">
                        <h3>{{ $kolom['judul'] }}</h3>
                        <div class="action">
                            @if($kolom['data'])
                                <a href="{{ route('admin.dokumentasi.show', $kolom['data']) }}" class="edit">Detail</a>
                                @if(auth()->user()->role === 'petugas')
                                <a href="{{ route('admin.dokumentasi.edit', $kolom['data']) }}" class="edit">Ubah</a>
                                @endif
                                @if(auth()->user()->role === 'admin')
                                    <form method="POST" action="{{ route('admin.dokumentasi.destroy', $kolom['data']) }}"
                                          onsubmit="return confirm('Hapus dokumentasi {{ $kolom['jenis'] }} penyewaan beserta fotonya?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="delete">Hapus</button>
                                    </form>
                                @endif
                            @elseif($kolom['boleh'] && auth()->user()->role === 'petugas')
                                <a href="{{ route('admin.penyewaan.dokumentasi.create', [$penyewaan, 'jenis' => $kolom['jenis']]) }}" class="btn">
                                    + Buat Dokumentasi
                                </a>
                            @endif
                        </div>
                    </div>

                    @if($kolom['data'])
                        <dl class="detail-grid">
                            <dt>Waktu</dt>
                            <dd>{{ $kolom['data']->waktu_dokumentasi?->format('d/m/Y H:i') }}</dd>
                            <dt>Petugas</dt>
                            <dd>{{ $kolom['data']->petugas->name ?? '-' }}</dd>
                            <dt>Catatan</dt>
                            <dd>{{ $kolom['data']->catatan ?: '-' }}</dd>
                        </dl>

                        <div class="dok-foto-grid">
                            @foreach($labelFoto as $field => $label)
                                <div class="dok-foto">
                                    @if($kolom['data']->{$field})
                                        <a href="{{ route('admin.dokumentasi-kendaraan.foto', [$kolom['data'], $field]) }}" target="_blank" rel="noopener">
                                            <img src="{{ route('admin.dokumentasi-kendaraan.foto', [$kolom['data'], $field]) }}" alt="Foto {{ $label }} {{ $kolom['judul'] }}">
                                        </a>
                                    @else
                                        <div class="dok-kosong">Tidak ada foto</div>
                                    @endif
                                    <p>{{ $label }}</p>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="empty">
                            Belum ada dokumentasi {{ $kolom['jenis'] }} penyewaan.
                            @unless($kolom['boleh'])
                                <br><small>Dapat dibuat setelah status penyewaan sesuai.</small>
                            @endunless
                        </div>
                    @endif
                </div>
            @endforeach
        </div>
    </section>
@endsection
