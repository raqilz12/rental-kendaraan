@extends('layouts.admin')

@section('title', 'Checklist Serah Terima | RENTALKU')
@section('heading', 'Checklist Serah Terima Kendaraan')
@section('menu', 'penyewaan')

@push('styles')
<style>
    .cek-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 18px; }
    .cek-kartu { border: 1px solid #e2e8f0; border-radius: 12px; padding: 18px; }
    .cek-kartu h3 { margin-bottom: 10px; }
    .cek-badge { display: inline-block; padding: 3px 10px; border-radius: 999px; font-size: 12px; font-weight: bold; }
    .cek-badge.baik { background: #dcfce7; color: #166534; }
    .cek-badge.cukup { background: #fef3c7; color: #92400e; }
    .cek-badge.perlu_perhatian { background: #fee2e2; color: #991b1b; }
    .cek-ttd { max-width: 220px; max-height: 110px; border: 1px solid #e2e8f0; border-radius: 8px; background: #fff; }
    .cek-ringkasan { border: 1px solid #bfdbfe; background: #eff6ff; border-radius: 12px; padding: 16px 18px; margin-bottom: 18px; }
    @media (max-width: 900px) { .cek-grid { grid-template-columns: 1fr; } }
</style>
@endpush

@section('content')
    @php
        $bolehSebelum = in_array($penyewaan->status, ['dikonfirmasi', 'berlangsung'], true);
        $bolehSesudah = in_array($penyewaan->status, ['berlangsung', 'selesai'], true);
    @endphp

    <section class="content">
        <div class="header">
            <h3>{{ $penyewaan->kode_penyewaan }} — {{ $penyewaan->kendaraan->nama_kendaraan ?? '-' }}
                ({{ $penyewaan->kendaraan->nomor_polisi ?? '-' }})</h3>
            <div class="action">
                <a href="{{ route('admin.penyewaan.dokumentasi.index', $penyewaan) }}" class="btn">Dokumentasi Kondisi</a>
                <a href="{{ route('admin.penyewaan.show', $penyewaan) }}" class="btn btn-muted">Kembali ke Penyewaan</a>
            </div>
        </div>

        <p class="hint" style="margin-bottom:16px;">
            Pelanggan: {{ $penyewaan->pelanggan->nama_lengkap ?? '-' }} |
            Periode: {{ $penyewaan->tanggal_sewa?->format('d/m/Y') }} – {{ $penyewaan->tanggal_rencana_kembali?->format('d/m/Y') }} |
            Status: <span class="status {{ $penyewaan->status }}">{{ ucfirst($penyewaan->status) }}</span>
        </p>

        @if($sebelum && $sesudah)
            <div class="cek-ringkasan">
                <strong>Perbandingan sebelum → sesudah:</strong>
                @if($selisihOdometer !== null)
                    jarak tempuh selama sewa
                    <strong>{{ number_format($selisihOdometer, 0, ',', '.') }} km</strong>
                    ({{ number_format($sebelum->odometer_km, 0, ',', '.') }} → {{ number_format($sesudah->odometer_km, 0, ',', '.') }} km).
                @else
                    odometer belum lengkap dicatat.
                @endif
                Bahan bakar {{ $sebelum->labelBahanBakar() }} → {{ $sesudah->labelBahanBakar() }}.
            </div>
        @endif

        <div class="cek-grid">
            @foreach([
                ['jenis' => 'sebelum', 'judul' => 'Sebelum Penyewaan (Serah Terima Awal)', 'data' => $sebelum, 'boleh' => $bolehSebelum],
                ['jenis' => 'sesudah', 'judul' => 'Sesudah Penyewaan (Pengembalian)', 'data' => $sesudah, 'boleh' => $bolehSesudah],
            ] as $kolom)
                <div class="cek-kartu">
                    <div class="header">
                        <h3>{{ $kolom['judul'] }}</h3>
                        <div class="action">
                            @if($kolom['data'])
                                @if(auth()->user()->role === 'petugas')
                                <a href="{{ route('admin.checklist.edit', $kolom['data']) }}" class="edit">Ubah</a>
                                @endif
                                @if(auth()->user()->role === 'admin')
                                    <form method="POST" action="{{ route('admin.checklist.destroy', $kolom['data']) }}"
                                          onsubmit="return confirm('Hapus checklist {{ $kolom['jenis'] }} penyewaan beserta tanda tangannya?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="delete">Hapus</button>
                                    </form>
                                @endif
                            @elseif($kolom['boleh'] && auth()->user()->role === 'petugas')
                                <a href="{{ route('admin.penyewaan.checklist.create', [$penyewaan, 'jenis' => $kolom['jenis']]) }}" class="btn">
                                    + Buat Checklist
                                </a>
                            @endif
                        </div>
                    </div>

                    @if($kolom['data'])
                        <dl class="detail-grid">
                            <dt>Waktu</dt>
                            <dd>{{ $kolom['data']->waktu_serah_terima?->format('d/m/Y H:i') }}</dd>
                            <dt>Petugas</dt>
                            <dd>{{ $kolom['data']->petugas->name ?? '-' }}</dd>
                            <dt>Odometer</dt>
                            <dd>{{ $kolom['data']->odometer_km !== null ? number_format($kolom['data']->odometer_km, 0, ',', '.').' km' : '-' }}</dd>
                            <dt>Bahan Bakar</dt>
                            <dd>{{ $kolom['data']->labelBahanBakar() }}</dd>
                            @foreach(\App\Models\ChecklistSerahTerima::FIELD_KONDISI as $field => $label)
                                <dt>{{ $label }}</dt>
                                <dd>
                                    @if($kolom['data']->{$field})
                                        <span class="cek-badge {{ $kolom['data']->{$field} }}">{{ $kolom['data']->labelKondisi($field) }}</span>
                                    @else
                                        -
                                    @endif
                                </dd>
                            @endforeach
                            <dt>Kelengkapan</dt>
                            <dd>
                                @foreach(\App\Models\ChecklistSerahTerima::KELENGKAPAN as $item => $label)
                                    {{ $label }}: {{ !empty($kolom['data']->kelengkapan[$item]) ? 'Ada' : 'Tidak ada' }}@if(!$loop->last), @endif
                                @endforeach
                            </dd>
                            <dt>Nama Penerima</dt>
                            <dd>{{ $kolom['data']->nama_penerima ?: '-' }}</dd>
                            <dt>Catatan</dt>
                            <dd>{{ $kolom['data']->catatan ?: '-' }}</dd>
                            <dt>Tanda Tangan</dt>
                            <dd>
                                @if($kolom['data']->tanda_tangan)
                                    <a href="{{ route('admin.checklist.tanda-tangan', $kolom['data']) }}" target="_blank" rel="noopener">
                                        <img class="cek-ttd" src="{{ route('admin.checklist.tanda-tangan', $kolom['data']) }}" alt="Tanda tangan {{ $kolom['judul'] }}">
                                    </a>
                                @else
                                    -
                                @endif
                            </dd>
                        </dl>
                    @else
                        <div class="empty">
                            Belum ada checklist {{ $kolom['jenis'] }} penyewaan.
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
