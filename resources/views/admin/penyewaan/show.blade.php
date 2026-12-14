@extends('layouts.admin')

@section('title', 'Detail Penyewaan | RENTALKU')
@section('heading', 'Detail Penyewaan')
@section('menu', 'penyewaan')

@section('content')
    <section class="content">
        <div class="header">
            <h3>{{ $penyewaan->kode_penyewaan }}</h3>
            <div class="action">
                @if($penyewaan->status === 'menunggu' && auth()->user()->role === 'petugas')
                    <a href="{{ route('admin.penyewaan.edit', $penyewaan) }}" class="btn">Edit</a>
                @endif
                <a href="{{ route('admin.penyewaan.dokumentasi.index', $penyewaan) }}" class="btn">Dokumentasi Kondisi</a>
                <a href="{{ route('admin.penyewaan.index') }}" class="btn btn-muted">Kembali</a>
            </div>
        </div>

        <dl class="detail-grid">
            <dt>Status</dt>
            <dd><span class="status {{ $penyewaan->status }}">{{ ucfirst($penyewaan->status) }}</span></dd>
            <dt>Pelanggan</dt>
            <dd>{{ $penyewaan->pelanggan->nama_lengkap ?? '-' }} ({{ $penyewaan->pelanggan->kode_pelanggan ?? '-' }})</dd>
            <dt>Kendaraan</dt>
            <dd>{{ $penyewaan->kendaraan->nama_kendaraan ?? '-' }} — {{ $penyewaan->kendaraan->nomor_polisi ?? '-' }}</dd>
            <dt>Tanggal Sewa</dt>
            <dd>{{ $penyewaan->tanggal_sewa?->format('d/m/Y') }}</dd>
            <dt>Rencana Kembali</dt>
            <dd>{{ $penyewaan->tanggal_rencana_kembali?->format('d/m/Y') }}</dd>
            <dt>Kembali Aktual</dt>
            <dd>{{ $penyewaan->tanggal_kembali_aktual?->format('d/m/Y') ?: 'Belum kembali' }}</dd>
            <dt>Durasi</dt>
            <dd>{{ $penyewaan->durasi_sewa }} hari</dd>
            <dt>Harga Harian</dt>
            <dd>Rp {{ number_format($penyewaan->harga_sewa_harian, 0, ',', '.') }}</dd>
            <dt>Total Biaya</dt>
            <dd>Rp {{ number_format($penyewaan->total_biaya, 0, ',', '.') }}</dd>
            <dt>Catatan</dt>
            <dd>{{ $penyewaan->catatan ?: '-' }}</dd>
        </dl>

        <div class="actions">
            @if(auth()->user()->role === 'petugas')
            @if($penyewaan->status === 'menunggu')
                <form method="POST" action="{{ route('admin.penyewaan.konfirmasi', $penyewaan) }}">
                    @csrf
                    <button type="submit" class="btn">Konfirmasi</button>
                </form>
                <form method="POST" action="{{ route('admin.penyewaan.batal', $penyewaan) }}" onsubmit="return confirm('Batalkan penyewaan ini?')">
                    @csrf
                    <button type="submit" class="btn btn-danger">Batalkan</button>
                </form>
            @endif

            @if($penyewaan->status === 'dikonfirmasi')
                <form method="POST" action="{{ route('admin.penyewaan.mulai', $penyewaan) }}" onsubmit="return confirm('Mulai sewa dan ubah status kendaraan menjadi disewa?')">
                    @csrf
                    <button type="submit" class="btn">Mulai Sewa</button>
                </form>
                <form method="POST" action="{{ route('admin.penyewaan.batal', $penyewaan) }}" onsubmit="return confirm('Batalkan penyewaan ini?')">
                    @csrf
                    <button type="submit" class="btn btn-danger">Batalkan</button>
                </form>
            @endif

            @if($penyewaan->status === 'berlangsung')
                <a href="{{ route('admin.pengembalian.create', ['penyewaan_id' => $penyewaan->id]) }}" class="btn">Catat Pengembalian</a>
            @endif
            @endif
        </div>

        <h3 style="margin:24px 0 12px;">Pembayaran</h3>
        @if($penyewaan->pembayaran->isEmpty())
            <p class="hint">Belum ada pembayaran.</p>
        @else
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>Kode</th>
                            <th>Tanggal</th>
                            <th>Jumlah</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($penyewaan->pembayaran as $bayar)
                            <tr>
                                <td><a class="edit" href="{{ route('admin.pembayaran.show', $bayar) }}">{{ $bayar->kode_pembayaran }}</a></td>
                                <td>{{ $bayar->tanggal_pembayaran?->format('d/m/Y') }}</td>
                                <td>Rp {{ number_format($bayar->jumlah_bayar, 0, ',', '.') }}</td>
                                <td><span class="status {{ $bayar->status_pembayaran }}">{{ ucfirst($bayar->status_pembayaran) }}</span></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        <h3 style="margin:24px 0 12px;">Pengembalian</h3>
        @if($penyewaan->pengembalian)
            <p>
                <a class="edit" href="{{ route('admin.pengembalian.show', $penyewaan->pengembalian) }}">
                    {{ $penyewaan->pengembalian->kode_pengembalian }}
                </a>
                — {{ $penyewaan->pengembalian->tanggal_pengembalian?->format('d/m/Y H:i') }}
            </p>
        @else
            <p class="hint">Belum ada pengembalian.</p>
        @endif
    </section>
@endsection
