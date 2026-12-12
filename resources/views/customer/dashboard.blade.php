
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>RENTALKU | Rental Kendaraan</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="alternate icon" href="{{ asset('favicon.ico') }}">

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: Arial, Helvetica, sans-serif;
        }

        body {
            background: #f4f7fb;
            color: #1e293b;
        }

        /* NAVBAR */
        .navbar {
            width: 100%;
            background: #142b4a;
            color: white;
            padding: 18px 6%;
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: sticky;
            top: 0;
            z-index: 100;
            box-shadow: 0 3px 12px rgba(0,0,0,.08);
        }

        .logo {
            font-size: 25px;
            font-weight: bold;
            letter-spacing: .5px;
            white-space: nowrap;
        }

        .logo span {
            color: #60a5fa;
        }

        .nav-right {
            display: flex;
            align-items: center;
            gap: 22px;
        }

        .nav-link {
            color: #e2e8f0;
            text-decoration: none;
            font-size: 14px;
            font-weight: 600;
            transition: .2s;
        }

        .nav-link:hover,
        .nav-link.active {
            color: #60a5fa;
        }

        .user-info {
            font-size: 14px;
            color: #e2e8f0;
            white-space: nowrap;
        }

        .user-info strong {
            color: white;
        }

        .logout {
            background: #dc2626;
            color: white;
            padding: 10px 19px;
            border: none;
            border-radius: 7px;
            cursor: pointer;
            font-size: 13px;
            font-weight: bold;
            transition: .2s;
        }

        .logout:hover {
            background: #b91c1c;
        }

        /* CONTAINER */
        .container {
            max-width: 1250px;
            margin: auto;
            padding: 35px 30px;
        }

        /* HERO */
        .hero {
            background: linear-gradient(120deg, #1e40af, #3b82f6);
            color: white;
            padding: 48px;
            border-radius: 17px;
            margin-bottom: 28px;
            position: relative;
            overflow: hidden;
        }

        .hero::after {
            content: "🚘";
            position: absolute;
            right: 55px;
            bottom: 5px;
            font-size: 115px;
            opacity: .15;
        }

        .hero-content {
            position: relative;
            z-index: 1;
            max-width: 650px;
        }

        .hero-label {
            display: inline-block;
            background: rgba(255,255,255,.18);
            padding: 7px 13px;
            border-radius: 20px;
            font-size: 12px;
            margin-bottom: 17px;
        }

        .hero h1 {
            font-size: 32px;
            margin-bottom: 13px;
            line-height: 1.3;
        }

        .hero p {
            font-size: 15px;
            line-height: 1.7;
            color: #eff6ff;
        }

        /* SUMMARY */
        .summary {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 18px;
            margin-bottom: 28px;
        }

        .summary-card {
            background: white;
            padding: 22px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            gap: 16px;
            box-shadow: 0 3px 12px rgba(0,0,0,.04);
            border: 1px solid #edf0f5;
        }

        .summary-icon {
            width: 48px;
            height: 48px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #dbeafe;
            color: #1d4ed8;
            border-radius: 11px;
            font-size: 23px;
            flex-shrink: 0;
        }

        .summary-card p {
            color: #64748b;
            font-size: 13px;
            margin-bottom: 6px;
        }

        .summary-card h3 {
            font-size: 23px;
            color: #142b4a;
        }

        /* SECTION */
        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 22px;
            gap: 15px;
        }

        .section-header h2 {
            font-size: 24px;
            color: #142b4a;
            margin-bottom: 7px;
        }

        .section-header p {
            font-size: 14px;
            color: #64748b;
        }

        .vehicle-count {
            background: #dbeafe;
            color: #1d4ed8;
            padding: 9px 15px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: bold;
            white-space: nowrap;
        }

        /* VEHICLE GRID */
        .vehicles {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 23px;
            align-items: stretch;
        }

        .vehicle-card {
            background: white;
            border-radius: 14px;
            overflow: hidden;
            border: 1px solid #e8edf4;
            box-shadow: 0 4px 15px rgba(0,0,0,.05);
            transition: .25s ease;
            display: flex;
            flex-direction: column;
        }

        .vehicle-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 12px 25px rgba(0,0,0,.10);
        }

        .vehicle-image-wrapper {
            width: 100%;
            height: 205px;
            overflow: hidden;
            background: #e2e8f0;
            position: relative;
        }

        .vehicle-image {
            width: 100%;
            height: 100%;
            object-fit: cover;
            object-position: center;
            display: block;
            transition: transform .3s ease;
        }

        .vehicle-card:hover .vehicle-image {
            transform: scale(1.04);
        }

        .no-image {
            width: 100%;
            height: 205px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #e2e8f0;
            color: #64748b;
            font-size: 14px;
        }

        .availability {
            position: absolute;
            top: 13px;
            right: 13px;
            background: #dcfce7;
            color: #166534;
            padding: 7px 12px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: bold;
        }

        /* VEHICLE INFO */
        .vehicle-info {
            padding: 20px;
            display: flex;
            flex-direction: column;
            flex: 1;
        }

        .vehicle-category {
            color: #2563eb;
            font-size: 12px;
            font-weight: bold;
            margin-bottom: 8px;
            text-transform: uppercase;
            letter-spacing: .4px;
        }

        .vehicle-info h3 {
            font-size: 18px;
            color: #142b4a;
            margin-bottom: 13px;
            line-height: 1.4;
        }

        .vehicle-details {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 11px 8px;
            margin-bottom: 18px;
        }

        .detail-item {
            color: #64748b;
            font-size: 12px;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .detail-item strong {
            color: #334155;
            font-weight: 600;
        }

        .vehicle-description {
            font-size: 12px;
            color: #64748b;
            line-height: 1.6;
            margin-bottom: 15px;
        }

        .vehicle-bottom {
            margin-top: auto;
            padding-top: 15px;
            border-top: 1px solid #edf0f5;
        }

        .price-label {
            color: #64748b;
            font-size: 12px;
            margin-bottom: 5px;
        }

        .price {
            color: #1d4ed8;
            font-size: 22px;
            font-weight: bold;
        }

        .price small {
            color: #64748b;
            font-size: 12px;
            font-weight: normal;
        }

        /* TOMBOL PESAN */
        .btn-pesan {
            display: block;
            width: 100%;
            margin-top: 15px;
            padding: 12px;
            background: #2563eb;
            color: white;
            text-align: center;
            text-decoration: none;
            border-radius: 7px;
            font-size: 14px;
            font-weight: bold;
            transition: .2s;
        }

        .btn-pesan:hover {
            background: #1d4ed8;
        }

        /* EMPTY STATE */
        .empty {
            background: white;
            padding: 55px 20px;
            border-radius: 14px;
            text-align: center;
            border: 1px solid #e8edf4;
        }

        .empty-icon {
            font-size: 45px;
            margin-bottom: 15px;
        }

        .empty h3 {
            color: #142b4a;
            margin-bottom: 9px;
        }

        .empty p {
            color: #64748b;
            font-size: 14px;
        }

        /* FOOTER */
        footer {
            margin-top: 55px;
            background: #142b4a;
            color: #cbd5e1;
            text-align: center;
            padding: 25px 15px;
            font-size: 13px;
        }

        footer strong {
            color: white;
        }

        /* RESPONSIVE */
        @media (max-width: 950px) {
            .vehicles {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .summary {
                grid-template-columns: repeat(2, 1fr);
            }

            .nav-right {
                gap: 12px;
            }
        }

        @media (max-width: 700px) {
            .navbar {
                padding: 15px 18px;
                align-items: flex-start;
                gap: 15px;
                flex-direction: column;
            }

            .nav-right {
                width: 100%;
                flex-wrap: wrap;
                gap: 13px;
            }

            .user-info {
                display: none;
            }

            .container {
                padding: 22px 16px;
            }

            .hero {
                padding: 30px 23px;
            }

            .hero h1 {
                font-size: 25px;
            }

            .hero p {
                font-size: 13px;
            }

            .hero::after {
                right: 10px;
                font-size: 70px;
            }

            .summary {
                grid-template-columns: 1fr;
                gap: 12px;
            }

            .section-header {
                align-items: flex-start;
                flex-direction: column;
            }

            .vehicles {
                grid-template-columns: 1fr;
            }

            .vehicle-image-wrapper {
                height: 220px;
            }
        }

        .panel { background:white; border:1px solid #e8edf4; border-radius:14px; padding:24px; margin-bottom:28px; box-shadow:0 4px 15px rgba(0,0,0,.04); }
        .panel h2 { font-size:20px; color:#142b4a; margin-bottom:16px; }
        .grid-info { display:grid; grid-template-columns:repeat(2,1fr); gap:12px 24px; font-size:14px; }
        .grid-info dt { color:#64748b; }
        .grid-info dd { font-weight:600; color:#1e293b; }
        .badge { display:inline-block; padding:5px 11px; border-radius:20px; font-size:12px; font-weight:bold; background:#e2e8f0; color:#334155; }
        .badge.tersedia,.badge.selesai,.badge.lunas { background:#dcfce7; color:#166534; }
        .badge.disewa,.badge.berlangsung,.badge.dikonfirmasi { background:#dbeafe; color:#1e40af; }
        .badge.menunggu { background:#fef3c7; color:#92400e; }
        .badge.dibatalkan { background:#fee2e2; color:#991b1b; }
        .availability.disewa { background:#dbeafe; color:#1e40af; }
        .btn-detail { display:block; width:100%; margin-top:10px; padding:11px; background:white; color:#2563eb; border:1px solid #2563eb; text-align:center; text-decoration:none; border-radius:7px; font-size:14px; font-weight:bold; }
        .btn-detail:hover { background:#eff6ff; }
        .table-wrap { overflow-x:auto; }
        table.riwayat { width:100%; border-collapse:collapse; font-size:14px; min-width:640px; }
        table.riwayat th, table.riwayat td { padding:11px 10px; border-bottom:1px solid #e2e8f0; text-align:left; }
        table.riwayat th { color:#475569; background:#f8fafc; }
        .peringatan { background:#fffbeb; border:1px solid #fde68a; color:#92400e; border-radius:10px; padding:14px 16px; font-size:14px; line-height:1.6; }
        .catatan-kecil { color:#64748b; font-size:13px; line-height:1.6; margin-top:10px; }
        @media (max-width:700px){ .grid-info{grid-template-columns:1fr;} }
    </style>
</head>

<body>

    <!-- NAVBAR -->
    <nav class="navbar">

        <div class="logo">
            RENTAL<span>KU</span>
        </div>

        <div class="nav-right">

            <a href="{{ route('customer.dashboard') }}"
               class="nav-link active">
                Dashboard
            </a>

            <a href="{{ route('customer.penyewaan.riwayat') }}"
               class="nav-link">
                Riwayat Penyewaan
            </a>

            <div class="user-info">
                Halo, <strong>{{ Auth::user()->name }}</strong>
            </div>

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="logout">
                    Keluar
                </button>
            </form>

        </div>

    </nav>

    <main class="container">

        <!-- HERO -->
        <section class="hero">

            <div class="hero-content">

                <span class="hero-label">
                    🚘 RENTALKU - Rental Kendaraan
                </span>

                <h1>
                    Temukan Kendaraan Impianmu!
                </h1>

                <p>
                    Selamat datang di RENTALKU.
                    Pilih kendaraan yang sesuai dengan kebutuhan
                    perjalananmu dengan proses penyewaan yang mudah,
                    nyaman, dan praktis.
                </p>

            </div>

        </section>

        @if(session('success'))
            <p class="peringatan" style="background:#dcfce7;border-color:#86efac;color:#166534;margin-bottom:20px;">{{ session('success') }}</p>
        @endif
        @if(session('error'))
            <p class="peringatan" style="background:#fee2e2;border-color:#fca5a5;color:#991b1b;margin-bottom:20px;">{{ session('error') }}</p>
        @endif

        <!-- RINGKASAN PENYEWAAN SAYA -->
        <section class="summary">
            <div class="summary-card"><div class="summary-icon">⏳</div><div><p>Menunggu Konfirmasi</p><h3>{{ $ringkasan['menunggu'] }}</h3></div></div>
            <div class="summary-card"><div class="summary-icon">✅</div><div><p>Dikonfirmasi</p><h3>{{ $ringkasan['dikonfirmasi'] }}</h3></div></div>
            <div class="summary-card"><div class="summary-icon">🚗</div><div><p>Sedang Berlangsung</p><h3>{{ $ringkasan['berlangsung'] }}</h3></div></div>
            <div class="summary-card"><div class="summary-icon">🏁</div><div><p>Selesai</p><h3>{{ $ringkasan['selesai'] }}</h3></div></div>
        </section>

        <!-- INFO AKUN -->
        <section class="panel">
            <h2>Informasi Akun</h2>
            <dl class="grid-info">
                <div><dt>Nama akun</dt><dd>{{ $user->name }}</dd></div>
                <div><dt>Email akun</dt><dd>{{ $user->email }}</dd></div>
                @if($pelanggan)
                    <div><dt>Nama pelanggan</dt><dd>{{ $pelanggan->nama_lengkap }}</dd></div>
                    <div><dt>Kode pelanggan</dt><dd>{{ $pelanggan->kode_pelanggan }}</dd></div>
                    <div><dt>Nomor HP</dt><dd>{{ $pelanggan->nomor_hp ?? '-' }}</dd></div>
                    <div><dt>Status pelanggan</dt><dd>{{ ucfirst($pelanggan->status) }}</dd></div>
                @endif
            </dl>
            @unless($pelanggan)
                <p class="peringatan" style="margin-top:16px;">Profil pelanggan belum terhubung ke akun ini, sehingga data penyewaan belum dapat ditampilkan dan pemesanan belum dapat dilakukan. Silakan hubungi petugas RENTALKU untuk melengkapi profil pelanggan.</p>
            @endunless
        </section>

        @if($pelanggan)
        <!-- PENYEWAAN AKTIF / TERDEKAT -->
        <section class="panel">
            <h2>Penyewaan Aktif / Terdekat</h2>
            @if($penyewaanAktif)
                <dl class="grid-info">
                    <div><dt>Kode penyewaan</dt><dd>{{ $penyewaanAktif->kode_penyewaan }}</dd></div>
                    <div><dt>Kendaraan</dt><dd>{{ $penyewaanAktif->kendaraan->nama_kendaraan }} ({{ $penyewaanAktif->kendaraan->merek }})</dd></div>
                    <div><dt>Tanggal sewa</dt><dd>{{ $penyewaanAktif->tanggal_sewa->format('d/m/Y') }} s.d. {{ $penyewaanAktif->tanggal_rencana_kembali->format('d/m/Y') }}</dd></div>
                    <div><dt>Status penyewaan</dt><dd><span class="badge {{ $penyewaanAktif->status }}">{{ ucfirst($penyewaanAktif->status) }}</span></dd></div>
                    <div><dt>Total biaya</dt><dd>Rp {{ number_format($penyewaanAktif->total_biaya, 0, ',', '.') }}</dd></div>
                    <div><dt>Sudah dibayar (berhasil)</dt><dd>Rp {{ number_format($penyewaanAktif->terbayar, 0, ',', '.') }}</dd></div>
                    <div><dt>Sisa tagihan</dt><dd>Rp {{ number_format($penyewaanAktif->sisa_tagihan, 0, ',', '.') }}</dd></div>
                    <div><dt>Status pembayaran</dt><dd>{{ $penyewaanAktif->status_pembayaran_ringkas }}</dd></div>
                </dl>
                @if($penyewaanAktif->sisa_tagihan > 0)
                    <a href="{{ route('customer.penyewaan.riwayat') }}" class="btn-pesan" style="max-width:340px;">Bayar / Unggah Bukti Pembayaran</a>
                    <p class="catatan-kecil">Pembayaran QRIS diverifikasi manual oleh admin; mengunggah bukti belum berarti pembayaran berhasil.</p>
                @endif
                @if($penyewaanAktif->status === 'berlangsung')
                    <p class="catatan-kecil">
                        GPS terakhir:
                        @if($gpsTerakhir)
                            {{ $gpsTerakhir->waktu_pelacakan->format('d/m/Y H:i') }}
                            ({{ $gpsTerakhir->latitude }}, {{ $gpsTerakhir->longitude }})
                            @if($gpsTerakhir->status_geofence === 'di_dalam')
                                — <strong>Di dalam area</strong>{{ $gpsTerakhir->geofence ? ' '.$gpsTerakhir->geofence->nama : '' }}
                            @elseif($gpsTerakhir->status_geofence === 'di_luar')
                                — <strong>Di luar area</strong>{{ $gpsTerakhir->geofence ? ' '.$gpsTerakhir->geofence->nama : '' }}
                            @else
                                — status geofence belum dievaluasi
                            @endif
                        @else
                            belum ada data GPS terkirim untuk penyewaan ini.
                        @endif
                        Lokasi berasal dari GPS smartphone Anda selama penyewaan berlangsung.
                    </p>
                @endif
            @else
                <p class="catatan-kecil">Belum ada penyewaan aktif atau terdekat. Silakan pilih kendaraan pada katalog di bawah.</p>
            @endif
        </section>

        <!-- PENGEMBALIAN TERAKHIR + RIWAYAT SINGKAT -->
        <section class="panel">
            <h2>Pengembalian Terakhir</h2>
            @if($pengembalianTerakhir)
                <dl class="grid-info">
                    <div><dt>Kendaraan</dt><dd>{{ $pengembalianTerakhir->penyewaan->kendaraan->nama_kendaraan }}</dd></div>
                    <div><dt>Tanggal pengembalian</dt><dd>{{ $pengembalianTerakhir->tanggal_pengembalian->format('d/m/Y H:i') }}</dd></div>
                    <div><dt>Keterlambatan</dt><dd>{{ $pengembalianTerakhir->keterlambatan_hari }} hari</dd></div>
                    <div><dt>Denda keterlambatan</dt><dd>Rp {{ number_format($pengembalianTerakhir->denda_keterlambatan, 0, ',', '.') }}</dd></div>
                    <div><dt>Biaya kerusakan</dt><dd>Rp {{ number_format($pengembalianTerakhir->biaya_kerusakan, 0, ',', '.') }}</dd></div>
                    <div><dt>Kondisi sesudah</dt><dd>{{ $pengembalianTerakhir->kondisi_sesudah ?? '-' }}</dd></div>
                </dl>
            @else
                <p class="catatan-kecil">Belum ada data pengembalian.</p>
            @endif
        </section>

        <section class="panel">
            <h2>Riwayat Penyewaan Terakhir</h2>
            @if($riwayatTerakhir->isNotEmpty())
                <div class="table-wrap">
                <table class="riwayat">
                    <thead><tr><th>Kode</th><th>Kendaraan</th><th>Tanggal</th><th>Status</th><th>Total</th><th>Sisa Tagihan</th><th>Pembayaran</th></tr></thead>
                    <tbody>
                    @foreach($riwayatTerakhir as $item)
                        <tr>
                            <td>{{ $item->kode_penyewaan }}</td>
                            <td>{{ $item->kendaraan->nama_kendaraan }}</td>
                            <td>{{ $item->tanggal_sewa->format('d/m/Y') }} s.d. {{ $item->tanggal_rencana_kembali->format('d/m/Y') }}</td>
                            <td><span class="badge {{ $item->status }}">{{ ucfirst($item->status) }}</span></td>
                            <td>Rp {{ number_format($item->total_biaya, 0, ',', '.') }}</td>
                            <td>Rp {{ number_format($item->sisa_tagihan, 0, ',', '.') }}</td>
                            <td>{{ $item->status_pembayaran_ringkas }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
                </div>
                <p class="catatan-kecil"><a href="{{ route('customer.penyewaan.riwayat') }}">Lihat riwayat lengkap, QRIS, dan unggah bukti pembayaran</a></p>
            @else
                <p class="catatan-kecil">Belum ada riwayat penyewaan.</p>
            @endif
        </section>
        @endif

        <!-- KATALOG KENDARAAN -->
        <section>

            <div class="section-header">

                <div>
                    <h2>Katalog Kendaraan</h2>
                    <p>
                        Kendaraan tersedia dan yang sedang disewa. Kendaraan yang sedang disewa tetap dapat dipesan untuk tanggal lain yang tidak bertabrakan.
                    </p>
                </div>

                <div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;">
                    <a href="{{ route('customer.rekomendasi.index') }}"
                       style="background:#2563eb;color:#fff;text-decoration:none;font-weight:700;padding:10px 18px;border-radius:999px;">
                        Rekomendasi Kendaraan
                    </a>
                    <div class="vehicle-count">
                        {{ $kendaraans->count() }} Kendaraan
                    </div>
                </div>

            </div>

            @if($kendaraans->count() > 0)

                <div class="vehicles">

                    @foreach($kendaraans as $kendaraan)

                        <article class="vehicle-card">

                            <!-- FOTO -->
                            <div class="vehicle-image-wrapper">

                                @if($kendaraan->foto)
                                    <img
                                        src="{{ asset('storage/' . $kendaraan->foto) }}"
                                        class="vehicle-image"
                                        alt="{{ $kendaraan->nama_kendaraan }}"
                                        loading="lazy"
                                    >
                                @else
                                    <div class="no-image">
                                        Foto belum tersedia
                                    </div>
                                @endif

                                <span class="availability {{ $kendaraan->status }}">
                                    ● {{ $kendaraan->status === 'disewa' ? 'Sedang Disewa' : 'Tersedia' }}
                                </span>

                            </div>

                            <!-- INFORMASI KENDARAAN -->
                            <div class="vehicle-info">

                                <div class="vehicle-category">
                                    {{ $kendaraan->jenis_kendaraan }}
                                </div>

                                <h3>
                                    {{ $kendaraan->nama_kendaraan }}
                                </h3>

                                <div class="vehicle-details">

                                    <div class="detail-item">
                                        🚘
                                        <strong>{{ $kendaraan->merek }}</strong>
                                    </div>

                                    <div class="detail-item">
                                        📅
                                        <strong>{{ $kendaraan->tahun }}</strong>
                                    </div>

                                    <div class="detail-item">
                                        ⚙️
                                        <strong>{{ $kendaraan->transmisi ?? '-' }}</strong>
                                    </div>

                                    <div class="detail-item">
                                        👥
                                        <strong>{{ $kendaraan->kapasitas_penumpang ?? '-' }} Orang</strong>
                                    </div>

                                </div>

                                @if($kendaraan->deskripsi)
                                    <p class="vehicle-description">
                                        {{ $kendaraan->deskripsi }}
                                    </p>
                                @endif

                                <!-- HARGA DAN TOMBOL PESAN -->
                                <div class="vehicle-bottom">

                                    <div class="price-label">
                                        Harga sewa mulai dari
                                    </div>

                                    <div class="price">
                                        Rp {{ number_format($kendaraan->harga_sewa_harian, 0, ',', '.') }}
                                        <small>/ hari</small>
                                    </div>

                                    <a
                                        href="{{ route('customer.kendaraan.show', $kendaraan->id) }}"
                                        class="btn-detail"
                                    >
                                        Lihat Detail
                                    </a>

                                    <a
                                        href="{{ route('customer.penyewaan.create', $kendaraan->id) }}"
                                        class="btn-pesan"
                                    >
                                        Pesan Kendaraan
                                    </a>

                                </div>

                            </div>

                        </article>

                    @endforeach

                </div>

            @else

                <div class="empty">

                    <div class="empty-icon">🚗</div>

                    <h3>Belum Ada Kendaraan</h3>

                    <p>
                        Saat ini belum ada kendaraan yang dapat ditampilkan.
                        Silakan kembali lagi nanti.
                    </p>

                </div>

            @endif

        </section>

    </main>

    <!-- FOOTER -->
    <footer>
        &copy; {{ date('Y') }}
        <strong>RENTALKU</strong>.
        Sistem Informasi Rental Kendaraan.
    </footer>

</body>
</html>
