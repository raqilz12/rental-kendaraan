@extends('layouts.admin')

@section('title', 'Detail Pembayaran | RENTALKU')
@section('heading', 'Detail Pembayaran')
@section('menu', 'pembayaran')

@section('content')
    <section class="content">
        <div class="header">
            <h3>{{ $pembayaran->kode_pembayaran }}</h3>
            <div class="action">
                @if(auth()->user()->role === 'petugas' && in_array($pembayaran->status_pembayaran, ['menunggu', 'menunggu_verifikasi'], true))
                    <a href="{{ route('admin.pembayaran.edit', $pembayaran) }}" class="btn">Edit</a>
                @endif
                <a href="{{ route('admin.pembayaran.index') }}" class="btn btn-muted">Kembali</a>
            </div>
        </div>

        @php($berkasAda = $pembayaran->bukti_pembayaran && (\Illuminate\Support\Facades\Storage::disk('privat')->exists($pembayaran->bukti_pembayaran) || \Illuminate\Support\Facades\Storage::disk('public')->exists($pembayaran->bukti_pembayaran)))

        @if($berkasAda && ! str_ends_with(strtolower($pembayaran->bukti_pembayaran), '.pdf'))
            <img class="preview" src="{{ route('admin.pembayaran.bukti', $pembayaran) }}" alt="Bukti {{ $pembayaran->kode_pembayaran }}" style="max-width:320px;margin-bottom:18px;">
        @endif

        <dl class="detail-grid">
            <dt>Status</dt>
            <dd><span class="status {{ $pembayaran->status_pembayaran }}">{{ ['menunggu' => 'Menunggu', 'menunggu_verifikasi' => 'Menunggu Verifikasi', 'berhasil' => 'Berhasil', 'ditolak' => 'Ditolak'][$pembayaran->status_pembayaran] ?? ucfirst($pembayaran->status_pembayaran) }}</span></dd>
            <dt>Penyewaan</dt>
            <dd>
                @if($pembayaran->penyewaan)
                    <a href="{{ route('admin.penyewaan.show', $pembayaran->penyewaan) }}" class="edit">{{ $pembayaran->penyewaan->kode_penyewaan }}</a>
                @else
                    -
                @endif
            </dd>
            <dt>Pelanggan</dt>
            <dd>{{ $pembayaran->penyewaan->pelanggan->nama_lengkap ?? '-' }}</dd>
            <dt>Kendaraan</dt>
            <dd>{{ $pembayaran->penyewaan->kendaraan->nama_kendaraan ?? '-' }}</dd>
            <dt>Tanggal</dt>
            <dd>{{ $pembayaran->tanggal_pembayaran?->format('d/m/Y H:i') }}</dd>
            <dt>Jumlah</dt>
            <dd>Rp {{ number_format($pembayaran->jumlah_bayar, 0, ',', '.') }}</dd>
            <dt>Metode</dt>
            <dd>{{ $pembayaran->metode_pembayaran === 'e_wallet' ? 'E-Wallet' : ucfirst($pembayaran->metode_pembayaran) }}</dd>
            <dt>Total Tagihan</dt>
            <dd>Rp {{ number_format($pembayaran->penyewaan->total_biaya ?? 0, 0, ',', '.') }}</dd>
            <dt>Sisa Dapat Dicatat</dt>
            <dd>Rp {{ number_format($sisa, 0, ',', '.') }}</dd>
            <dt>Bukti</dt>
            <dd>
                @if($berkasAda)
                    <a href="{{ route('admin.pembayaran.bukti', $pembayaran) }}" class="edit" target="_blank" rel="noopener">Lihat berkas</a>
                @else
                    Tidak ada bukti
                @endif
            </dd>
            <dt>Catatan</dt>
            <dd>{{ $pembayaran->catatan ?: '-' }}</dd>
        </dl>

        @if(auth()->user()->role === 'admin' && in_array($pembayaran->status_pembayaran, ['menunggu', 'menunggu_verifikasi'], true))
            <div class="actions">
                <form method="POST" action="{{ route('admin.pembayaran.verifikasi', $pembayaran) }}" onsubmit="return confirm('Verifikasi pembayaran ini sebagai berhasil?')">
                    @csrf
                    <button type="submit" class="btn">Verifikasi Berhasil</button>
                </form>
                <form method="POST" action="{{ route('admin.pembayaran.tolak', $pembayaran) }}" onsubmit="return confirm('Tolak pembayaran ini?')">
                    @csrf
                    <input type="text" name="catatan" placeholder="Alasan penolakan" style="padding:11px 12px;border:1px solid #cbd5e1;border-radius:8px;">
                    <button type="submit" class="btn btn-danger">Tolak</button>
                </form>
            </div>
            <p class="hint" style="margin-top:12px;">Mengunggah bukti hanya mengubah status menjadi Menunggu Verifikasi. Periksa transaksi di aplikasi merchant sebelum memverifikasi sebagai berhasil.</p>
        @endif
    </section>
@endsection
