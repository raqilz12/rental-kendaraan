@extends('layouts.admin')

@section('title', 'Laporan | RENTALKU')
@section('heading', 'Laporan Admin')
@section('menu', 'laporan')

@push('styles')
<style>
    .laporan-filter { display: flex; flex-wrap: wrap; gap: 10px; align-items: end; margin-bottom: 18px; }
    .laporan-filter .field { min-width: 170px; }
    .laporan-ekspor { display: flex; flex-wrap: wrap; gap: 10px; margin-bottom: 22px; }
    .laporan-judul { margin: 26px 0 14px; font-size: 17px; }
    .laporan-judul:first-of-type { margin-top: 0; }
    @media (max-width: 768px) {
        .laporan-filter .field { min-width: 100%; }
    }
</style>
@endpush

@section('content')
    @php
        $rupiah = fn ($nilai) => 'Rp '.number_format((float) $nilai, 0, ',', '.');
        $labelStatus = [
            'menunggu' => 'Menunggu',
            'dikonfirmasi' => 'Dikonfirmasi',
            'berlangsung' => 'Berlangsung',
            'selesai' => 'Selesai',
            'dibatalkan' => 'Dibatalkan',
        ];
        $labelMetode = [
            'tunai' => 'Tunai',
            'transfer' => 'Transfer',
            'e_wallet' => 'E-Wallet',
            'qris' => 'QRIS',
        ];
        $parameterFilter = array_filter([
            'tanggal_mulai' => $filter['tanggal_mulai'],
            'tanggal_selesai' => $filter['tanggal_selesai'],
            'status' => $filter['status'],
            'kendaraan_id' => $filter['kendaraan_id'],
        ], fn ($nilai) => $nilai !== null && $nilai !== '');
    @endphp

    <section class="content">
        <div class="header">
            <h3>Filter Periode</h3>
            <span class="status">{{ $filter['tanggal_mulai'] }} s.d. {{ $filter['tanggal_selesai'] }}</span>
        </div>

        <form method="GET" action="{{ route('admin.laporan.index') }}" class="laporan-filter">
            <div class="field">
                <label for="tanggal_mulai">Tanggal Mulai</label>
                <input type="date" id="tanggal_mulai" name="tanggal_mulai" value="{{ $filter['tanggal_mulai'] }}">
            </div>
            <div class="field">
                <label for="tanggal_selesai">Tanggal Selesai</label>
                <input type="date" id="tanggal_selesai" name="tanggal_selesai" value="{{ $filter['tanggal_selesai'] }}">
            </div>
            <div class="field">
                <label for="status">Status Penyewaan</label>
                <select id="status" name="status">
                    <option value="">Semua status</option>
                    @foreach($statusPenyewaan as $status)
                        <option value="{{ $status }}" @selected($filter['status'] === $status)>
                            {{ $labelStatus[$status] ?? $status }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="kendaraan_id">Kendaraan</label>
                <select id="kendaraan_id" name="kendaraan_id">
                    <option value="">Semua kendaraan</option>
                    @foreach($daftarKendaraan as $kendaraan)
                        <option value="{{ $kendaraan->id }}" @selected($filter['kendaraan_id'] === $kendaraan->id)>
                            {{ $kendaraan->nama_kendaraan }} ({{ $kendaraan->nomor_polisi }})
                        </option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="btn">Terapkan Filter</button>
            <a href="{{ route('admin.laporan.index') }}" class="btn btn-muted">Bulan Berjalan</a>
        </form>

        <p class="hint" style="margin-bottom:16px;">
            Periode dihitung dari tanggal sewa untuk penyewaan, tanggal pembayaran untuk
            pendapatan, tanggal pengembalian, waktu GPS untuk pelanggaran geofence, dan
            waktu dokumentasi. Pendapatan hanya berasal dari pembayaran berstatus berhasil.
            Total kendaraan adalah kondisi saat ini.
        </p>

        <div class="laporan-ekspor">
            <a class="btn btn-muted" href="{{ route('admin.laporan.ekspor', ['jenis' => 'penyewaan'] + $parameterFilter) }}">Ekspor CSV Penyewaan</a>
            <a class="btn btn-muted" href="{{ route('admin.laporan.ekspor', ['jenis' => 'pembayaran'] + $parameterFilter) }}">Ekspor CSV Pembayaran</a>
            <a class="btn btn-muted" href="{{ route('admin.laporan.ekspor', ['jenis' => 'pengembalian'] + $parameterFilter) }}">Ekspor CSV Pengembalian</a>
            <a class="btn btn-muted" href="{{ route('admin.laporan.ekspor', ['jenis' => 'geofence'] + $parameterFilter) }}">Ekspor CSV Geofence</a>
            <a class="btn btn-muted" href="{{ route('admin.laporan.ekspor', ['jenis' => 'dokumentasi'] + $parameterFilter) }}">Ekspor CSV Dokumentasi</a>
        </div>

        <h3 class="laporan-judul">Ringkasan Periode</h3>
        <div class="stats">
            <div class="stat">
                <p>Total Pendapatan (berhasil)</p>
                <h2>{{ $rupiah($ringkasan['pendapatan']) }}</h2>
            </div>
            <div class="stat">
                <p>Nilai Penyewaan Periode</p>
                <h2>{{ $rupiah($ringkasan['nilai_penyewaan']) }}</h2>
            </div>
            <div class="stat">
                <p>Total Penyewaan Periode</p>
                <h2>{{ number_format($ringkasan['total_penyewaan']) }}</h2>
            </div>
            <div class="stat">
                <p>Total Denda Keterlambatan</p>
                <h2>{{ $rupiah($ringkasan['total_denda']) }}</h2>
            </div>
            <div class="stat">
                <p>Pembayaran Berhasil</p>
                <h2>{{ number_format($ringkasan['pembayaran_berhasil']) }}</h2>
            </div>
            <div class="stat">
                <p>Pembayaran Menunggu</p>
                <h2>{{ number_format($ringkasan['pembayaran_menunggu']) }}</h2>
            </div>
            <div class="stat">
                <p>Pembayaran Menunggu Verifikasi</p>
                <h2>{{ number_format($ringkasan['pembayaran_menunggu_verifikasi']) }}</h2>
            </div>
            <div class="stat">
                <p>Pembayaran Ditolak</p>
                <h2>{{ number_format($ringkasan['pembayaran_ditolak']) }}</h2>
            </div>
            <div class="stat">
                <p>Pengembalian Periode</p>
                <h2>{{ number_format($ringkasan['total_pengembalian']) }}</h2>
            </div>
            <div class="stat">
                <p>Titik GPS di Luar Area</p>
                <h2>{{ number_format($ringkasan['titik_di_luar_area']) }}</h2>
            </div>
            <div class="stat">
                <p>Kendaraan Pernah Keluar Area</p>
                <h2>{{ number_format($ringkasan['kendaraan_pernah_keluar']) }}</h2>
            </div>
            <div class="stat">
                <p>Dokumentasi Sebelum / Sesudah</p>
                <h2>{{ number_format($ringkasan['dokumentasi_sebelum']) }} / {{ number_format($ringkasan['dokumentasi_sesudah']) }}</h2>
            </div>
            <div class="stat">
                <p>Pelanggan Baru Periode</p>
                <h2>{{ number_format($ringkasan['pelanggan_baru']) }}</h2>
            </div>
        </div>

        <div class="grid">
            <div>
                <h3 class="laporan-judul">Pendapatan per Metode</h3>
                <div class="table-responsive">
                    <table style="min-width:0;">
                        <thead>
                            <tr><th>Metode</th><th>Pendapatan</th></tr>
                        </thead>
                        <tbody>
                            @foreach($ringkasan['pendapatan_per_metode'] as $metode => $nilai)
                                <tr>
                                    <td>{{ $labelMetode[$metode] ?? $metode }}</td>
                                    <td>{{ $rupiah($nilai) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
            <div>
                <h3 class="laporan-judul">Penyewaan per Status</h3>
                <div class="table-responsive">
                    <table style="min-width:0;">
                        <thead>
                            <tr><th>Status</th><th>Jumlah</th></tr>
                        </thead>
                        <tbody>
                            @foreach($ringkasan['penyewaan_per_status'] as $status => $jumlah)
                                <tr>
                                    <td><span class="status {{ $status }}">{{ $labelStatus[$status] ?? $status }}</span></td>
                                    <td>{{ number_format($jumlah) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
            <div>
                <h3 class="laporan-judul">Kendaraan Saat Ini</h3>
                <div class="table-responsive">
                    <table style="min-width:0;">
                        <thead>
                            <tr><th>Status Kendaraan</th><th>Jumlah</th></tr>
                        </thead>
                        <tbody>
                            <tr><td>Total kendaraan</td><td>{{ number_format($ringkasan['total_kendaraan']) }}</td></tr>
                            <tr><td><span class="status tersedia">Tersedia</span></td><td>{{ number_format($ringkasan['kendaraan_per_status']['tersedia']) }}</td></tr>
                            <tr><td><span class="status disewa">Disewa</span></td><td>{{ number_format($ringkasan['kendaraan_per_status']['disewa']) }}</td></tr>
                            <tr><td><span class="status perawatan">Perawatan</span></td><td>{{ number_format($ringkasan['kendaraan_per_status']['perawatan']) }}</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
            <div>
                <h3 class="laporan-judul">Pelanggan &amp; Biaya Lain</h3>
                <div class="table-responsive">
                    <table style="min-width:0;">
                        <thead>
                            <tr><th>Keterangan</th><th>Nilai</th></tr>
                        </thead>
                        <tbody>
                            <tr><td>Total pelanggan</td><td>{{ number_format($ringkasan['total_pelanggan']) }}</td></tr>
                            <tr><td>Pelanggan baru periode</td><td>{{ number_format($ringkasan['pelanggan_baru']) }}</td></tr>
                            <tr><td>Total denda keterlambatan</td><td>{{ $rupiah($ringkasan['total_denda']) }}</td></tr>
                            <tr><td>Total biaya kerusakan</td><td>{{ $rupiah($ringkasan['total_biaya_kerusakan']) }}</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <h3 class="laporan-judul">Penyewaan Periode (10 terbaru)</h3>
        @if($detailPenyewaan->isEmpty())
            <div class="empty">Tidak ada penyewaan pada periode dan filter ini.</div>
        @else
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>Kode</th><th>Pelanggan</th><th>Kendaraan</th>
                            <th>Tanggal Sewa</th><th>Rencana Kembali</th>
                            <th>Status</th><th>Total Biaya</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($detailPenyewaan as $penyewaan)
                            <tr>
                                <td>{{ $penyewaan->kode_penyewaan }}</td>
                                <td>{{ $penyewaan->pelanggan?->nama_lengkap ?? '-' }}</td>
                                <td>{{ $penyewaan->kendaraan?->nama_kendaraan ?? '-' }}<br><small>{{ $penyewaan->kendaraan?->nomor_polisi }}</small></td>
                                <td>{{ $penyewaan->tanggal_sewa?->format('d/m/Y') }}</td>
                                <td>{{ $penyewaan->tanggal_rencana_kembali?->format('d/m/Y') }}</td>
                                <td><span class="status {{ $penyewaan->status }}">{{ $labelStatus[$penyewaan->status] ?? $penyewaan->status }}</span></td>
                                <td>{{ $rupiah($penyewaan->total_biaya) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        <h3 class="laporan-judul">Pembayaran Periode (10 terbaru)</h3>
        @if($detailPembayaran->isEmpty())
            <div class="empty">Tidak ada pembayaran pada periode dan filter ini.</div>
        @else
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>Kode</th><th>Penyewaan</th><th>Pelanggan</th>
                            <th>Tanggal Pembayaran</th><th>Metode</th>
                            <th>Status</th><th>Jumlah</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($detailPembayaran as $pembayaran)
                            <tr>
                                <td>{{ $pembayaran->kode_pembayaran }}</td>
                                <td>{{ $pembayaran->penyewaan?->kode_penyewaan ?? '-' }}</td>
                                <td>{{ $pembayaran->penyewaan?->pelanggan?->nama_lengkap ?? '-' }}</td>
                                <td>{{ $pembayaran->tanggal_pembayaran?->format('d/m/Y H:i') }}</td>
                                <td>{{ $labelMetode[$pembayaran->metode_pembayaran] ?? $pembayaran->metode_pembayaran }}</td>
                                <td><span class="status {{ $pembayaran->status_pembayaran }}">{{ ['menunggu' => 'Menunggu', 'menunggu_verifikasi' => 'Menunggu Verifikasi', 'berhasil' => 'Berhasil', 'ditolak' => 'Ditolak'][$pembayaran->status_pembayaran] ?? ucfirst($pembayaran->status_pembayaran) }}</span></td>
                                <td>{{ $rupiah($pembayaran->jumlah_bayar) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        <h3 class="laporan-judul">Pengembalian Periode (10 terbaru)</h3>
        @if($detailPengembalian->isEmpty())
            <div class="empty">Tidak ada pengembalian pada periode dan filter ini.</div>
        @else
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>Kode</th><th>Penyewaan</th><th>Pelanggan</th>
                            <th>Kendaraan</th><th>Tanggal Pengembalian</th>
                            <th>Keterlambatan</th><th>Denda</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($detailPengembalian as $pengembalian)
                            <tr>
                                <td>{{ $pengembalian->kode_pengembalian }}</td>
                                <td>{{ $pengembalian->penyewaan?->kode_penyewaan ?? '-' }}</td>
                                <td>{{ $pengembalian->penyewaan?->pelanggan?->nama_lengkap ?? '-' }}</td>
                                <td>{{ $pengembalian->penyewaan?->kendaraan?->nama_kendaraan ?? '-' }}</td>
                                <td>{{ $pengembalian->tanggal_pengembalian?->format('d/m/Y H:i') }}</td>
                                <td>{{ number_format((int) $pengembalian->keterlambatan_hari) }} hari</td>
                                <td>{{ $rupiah($pengembalian->denda_keterlambatan) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        <h3 class="laporan-judul">Pelanggaran Geofence Terakhir (10 terbaru)</h3>
        @if($detailGeofence->isEmpty())
            <div class="empty">Tidak ada titik GPS di luar area pada periode dan filter ini.</div>
        @else
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>Waktu GPS</th><th>Kendaraan</th><th>Penyewaan</th>
                            <th>Pelanggan</th><th>Zona</th>
                            <th>Jarak dari Pusat</th><th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($detailGeofence as $titik)
                            <tr>
                                <td>{{ $titik->waktu_pelacakan?->format('d/m/Y H:i:s') }}</td>
                                <td>{{ $titik->kendaraan?->nama_kendaraan ?? '-' }}<br><small>{{ $titik->kendaraan?->nomor_polisi }}</small></td>
                                <td>{{ $titik->penyewaan?->kode_penyewaan ?? '-' }}</td>
                                <td>{{ $titik->penyewaan?->pelanggan?->nama_lengkap ?? '-' }}</td>
                                <td>{{ $titik->geofence?->nama ?? '-' }}</td>
                                <td>{{ $titik->jarak_dari_pusat_meter !== null ? number_format((float) $titik->jarak_dari_pusat_meter, 0, ',', '.').' meter' : '-' }}</td>
                                <td><span class="status di_luar">Di luar area</span></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        <p class="hint" style="margin-top:18px;">
            Tabel detail menampilkan 10 baris terbaru. Gunakan tombol ekspor CSV untuk
            data lengkap pada periode dan filter yang sama.
        </p>
    </section>
@endsection
