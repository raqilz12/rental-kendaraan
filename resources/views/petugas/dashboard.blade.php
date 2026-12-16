@extends('layouts.admin')

@section('title', 'Dashboard Petugas | RENTALKU')
@section('heading', 'Dashboard Petugas')
@section('menu', 'dashboard')

@section('content')
    <style>
        .petugas-badge { display:inline-block; background:#dbeafe; color:#1e40af; padding:4px 12px; border-radius:20px; font-size:12px; font-weight:700; margin-bottom:10px; }
        .petugas-akses { display:flex; flex-wrap:wrap; gap:10px; margin-bottom:22px; }
        .petugas-akses a { background:white; color:#1e40af; border:1px solid #bfdbfe; padding:10px 16px; border-radius:10px; text-decoration:none; font-weight:600; font-size:14px; }
        .petugas-akses a:hover { background:#eff6ff; }
        .petugas-peringatan { background:#fef2f2; border:1px solid #fecaca; color:#991b1b; padding:16px 20px; border-radius:12px; margin-bottom:22px; }
        .petugas-peringatan a { color:#991b1b; font-weight:700; }
        .petugas-tugas { margin-bottom:26px; }
        .petugas-tugas h4 { margin:18px 0 10px; color:#1e293b; }
        .petugas-tombol { display:flex; flex-wrap:wrap; gap:6px; }
        .petugas-tombol a { font-size:12px; padding:6px 10px; }
        .petugas-unit { display:grid; grid-template-columns:repeat(auto-fill,minmax(220px,1fr)); gap:16px; }
        .petugas-unit-kartu { background:white; border-radius:12px; box-shadow:0 3px 12px rgba(0,0,0,.04); overflow:hidden; }
        .petugas-unit-kartu img { width:100%; height:130px; object-fit:cover; display:block; }
        .petugas-unit-isi { padding:14px 16px; }
        .petugas-unit-isi h4 { margin:0 0 6px; color:#1e293b; }
        .petugas-unit-isi p { margin:0 0 8px; color:#64748b; font-size:13px; }
        .petugas-harga { color:#1e40af; font-weight:700; }
    </style>

    <section class="welcome">
        <span class="petugas-badge">Petugas Operasional</span>
        <h2>Halo, {{ Auth::user()->name }}!</h2>
        <p>{{ $tanggalTampil }} — berikut tugas lapanganmu hari ini: cek unit, serah terima, dokumentasi kondisi, dan pengembalian.</p>
    </section>

    <section class="stats">
        <div class="stat">
            <p>Unit Tersedia</p>
            <h2>{{ $stats['unit_tersedia'] }}</h2>
        </div>
        <div class="stat">
            <p>Unit Disewa</p>
            <h2>{{ $stats['unit_disewa'] }}</h2>
        </div>
        <div class="stat">
            <p>Unit Perawatan</p>
            <h2>{{ $stats['unit_perawatan'] }}</h2>
        </div>
        <div class="stat">
            <p>Penyewaan Berlangsung</p>
            <h2>{{ $stats['penyewaan_berlangsung'] }}</h2>
        </div>
    </section>

    <nav class="petugas-akses">
        <a href="{{ route('admin.kendaraan.index') }}">Data Kendaraan</a>
        <a href="{{ route('admin.pelanggan.index') }}">Data Pelanggan</a>
        <a href="{{ route('admin.penyewaan.index') }}">Penyewaan</a>
        <a href="{{ route('admin.pengembalian.index') }}">Pengembalian</a>
        <a href="{{ route('admin.peta.index') }}">Peta Pelacakan</a>
        <a href="{{ route('admin.notifikasi-whatsapp.index') }}">Notifikasi WhatsApp</a>
    </nav>

    @if($penyewaanTerlambat->isNotEmpty() || $diLuarGeofence->isNotEmpty() || $notifikasiMenunggu > 0)
        <section class="petugas-peringatan">
            <strong>Perlu perhatian:</strong>
            @if($penyewaanTerlambat->isNotEmpty())
                {{ $penyewaanTerlambat->count() }} penyewaan terlambat dikembalikan
                ({{ $penyewaanTerlambat->map(fn ($p) => $p->kode_penyewaan.' terlambat '.$p->hariTerlambat().' hari, estimasi denda Rp '.number_format($p->estimasiDendaKeterlambatan(), 0, ',', '.'))->implode('; ') }}) —
                <a href="{{ route('admin.pengembalian.index') }}">lihat daftar belum kembali</a>.
            @endif
            @if($diLuarGeofence->isNotEmpty())
                {{ $diLuarGeofence->count() }} kendaraan di luar area geofence
                ({{ $diLuarGeofence->map(fn ($p) => $p->kendaraan->nama_kendaraan ?? $p->kode_penyewaan)->implode(', ') }}) —
                <a href="{{ route('admin.peta.index') }}">lihat peta pelacakan</a>.
            @endif
            @if($notifikasiMenunggu > 0)
                {{ $notifikasiMenunggu }} notifikasi WhatsApp menunggu dikirim —
                <a href="{{ route('admin.notifikasi-whatsapp.index') }}">buka notifikasi</a>.
            @endif
        </section>
    @endif

    <section class="content petugas-tugas">
        <h3>Tugas Hari Ini</h3>

        <h4>Serah Terima Hari Ini ({{ $mulaiHariIni->count() }})</h4>
        @if($mulaiHariIni->isEmpty())
            <div class="empty">Tidak ada penyewaan yang mulai hari ini.</div>
        @else
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr><th>Kode</th><th>Pelanggan</th><th>Kendaraan</th><th>Aksi</th></tr>
                    </thead>
                    <tbody>
                        @foreach($mulaiHariIni as $item)
                            <tr>
                                <td><a href="{{ route('admin.penyewaan.show', $item) }}" class="edit">{{ $item->kode_penyewaan }}</a></td>
                                <td>{{ $item->pelanggan->nama_lengkap ?? '-' }}</td>
                                <td>{{ $item->kendaraan->nama_kendaraan ?? '-' }}</td>
                                <td>
                                    <div class="petugas-tombol">
                                        @if($item->dokumentasiKendaraan->firstWhere('jenis', 'sebelum'))
                                            <a href="{{ route('admin.penyewaan.dokumentasi.index', $item) }}" class="btn btn-muted">Dokumentasi Sebelum ✓</a>
                                        @else
                                            <a href="{{ route('admin.penyewaan.dokumentasi.create', [$item, 'jenis' => 'sebelum']) }}" class="btn">Dokumentasi Sebelum</a>
                                        @endif
                                        @if(in_array($item->id, $checklistSebelumAda, true))
                                            <a href="{{ route('admin.penyewaan.checklist.index', $item) }}" class="btn btn-muted">Checklist Sebelum ✓</a>
                                        @else
                                            <a href="{{ route('admin.penyewaan.checklist.create', [$item, 'jenis' => 'sebelum']) }}" class="btn">Checklist Sebelum</a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        <h4>Pengembalian Hari Ini &amp; Terlambat ({{ $kembaliHariIni->count() }})</h4>
        @if($kembaliHariIni->isEmpty())
            <div class="empty">Tidak ada pengembalian yang jatuh tempo hari ini.</div>
        @else
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr><th>Kode</th><th>Pelanggan</th><th>Kendaraan</th><th>Rencana Kembali</th><th>Aksi</th></tr>
                    </thead>
                    <tbody>
                        @foreach($kembaliHariIni as $item)
                            <tr>
                                <td><a href="{{ route('admin.penyewaan.show', $item) }}" class="edit">{{ $item->kode_penyewaan }}</a></td>
                                <td>{{ $item->pelanggan->nama_lengkap ?? '-' }}</td>
                                <td>{{ $item->kendaraan->nama_kendaraan ?? '-' }}</td>
                                <td>
                                    {{ $item->tanggal_rencana_kembali?->format('d/m/Y') }}
                                    @if($item->apakahTerlambat())
                                        <span class="status ditolak">Terlambat {{ $item->hariTerlambat() }} hari</span>
                                        <br>Estimasi denda Rp {{ number_format($item->estimasiDendaKeterlambatan(), 0, ',', '.') }}
                                    @endif
                                </td>
                                <td>
                                    <div class="petugas-tombol">
                                        <a href="{{ route('admin.pengembalian.create', ['penyewaan_id' => $item->id]) }}" class="btn">Proses Pengembalian</a>
                                        @if($item->dokumentasiKendaraan->firstWhere('jenis', 'sesudah'))
                                            <a href="{{ route('admin.penyewaan.dokumentasi.index', $item) }}" class="btn btn-muted">Dokumentasi Sesudah ✓</a>
                                        @else
                                            <a href="{{ route('admin.penyewaan.dokumentasi.create', [$item, 'jenis' => 'sesudah']) }}" class="btn">Dokumentasi Sesudah</a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        <h4>Menunggu Konfirmasi ({{ $jumlahMenungguKonfirmasi }})</h4>
        @if($menungguKonfirmasi->isEmpty())
            <div class="empty">Tidak ada pemesanan yang menunggu konfirmasi.</div>
        @else
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr><th>Kode</th><th>Pelanggan</th><th>Kendaraan</th><th>Mulai</th><th>Aksi</th></tr>
                    </thead>
                    <tbody>
                        @foreach($menungguKonfirmasi as $item)
                            <tr>
                                <td>{{ $item->kode_penyewaan }}</td>
                                <td>{{ $item->pelanggan->nama_lengkap ?? '-' }}</td>
                                <td>{{ $item->kendaraan->nama_kendaraan ?? '-' }}</td>
                                <td>{{ $item->tanggal_sewa?->format('d/m/Y') }}</td>
                                <td><a href="{{ route('admin.penyewaan.show', $item) }}" class="btn">Periksa &amp; Konfirmasi</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    <section class="content petugas-tugas">
        <h3 style="margin-bottom:16px;">Dokumentasi Belum Lengkap</h3>
        @if($dokumentasiBelumLengkap->isEmpty())
            <div class="empty">Dokumentasi kondisi before/after semua penyewaan sudah lengkap.</div>
        @else
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr><th>Kode</th><th>Pelanggan</th><th>Kendaraan</th><th>Status</th><th>Yang Belum</th><th>Aksi</th></tr>
                    </thead>
                    <tbody>
                        @foreach($dokumentasiBelumLengkap as $item)
                            @php
                                $punyaSebelum = (bool) $item->dokumentasiKendaraan->firstWhere('jenis', 'sebelum');
                                $punyaSesudah = (bool) $item->dokumentasiKendaraan->firstWhere('jenis', 'sesudah');
                                $perluSebelum = in_array($item->status, ['dikonfirmasi', 'berlangsung'], true) && ! $punyaSebelum;
                                $perluSesudah = in_array($item->status, ['berlangsung', 'selesai'], true) && ! $punyaSesudah;
                            @endphp
                            <tr>
                                <td><a href="{{ route('admin.penyewaan.show', $item) }}" class="edit">{{ $item->kode_penyewaan }}</a></td>
                                <td>{{ $item->pelanggan->nama_lengkap ?? '-' }}</td>
                                <td>{{ $item->kendaraan->nama_kendaraan ?? '-' }}</td>
                                <td><span class="status {{ $item->status }}">{{ ucfirst($item->status) }}</span></td>
                                <td>
                                    @if($perluSebelum)<span class="status menunggu">Sebelum</span>@endif
                                    @if($perluSesudah)<span class="status menunggu">Sesudah</span>@endif
                                </td>
                                <td>
                                    <div class="petugas-tombol">
                                        @if($perluSebelum)
                                            <a href="{{ route('admin.penyewaan.dokumentasi.create', [$item, 'jenis' => 'sebelum']) }}" class="btn">Foto Sebelum</a>
                                        @endif
                                        @if($perluSesudah)
                                            <a href="{{ route('admin.penyewaan.dokumentasi.create', [$item, 'jenis' => 'sesudah']) }}" class="btn">Foto Sesudah</a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    <section class="petugas-tugas">
        <h3 style="margin-bottom:16px;">Unit Tersedia</h3>
        @if($unitTersedia->isEmpty())
            <div class="empty">Tidak ada unit yang tersedia saat ini.</div>
        @else
            <div class="petugas-unit">
                @foreach($unitTersedia as $kendaraan)
                    <article class="petugas-unit-kartu">
                        @if($kendaraan->foto)
                            <img src="{{ asset('storage/' . $kendaraan->foto) }}" alt="{{ $kendaraan->nama_kendaraan }}">
                        @endif
                        <div class="petugas-unit-isi">
                            <h4>{{ $kendaraan->nama_kendaraan }}</h4>
                            <p>
                                {{ $kendaraan->jenis_kendaraan ?? '-' }}
                                @if($kendaraan->transmisi) · {{ ucfirst($kendaraan->transmisi) }} @endif
                                @if($kendaraan->kapasitas_penumpang) · {{ $kendaraan->kapasitas_penumpang }} penumpang @endif
                            </p>
                            <p class="petugas-harga">Rp {{ number_format($kendaraan->harga_sewa_harian, 0, ',', '.') }}/hari</p>
                            <a href="{{ route('admin.kendaraan.show', $kendaraan) }}" class="btn btn-muted">Lihat Detail</a>
                        </div>
                    </article>
                @endforeach
            </div>
            @if($stats['unit_tersedia'] > $unitTersedia->count())
                <p style="margin-top:14px;">
                    Menampilkan {{ $unitTersedia->count() }} dari {{ $stats['unit_tersedia'] }} unit tersedia —
                    <a href="{{ route('admin.kendaraan.index') }}">lihat semua data kendaraan</a>.
                </p>
            @endif
        @endif
    </section>
@endsection
