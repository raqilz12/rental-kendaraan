<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riwayat Penyewaan | RENTALKU</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">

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

        .navbar {
            background: #142b4a;
            color: white;
            padding: 18px 6%;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .logo {
            font-size: 25px;
            font-weight: bold;
        }

        .logo span {
            color: #60a5fa;
        }

        .nav-links {
            display: flex;
            align-items: center;
            gap: 18px;
        }

        .nav-links a {
            color: white;
            text-decoration: none;
            font-size: 14px;
        }

        .logout {
            background: #dc2626;
            color: white;
            padding: 10px 17px;
            border: none;
            border-radius: 7px;
            cursor: pointer;
            font-weight: bold;
        }

        .container {
            max-width: 1150px;
            margin: 35px auto;
            padding: 0 25px;
        }

        .heading {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            margin-bottom: 25px;
        }

        .heading h1 {
            color: #142b4a;
            font-size: 27px;
            margin-bottom: 8px;
        }

        .heading p {
            color: #64748b;
            font-size: 14px;
        }

        .btn-primary {
            display: inline-block;
            background: #2563eb;
            color: white;
            padding: 11px 17px;
            border-radius: 7px;
            text-decoration: none;
            font-size: 13px;
            font-weight: bold;
            border: none;
            cursor: pointer;
        }

        .alert-success {
            background: #dcfce7;
            color: #166534;
            padding: 13px 16px;
            border-radius: 8px;
            margin-bottom: 15px;
            font-size: 14px;
        }

        .alert-error {
            background: #fee2e2;
            color: #991b1b;
            padding: 13px 16px;
            border-radius: 8px;
            margin-bottom: 15px;
            font-size: 14px;
        }

        .error-list {
            background: #fee2e2;
            color: #991b1b;
            padding: 13px 35px;
            border-radius: 8px;
            margin-bottom: 15px;
            font-size: 14px;
        }

        .table-card {
            background: white;
            border-radius: 13px;
            border: 1px solid #e8edf4;
            box-shadow: 0 4px 15px rgba(0,0,0,.04);
            overflow: hidden;
        }

        .table-wrapper {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 980px;
        }

        th {
            background: #142b4a;
            color: white;
            padding: 16px 14px;
            text-align: left;
            font-size: 13px;
        }

        td {
            padding: 15px 14px;
            border-bottom: 1px solid #edf0f5;
            font-size: 13px;
            color: #475569;
        }

        .vehicle-name {
            color: #142b4a;
            font-weight: bold;
        }

        .status {
            display: inline-block;
            padding: 6px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: bold;
            text-transform: capitalize;
        }

        .menunggu {
            background: #fef3c7;
            color: #92400e;
        }

        .menunggu_verifikasi {
            background: #ffedd5;
            color: #9a3412;
        }

        .dikonfirmasi {
            background: #dbeafe;
            color: #1d4ed8;
        }

        .berlangsung {
            background: #cffafe;
            color: #155e75;
        }

        .selesai, .berhasil {
            background: #dcfce7;
            color: #166534;
        }

        .ditolak, .dibatalkan {
            background: #fee2e2;
            color: #991b1b;
        }

        .total {
            color: #1d4ed8;
            font-weight: bold;
            white-space: nowrap;
        }

        .payment-row td {
            padding: 0;
            background: #f8fafc;
        }

        .payment-section {
            padding: 22px;
            border-bottom: 1px solid #e2e8f0;
        }

        .payment-section h3 {
            color: #142b4a;
            margin-bottom: 15px;
            font-size: 16px;
        }

        .payment-card {
            background: white;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 18px;
            margin-bottom: 15px;
        }

        .payment-card:last-child {
            margin-bottom: 0;
        }

        .payment-info {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 12px;
            margin-bottom: 15px;
        }

        .payment-info small {
            display: block;
            color: #64748b;
            margin-bottom: 5px;
        }

        .payment-info strong {
            color: #142b4a;
        }

        .qris-container {
            margin-top: 18px;
            padding: 18px;
            background: #eff6ff;
            border-radius: 10px;
            text-align: center;
        }

        .qris-container h4 {
            color: #142b4a;
            margin-bottom: 10px;
        }

        .qris-image {
            width: 100%;
            max-width: 260px;
            background: white;
            padding: 10px;
            border-radius: 8px;
            border: 1px solid #e2e8f0;
        }

        .qris-expired {
            color: #dc2626;
            font-size: 13px;
            margin-top: 12px;
            font-weight: bold;
        }

        .qris-active {
            color: #166534;
            font-size: 13px;
            margin-top: 12px;
        }

        .upload-form {
            margin-top: 18px;
            padding-top: 18px;
            border-top: 1px solid #e2e8f0;
        }

        .upload-form label {
            display: block;
            color: #142b4a;
            font-weight: bold;
            margin-bottom: 9px;
        }

        .upload-form input[type="file"],
        .upload-form input[type="number"] {
            width: 100%;
            padding: 10px;
            border: 1px solid #cbd5e1;
            border-radius: 7px;
            margin-bottom: 12px;
            background: white;
        }

        .proof-link {
            display: inline-block;
            color: #2563eb;
            margin-top: 10px;
            text-decoration: none;
            font-weight: bold;
        }

        .hint {
            color: #64748b;
            font-size: 12px;
            margin-top: 8px;
        }

        .empty {
            background: white;
            padding: 55px 20px;
            border-radius: 13px;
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
            margin-bottom: 20px;
        }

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

        @media (max-width: 600px) {
            .navbar {
                padding: 15px 18px;
            }

            .logo {
                font-size: 21px;
            }

            .nav-links {
                gap: 10px;
            }

            .nav-links a {
                font-size: 12px;
            }

            .container {
                padding: 0 15px;
            }

            .heading {
                align-items: flex-start;
                flex-direction: column;
            }

            .payment-info {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>

<body>

<nav class="navbar">
    <div class="logo">RENTAL<span>KU</span></div>

    <div class="nav-links">
        <a href="{{ route('customer.dashboard') }}">Dashboard</a>
        <a href="{{ route('customer.rekomendasi.index') }}">Rekomendasi</a>
        <a href="{{ route('customer.penyewaan.riwayat') }}">Riwayat Penyewaan</a>
        <a href="{{ route('customer.profil.index') }}">Profil</a>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="logout">Keluar</button>
        </form>
    </div>
</nav>

<main class="container">

    <div class="heading">
        <div>
            <h1>Riwayat Penyewaan</h1>
            <p>Lihat transaksi penyewaan dan lakukan pembayaran Anda.</p>
        </div>

        <a href="{{ route('customer.dashboard') }}" class="btn-primary">
            + Pesan Kendaraan
        </a>
    </div>

    @if(session('success'))
        <div class="alert-success">
            {{ session('success') }}
        </div>
    @endif

    @if(session('error'))
        <div class="alert-error">
            {{ session('error') }}
        </div>
    @endif

    @if($errors->any())
        <ul class="error-list">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    @endif

    @if($penyewaan->count() > 0)

        <div class="table-card">
            <div class="table-wrapper">

                <table>
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Kode Penyewaan</th>
                            <th>Kendaraan</th>
                            <th>Tanggal Sewa</th>
                            <th>Rencana Kembali</th>
                            <th>Durasi</th>
                            <th>Total Biaya</th>
                            <th>Status</th>
                            <th>Pembayaran</th>
                        </tr>
                    </thead>

                    <tbody>
                        @foreach($penyewaan as $index => $item)
                            @php
                                $terbayarBerhasil = $item->pembayaran->where('status_pembayaran', 'berhasil')->sum('jumlah_bayar');
                                $tercatat = $item->pembayaran->whereIn('status_pembayaran', ['berhasil', 'menunggu', 'menunggu_verifikasi'])->sum('jumlah_bayar');
                                $sisaTagihan = max(0, $item->total_biaya - $terbayarBerhasil);
                                $sisaDapatDicatat = max(0, $item->total_biaya - $tercatat);
                                $lunas = $terbayarBerhasil >= $item->total_biaya;
                                $adaMenungguVerifikasi = $item->pembayaran->contains('status_pembayaran', 'menunggu_verifikasi');
                            @endphp

                            <tr>
                                <td>{{ $penyewaan->firstItem() + $index }}</td>

                                <td>
                                    <strong>{{ $item->kode_penyewaan }}</strong>
                                </td>

                                <td>
                                    <span class="vehicle-name">
                                        {{ $item->kendaraan->nama_kendaraan ?? '-' }}
                                    </span>
                                </td>

                                <td>
                                    {{ \Carbon\Carbon::parse($item->tanggal_sewa)->format('d-m-Y') }}
                                </td>

                                <td>
                                    {{ \Carbon\Carbon::parse($item->tanggal_rencana_kembali)->format('d-m-Y') }}
                                </td>

                                <td>{{ $item->durasi_sewa }} hari</td>

                                <td class="total">
                                    Rp {{ number_format($item->total_biaya, 0, ',', '.') }}
                                </td>

                                <td>
                                    <span class="status {{ $item->status }}">
                                        {{ ucfirst($item->status) }}
                                    </span>
                                </td>

                                <td>
                                    @if($lunas)
                                        <span class="status berhasil">Lunas</span>
                                    @elseif($adaMenungguVerifikasi)
                                        <span class="status menunggu_verifikasi">Menunggu Verifikasi</span>
                                    @elseif($item->status === 'dikonfirmasi')
                                        <span class="status menunggu">Belum Lunas</span>
                                    @else
                                        <span class="status menunggu">Belum Bayar</span>
                                    @endif
                                </td>
                            </tr>


                            @if($item->status === 'berlangsung')
                                <tr>
                                    <td colspan="9">
                                        <div style="padding:20px;background:#eff6ff;border-bottom:1px solid #dbeafe;">
                                            <h3 style="color:#142b4a;margin-bottom:8px;">
                                                Pelacakan GPS Kendaraan
                                            </h3>

                                            <p style="font-size:13px;color:#475569;margin-bottom:15px;">
                                                Aktifkan GPS HP Anda untuk mengirim koordinat lokasi selama penyewaan berlangsung.
                                            </p>

                                            <button
                                                type="button"
                                                class="btn-primary gps-start"
                                                data-url="{{ route('customer.penyewaan.lokasi', $item) }}">
                                                Mulai Pelacakan GPS
                                            </button>

                                            <button
                                                type="button"
                                                class="gps-stop"
                                                style="display:none;background:#dc2626;color:white;padding:11px 17px;border:0;border-radius:7px;cursor:pointer;font-weight:bold;">
                                                Hentikan Pelacakan
                                            </button>

                                            <p class="gps-status" style="margin-top:12px;font-size:13px;color:#475569;">
                                                GPS belum diaktifkan.
                                            </p>
                                        </div>
                                    </td>
                                </tr>
                            @endif


                            <tr class="payment-row">
                                <td colspan="9">

                                    <div class="payment-section">

                                        <h3>Pembayaran</h3>

                                        <div class="payment-info">
                                            <div>
                                                <small>Total Biaya</small>
                                                <strong>Rp {{ number_format($item->total_biaya, 0, ',', '.') }}</strong>
                                            </div>
                                            <div>
                                                <small>Sudah Terbayar (Terverifikasi)</small>
                                                <strong>Rp {{ number_format($terbayarBerhasil, 0, ',', '.') }}</strong>
                                            </div>
                                            <div>
                                                <small>Sisa Tagihan</small>
                                                <strong>Rp {{ number_format($sisaTagihan, 0, ',', '.') }}</strong>
                                            </div>
                                            <div>
                                                <small>Status Pembayaran</small>
                                                @if($lunas)
                                                    <span class="status berhasil">Lunas</span>
                                                @elseif($adaMenungguVerifikasi)
                                                    <span class="status menunggu_verifikasi">Menunggu Verifikasi</span>
                                                @else
                                                    <span class="status menunggu">Belum Lunas</span>
                                                @endif
                                            </div>
                                        </div>

                                        @if($item->status === 'menunggu')
                                            <p class="hint">
                                                Pemesanan Anda sedang menunggu konfirmasi admin.
                                                Pembayaran dapat dilakukan setelah penyewaan dikonfirmasi.
                                            </p>
                                        @elseif($item->status === 'dibatalkan')
                                            <p class="hint">Penyewaan ini dibatalkan, tidak ada pembayaran yang perlu dilakukan.</p>
                                        @elseif($lunas)
                                            <p class="qris-active">Pembayaran lunas dan sudah terverifikasi. Terima kasih.</p>
                                        @elseif($item->status === 'dikonfirmasi' && $sisaDapatDicatat > 0)
                                            <div class="payment-card">
                                                <h4 style="color:#142b4a;margin-bottom:10px;">Bayar Sekarang via QRIS</h4>

                                                @if($pengaturanQris->gambar_qris)
                                                    <div class="qris-container">
                                                        <h4>Pindai QRIS {{ $pengaturanQris->nama_merchant }} untuk Membayar</h4>
                                                        <p>
                                                            Pindai QRIS di bawah ini dengan aplikasi pembayaran apa pun
                                                            yang mendukung QRIS, bayar sesuai nominal, lalu unggah
                                                            bukti pembayarannya pada form di bawah.
                                                        </p>
                                                        <div style="margin-top:15px;">
                                                            <img
                                                                src="{{ asset('storage/' . $pengaturanQris->gambar_qris) }}"
                                                                alt="QRIS {{ $pengaturanQris->nama_merchant }}"
                                                                class="qris-image">
                                                        </div>
                                                        <p style="margin-top:15px;font-weight:bold;color:#142b4a;">
                                                            Sisa tagihan: Rp {{ number_format($sisaTagihan, 0, ',', '.') }}
                                                        </p>
                                                        @if($pengaturanQris->keterangan)
                                                            <p class="hint" style="margin-top:10px;">{{ $pengaturanQris->keterangan }}</p>
                                                        @endif
                                                    </div>
                                                @else
                                                    <p class="alert-error">
                                                        QRIS merchant belum diatur oleh admin. Silakan hubungi admin
                                                        melalui WhatsApp
                                                        <a href="https://wa.me/6282210818086" target="_blank" rel="noopener">0822-1081-8086</a>
                                                        untuk menyelesaikan pembayaran.
                                                    </p>
                                                @endif

                                                <form
                                                    class="upload-form"
                                                    action="{{ route('customer.penyewaan.bayar', $item) }}"
                                                    method="POST"
                                                    enctype="multipart/form-data">
                                                    @csrf

                                                    <label for="jumlah_bayar_{{ $item->id }}">Jumlah Bayar (Rp)</label>
                                                    <input
                                                        type="number"
                                                        id="jumlah_bayar_{{ $item->id }}"
                                                        name="jumlah_bayar"
                                                        value="{{ old('jumlah_bayar', (int) $sisaDapatDicatat) }}"
                                                        min="1"
                                                        max="{{ (int) $sisaDapatDicatat }}"
                                                        step="1"
                                                        required>
                                                    <p class="hint" style="margin-bottom:12px;">
                                                        Boleh dibayar sebagian (DP). Maksimal yang dapat dicatat saat ini
                                                        Rp {{ number_format($sisaDapatDicatat, 0, ',', '.') }}.
                                                    </p>

                                                    <label for="bukti_pembayaran_{{ $item->id }}">Unggah Bukti Pembayaran</label>
                                                    <input
                                                        type="file"
                                                        id="bukti_pembayaran_{{ $item->id }}"
                                                        name="bukti_pembayaran"
                                                        accept=".jpg,.jpeg,.png,.webp,.pdf"
                                                        required>

                                                    <button type="submit" class="btn-primary">
                                                        Kirim Bukti Pembayaran
                                                    </button>

                                                    <p class="hint">
                                                        Format JPG, PNG, WEBP, atau PDF. Maksimal 2 MB.
                                                        Setelah terkirim, status pembayaran menjadi Menunggu Verifikasi
                                                        sampai admin memverifikasinya secara manual melalui aplikasi merchant.
                                                    </p>
                                                </form>
                                            </div>
                                        @elseif($item->status === 'dikonfirmasi')
                                            <p class="hint">
                                                Seluruh sisa tagihan sudah tercatat dan sedang menunggu
                                                pembayaran/verifikasi. Lihat rincian pembayaran di bawah.
                                            </p>
                                        @endif

                                        @if($item->pembayaran->count() > 0)
                                            <h3 style="margin-top:20px;">Riwayat Pembayaran</h3>

                                            @foreach($item->pembayaran as $bayar)

                                                <div class="payment-card">

                                                    <div class="payment-info">

                                                        <div>
                                                            <small>Kode Pembayaran</small>
                                                            <strong>{{ $bayar->kode_pembayaran }}</strong>
                                                        </div>

                                                        <div>
                                                            <small>Jumlah Bayar</small>
                                                            <strong>
                                                                Rp {{ number_format($bayar->jumlah_bayar, 0, ',', '.') }}
                                                            </strong>
                                                        </div>

                                                        <div>
                                                            <small>Metode</small>
                                                            <strong>
                                                                {{ $bayar->metode_pembayaran === 'e_wallet'
                                                                    ? 'E-Wallet'
                                                                    : ($bayar->metode_pembayaran === 'qris'
                                                                        ? 'QRIS'
                                                                        : ucfirst($bayar->metode_pembayaran)) }}
                                                            </strong>
                                                        </div>

                                                        <div>
                                                            <small>Status Pembayaran</small>
                                                            <span class="status {{ $bayar->status_pembayaran }}">
                                                                {{ ['menunggu' => 'Menunggu', 'menunggu_verifikasi' => 'Menunggu Verifikasi', 'berhasil' => 'Berhasil', 'ditolak' => 'Ditolak'][$bayar->status_pembayaran] ?? ucfirst($bayar->status_pembayaran) }}
                                                            </span>
                                                        </div>

                                                    </div>

                                                    {{-- QRIS merchant tetap --}}
                                                    @if($bayar->metode_pembayaran === 'qris')

                                                        @if($pengaturanQris->gambar_qris)

                                                            <div class="qris-container">

                                                                <h4>Pindai QRIS {{ $pengaturanQris->nama_merchant }} untuk Membayar</h4>

                                                                <p>
                                                                    Pindai QRIS di bawah ini dengan aplikasi pembayaran
                                                                    apa pun yang mendukung QRIS, bayar sesuai nominal,
                                                                    lalu unggah bukti pembayarannya.
                                                                </p>

                                                                <div style="margin-top:15px;">
                                                                    <img
                                                                        src="{{ asset('storage/' . $pengaturanQris->gambar_qris) }}"
                                                                        alt="QRIS {{ $pengaturanQris->nama_merchant }}"
                                                                        class="qris-image">
                                                                </div>

                                                                <p style="margin-top:15px;font-weight:bold;color:#142b4a;">
                                                                    Nominal yang harus dibayar:
                                                                    Rp {{ number_format($bayar->jumlah_bayar, 0, ',', '.') }}
                                                                </p>

                                                                @if($pengaturanQris->keterangan)
                                                                    <p class="hint" style="margin-top:10px;">
                                                                        {{ $pengaturanQris->keterangan }}
                                                                    </p>
                                                                @endif

                                                                <p class="hint" style="margin-top:10px;">
                                                                    Setelah bukti diunggah, status pembayaran menjadi
                                                                    Menunggu Verifikasi. Pembayaran baru dinyatakan berhasil
                                                                    setelah admin memverifikasinya secara manual melalui
                                                                    aplikasi merchant.
                                                                </p>

                                                            </div>

                                                            {{-- Form unggah bukti --}}
                                                            @if(in_array($bayar->status_pembayaran, ['menunggu', 'menunggu_verifikasi'], true))

                                                                <form
                                                                    class="upload-form"
                                                                    action="{{ route('customer.pembayaran.bukti', $bayar) }}"
                                                                    method="POST"
                                                                    enctype="multipart/form-data">

                                                                    @csrf

                                                                    <label>
                                                                        Unggah Bukti Pembayaran
                                                                    </label>

                                                                    <input
                                                                        type="file"
                                                                        name="bukti_pembayaran"
                                                                        accept=".jpg,.jpeg,.png,.webp,.pdf"
                                                                        required>

                                                                    <button type="submit" class="btn-primary">
                                                                        Kirim Bukti Pembayaran
                                                                    </button>

                                                                    <p class="hint">
                                                                        Format JPG, PNG, WEBP, atau PDF. Maksimal 2 MB.
                                                                        @if($bayar->status_pembayaran === 'menunggu_verifikasi')
                                                                            Bukti baru akan menggantikan bukti sebelumnya.
                                                                        @endif
                                                                    </p>

                                                                </form>

                                                            @endif

                                                        @else

                                                            <p class="alert-error">
                                                                QRIS merchant belum diatur oleh admin. Silakan hubungi admin
                                                                melalui WhatsApp
                                                                <a href="https://wa.me/6282210818086" target="_blank" rel="noopener">0822-1081-8086</a>
                                                                untuk menyelesaikan pembayaran.
                                                            </p>

                                                        @endif

                                                    @endif

                                                    {{-- Bukti pembayaran --}}
                                                    @if($bayar->bukti_pembayaran)

                                                        <div style="margin-top:15px;">
                                                            <strong>Bukti Pembayaran:</strong>

                                                            <a
                                                                href="{{ route('customer.pembayaran.bukti.lihat', $bayar) }}"
                                                                target="_blank"
                                                                rel="noopener"
                                                                class="proof-link">
                                                                Lihat Bukti Pembayaran
                                                            </a>
                                                        </div>

                                                    @endif

                                                    @if($bayar->status_pembayaran === 'berhasil')
                                                        <p class="qris-active" style="margin-top:15px;">
                                                            Pembayaran berhasil diverifikasi oleh admin.
                                                        </p>
                                                    @elseif($bayar->status_pembayaran === 'menunggu_verifikasi')
                                                        <p class="hint" style="margin-top:15px;">
                                                            Bukti pembayaran sudah diterima dan sedang Menunggu Verifikasi admin.
                                                        </p>
                                                    @elseif($bayar->status_pembayaran === 'ditolak')
                                                        <p class="qris-expired" style="margin-top:15px;">
                                                            Pembayaran ditolak.
                                                            {{ $bayar->catatan ?: 'Silakan hubungi admin.' }}
                                                        </p>
                                                    @endif

                                                </div>

                                            @endforeach
                                        @endif

                                    </div>

                                </td>
                            </tr>

                        @endforeach
                    </tbody>
                </table>

            </div>
        </div>

        <div style="margin-top:20px;">
            {{ $penyewaan->links() }}
        </div>

    @else

        <div class="empty">
            <div class="empty-icon">🚗</div>

            <h3>Belum Ada Riwayat Penyewaan</h3>

            <p>
                Anda belum memiliki transaksi penyewaan kendaraan.
            </p>

            <a href="{{ route('customer.dashboard') }}" class="btn-primary">
                Lihat Kendaraan
            </a>
        </div>

    @endif

</main>

<footer>
    &copy; {{ date('Y') }} <strong>RENTALKU</strong>.
    Sistem Informasi Rental Kendaraan.
</footer>


<script>
document.querySelectorAll('.gps-start').forEach(button => {
    const container = button.parentElement;
    const stopButton = container.querySelector('.gps-stop');
    const statusText = container.querySelector('.gps-status');

    let watchId = null;
    let lastSent = 0;

    button.addEventListener('click', () => {
        if (!navigator.geolocation) {
            statusText.textContent = 'Browser tidak mendukung GPS.';
            return;
        }

        statusText.textContent = 'Meminta izin akses lokasi...';

        watchId = navigator.geolocation.watchPosition(
            async position => {
                const now = Date.now();

                // Kirim lokasi maksimal setiap 10 detik.
                if (now - lastSent < 10000) return;
                lastSent = now;

                const coords = position.coords;

                try {
                    const response = await fetch(button.dataset.url, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}'
                        },
                        body: JSON.stringify({
                            latitude: coords.latitude,
                            longitude: coords.longitude,
                            kecepatan: coords.speed !== null
                                ? coords.speed * 3.6
                                : null,
                            akurasi: coords.accuracy
                        })
                    });

                    const result = await response.json();

                    if (!response.ok) {
                        throw new Error(result.message || 'Gagal mengirim lokasi.');
                    }

                    statusText.textContent = result.peringatan
                        ? result.message + ' Akurasi: ' +
                            Math.round(coords.accuracy) + ' meter.'
                        : 'Lokasi berhasil dikirim. Akurasi: ' +
                            Math.round(coords.accuracy) + ' meter.';
                    statusText.style.color = result.peringatan ? '#dc2626' : '';
                } catch (error) {
                    statusText.textContent = error.message;
                }
            },
            error => {
                statusText.textContent = 'GPS gagal: ' + error.message;
            },
            {
                enableHighAccuracy: true,
                maximumAge: 5000,
                timeout: 15000
            }
        );

        button.style.display = 'none';
        stopButton.style.display = 'inline-block';
        statusText.textContent = 'Pelacakan GPS sedang berjalan...';
    });

    stopButton.addEventListener('click', () => {
        if (watchId !== null) {
            navigator.geolocation.clearWatch(watchId);
            watchId = null;
        }

        button.style.display = 'inline-block';
        stopButton.style.display = 'none';
        statusText.textContent = 'Pelacakan GPS dihentikan.';
    });
});
</script>
</body>
</html>
