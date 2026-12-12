<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>RENTALKU - Rental Kendaraan</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="alternate icon" href="{{ asset('favicon.ico') }}">
    <meta name="description" content="RENTALKU - layanan penyewaan kendaraan mudah dan terpercaya. Lihat katalog kendaraan tersedia dan pesan secara online.">

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            scroll-behavior: smooth;
        }

        body {
            font-family: Arial, sans-serif;
            color: #172033;
            background: #f7f9fc;
        }

        a {
            text-decoration: none;
        }

        .navbar {
            min-height: 76px;
            padding: 12px 7%;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
            flex-wrap: wrap;
            background: white;
            box-shadow: 0 2px 15px #0000000c;
            position: sticky;
            top: 0;
            z-index: 10;
        }

        .logo {
            font-size: 26px;
            font-weight: 800;
            color: #123b72;
        }

        .logo span {
            color: #2585e8;
        }

        .nav-menu {
            display: flex;
            align-items: center;
            gap: 26px;
            flex-wrap: wrap;
        }

        .nav-menu a {
            color: #344054;
            font-size: 14px;
            font-weight: 600;
        }

        .nav-menu a:hover {
            color: #2585e8;
        }

        .nav-actions {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }

        .btn-login {
            color: #123b72 !important;
            border: 2px solid #123b72;
            padding: 9px 18px;
            border-radius: 8px;
        }

        .btn-login:hover {
            background: #123b72;
            color: white !important;
        }

        .btn-register {
            background: #2585e8;
            color: white !important;
            padding: 11px 18px;
            border-radius: 8px;
        }

        .btn-register:hover {
            background: #126ac5;
        }

        .hero {
            min-height: 570px;
            padding: 90px 8%;
            display: flex;
            align-items: center;
            color: white;
            background:
                linear-gradient(90deg, #071b36 5%, #071b36dd 48%, #071b3640),
                url('https://images.unsplash.com/photo-1492144534655-ae79c964c9d7?auto=format&fit=crop&w=1800&q=85')
                center/cover;
        }

        .hero-content {
            max-width: 650px;
        }

        .tagline {
            color: #72b8ff;
            font-weight: bold;
            letter-spacing: 2px;
            margin-bottom: 20px;
        }

        .hero h1 {
            font-size: clamp(38px, 5vw, 58px);
            line-height: 1.15;
            margin-bottom: 22px;
        }

        .hero p {
            font-size: 17px;
            line-height: 1.8;
            color: #e1eaf5;
            margin-bottom: 30px;
        }

        .btn {
            display: inline-block;
            padding: 15px 24px;
            border-radius: 8px;
            background: #2585e8;
            color: white;
            font-weight: bold;
        }

        .btn:hover {
            background: #126ac5;
        }

        .btn-wa {
            background: #168b55;
            margin-left: 10px;
        }

        .btn-wa:hover {
            background: #0f6f42;
        }

        .section {
            padding: 75px 8%;
            text-align: center;
        }

        .section h2 {
            font-size: 32px;
            color: #123b72;
            margin-bottom: 15px;
        }

        .section > p {
            color: #667085;
            line-height: 1.7;
            max-width: 760px;
            margin: 0 auto;
        }

        .features {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 22px;
            margin-top: 40px;
            text-align: left;
        }

        .feature {
            background: white;
            padding: 30px 22px;
            border-radius: 14px;
            box-shadow: 0 5px 25px #00000009;
        }

        .feature .icon {
            font-size: 35px;
            margin-bottom: 15px;
        }

        .feature h3 {
            color: #123b72;
            margin-bottom: 10px;
        }

        .feature p {
            color: #667085;
            line-height: 1.7;
        }

        .catalog {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 22px;
            margin-top: 40px;
            text-align: left;
        }

        .vehicle-card {
            background: white;
            border-radius: 14px;
            overflow: hidden;
            box-shadow: 0 5px 25px #00000009;
            display: flex;
            flex-direction: column;
        }

        .vehicle-photo {
            position: relative;
            aspect-ratio: 16 / 10;
            background: linear-gradient(135deg, #123b72, #2585e8);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 52px;
        }

        .vehicle-photo img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }

        .badge-available {
            position: absolute;
            top: 14px;
            left: 14px;
            background: #168b55;
            color: white;
            font-size: 12px;
            font-weight: bold;
            padding: 6px 12px;
            border-radius: 50px;
        }

        .vehicle-body {
            padding: 22px;
            display: flex;
            flex-direction: column;
            gap: 8px;
            flex: 1;
        }

        .vehicle-body h3 {
            color: #123b72;
            font-size: 20px;
        }

        .vehicle-meta {
            color: #667085;
            font-size: 14px;
            line-height: 1.7;
        }

        .vehicle-desc {
            color: #667085;
            font-size: 14px;
            line-height: 1.7;
        }

        .vehicle-price {
            margin-top: auto;
            padding-top: 12px;
            color: #123b72;
            font-size: 20px;
            font-weight: 800;
        }

        .vehicle-price small {
            color: #667085;
            font-size: 13px;
            font-weight: 600;
        }

        .btn-order {
            display: block;
            text-align: center;
            margin-top: 14px;
            padding: 13px 20px;
            border-radius: 8px;
            background: #2585e8;
            color: white;
            font-weight: bold;
        }

        .btn-order:hover {
            background: #126ac5;
        }

        .empty-state {
            margin-top: 40px;
            background: white;
            border: 2px dashed #c7d7ea;
            border-radius: 14px;
            padding: 45px 25px;
            color: #667085;
            line-height: 1.8;
        }

        .empty-state .icon {
            font-size: 40px;
            margin-bottom: 12px;
        }

        .empty-state a {
            color: #168b55;
            font-weight: bold;
        }

        .contact-card {
            margin: 40px auto 0;
            max-width: 620px;
            background: white;
            border-radius: 14px;
            box-shadow: 0 5px 25px #00000009;
            padding: 35px 25px;
            line-height: 1.9;
            color: #344054;
        }

        .contact-card .phone {
            font-size: 26px;
            font-weight: 800;
            color: #123b72;
        }

        .footer {
            background: #071b36;
            color: white;
            text-align: center;
            padding: 35px 15px;
            line-height: 2;
        }

        .footer a {
            color: #72b8ff;
            font-weight: 600;
        }

        .wa-float {
            position: fixed;
            right: 24px;
            bottom: 24px;
            background: #20bd68;
            color: white;
            padding: 15px 20px;
            border-radius: 50px;
            font-weight: bold;
            box-shadow: 0 5px 20px #0003;
            z-index: 20;
        }

        @media(max-width: 900px) {
            .features,
            .catalog {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media(max-width: 750px) {
            .navbar {
                padding: 15px 5%;
            }

            .nav-menu {
                width: 100%;
                gap: 16px;
            }

            .nav-menu a {
                font-size: 12px;
            }

            .hero {
                min-height: 520px;
                padding: 65px 7%;
            }

            .features,
            .catalog {
                grid-template-columns: 1fr;
            }

            .btn {
                margin: 5px 0;
            }

            .btn-wa {
                margin-left: 0;
            }
        }
    </style>
</head>

<body>

    <nav class="navbar">
        <a href="#beranda" class="logo">RENTAL<span>KU</span></a>

        <div class="nav-menu">
            <a href="#beranda">Beranda</a>
            <a href="#tentang">Tentang Kami</a>
            <a href="#layanan">Layanan</a>
            <a href="#kendaraan">Kendaraan</a>
            <a href="#kontak">Kontak</a>
        </div>

        <div class="nav-actions">
            <a class="btn-login" href="{{ route('login') }}">Login</a>
            <a class="btn-register" href="{{ route('register') }}">Registrasi</a>
        </div>
    </nav>

    <section class="hero" id="beranda">
        <div class="hero-content">
            <div class="tagline">RENTAL KENDARAAN TERPERCAYA</div>

            <h1>Perjalanan Nyaman Dimulai Bersama RENTALKU</h1>

            <p>
                Temukan kendaraan yang sesuai dengan kebutuhan perjalananmu.
                Proses penyewaan mudah, pelayanan ramah, dan kendaraan
                siap menemani perjalanan Anda.
            </p>

            <a href="#kendaraan" class="btn">
                Lihat Kendaraan
            </a>

            <a href="https://wa.me/6282210818086"
               target="_blank" rel="noopener" class="btn btn-wa">
                Chat WhatsApp
            </a>
        </div>
    </section>

    <section class="section" id="keunggulan">
        <h2>Kenapa Memilih RENTALKU?</h2>
        <p>Kemudahan dan kenyamanan dalam setiap perjalanan Anda.</p>

        <div class="features">
            <div class="feature">
                <div class="icon">🚘</div>
                <h3>Pilihan Kendaraan</h3>
                <p>Beragam pilihan kendaraan yang terawat dan siap jalan, sesuai kebutuhan perjalanan Anda.</p>
            </div>

            <div class="feature">
                <div class="icon">📱</div>
                <h3>Pemesanan Mudah</h3>
                <p>Pesan kendaraan secara online dari smartphone, pilih tanggal sewa, dan pantau status pesanan Anda.</p>
            </div>

            <div class="feature">
                <div class="icon">🛡️</div>
                <h3>Aman &amp; Terpantau</h3>
                <p>Setiap penyewaan tercatat rapi, kondisi kendaraan didokumentasikan, dan perjalanan terpantau selama masa sewa.</p>
            </div>
        </div>
    </section>

    <section class="section" id="kendaraan">
        <h2>Kendaraan Tersedia</h2>
        <p>Pilih kendaraan yang tersedia saat ini, lalu masuk atau daftar untuk melakukan pemesanan.</p>

        @if ($kendaraans->isNotEmpty())
            <div class="catalog">
                @foreach ($kendaraans as $kendaraan)
                    <article class="vehicle-card">
                        <div class="vehicle-photo">
                            @if ($kendaraan->foto)
                                <img src="{{ asset('storage/' . $kendaraan->foto) }}"
                                     alt="Foto {{ $kendaraan->nama_kendaraan }}"
                                     loading="lazy">
                            @else
                                <span aria-hidden="true">🚘</span>
                            @endif
                            <span class="badge-available">Tersedia</span>
                        </div>

                        <div class="vehicle-body">
                            <h3>{{ $kendaraan->nama_kendaraan }}</h3>

                            <p class="vehicle-meta">
                                {{ $kendaraan->merek }}
                                @if ($kendaraan->tahun)
                                    &middot; {{ $kendaraan->tahun }}
                                @endif
                                @if ($kendaraan->transmisi)
                                    &middot; {{ $kendaraan->transmisi }}
                                @endif
                                @if ($kendaraan->kapasitas_penumpang)
                                    &middot; {{ $kendaraan->kapasitas_penumpang }} penumpang
                                @endif
                            </p>

                            @if ($kendaraan->deskripsi)
                                <p class="vehicle-desc">{{ \Illuminate\Support\Str::limit($kendaraan->deskripsi, 120) }}</p>
                            @endif

                            <p class="vehicle-price">
                                Rp {{ number_format((float) $kendaraan->harga_sewa_harian, 0, ',', '.') }}
                                <small>/ hari</small>
                            </p>

                            <a class="btn-order" href="{{ route('login') }}">
                                Pesan Kendaraan
                            </a>
                        </div>
                    </article>
                @endforeach
            </div>
        @else
            <div class="empty-state">
                <div class="icon">🚗</div>
                <p>
                    <strong>Belum ada kendaraan yang tersedia saat ini.</strong><br>
                    Silakan hubungi kami melalui
                    <a href="https://wa.me/6282210818086" target="_blank" rel="noopener">WhatsApp 0822-1081-8086</a>
                    untuk informasi ketersediaan terbaru.
                </p>
            </div>
        @endif
    </section>

    <section class="section" id="tentang">
        <h2>Tentang RENTALKU</h2>
        <p>
            RENTALKU merupakan layanan penyewaan kendaraan yang
            membantu pelanggan mendapatkan kendaraan untuk berbagai
            kebutuhan perjalanan dengan proses yang mudah dan praktis.
            Mulai dari pemesanan online, pembayaran QRIS, dokumentasi
            kondisi kendaraan, hingga pemantauan perjalanan selama masa
            penyewaan, semuanya dikelola dalam satu sistem.
        </p>
    </section>

    <section class="section" id="layanan">
        <h2>Layanan &amp; Fasilitas</h2>
        <p>Layanan yang kami siapkan untuk kenyamanan penyewa.</p>

        <div class="features">
            <div class="feature">
                <div class="icon">🗓️</div>
                <h3>Sewa Harian Fleksibel</h3>
                <p>Tentukan sendiri tanggal mulai dan durasi penyewaan sesuai rencana perjalanan Anda.</p>
            </div>

            <div class="feature">
                <div class="icon">💳</div>
                <h3>Pembayaran QRIS</h3>
                <p>Bayar dengan QRIS dari aplikasi pembayaran favorit Anda, lalu unggah bukti pembayaran untuk diverifikasi.</p>
            </div>

            <div class="feature">
                <div class="icon">💬</div>
                <h3>Layanan WhatsApp</h3>
                <p>Hubungi kami secara langsung untuk informasi penyewaan, ketersediaan, dan bantuan selama masa sewa.</p>
            </div>
        </div>
    </section>

    <section class="section" id="kontak">
        <h2>Kontak Kami</h2>
        <p>Ada pertanyaan soal ketersediaan atau harga? Hubungi kami, kami siap membantu.</p>

        <div class="contact-card">
            <p>WhatsApp RENTALKU</p>
            <p class="phone">0822-1081-8086</p>
            <p>
                <a class="btn btn-wa" style="margin-left: 0;"
                   href="https://wa.me/6282210818086"
                   target="_blank" rel="noopener">
                    Chat WhatsApp
                </a>
            </p>
        </div>
    </section>

    <footer class="footer">
        <h3>RENTALKU</h3>
        <p>Rental Kendaraan Mudah dan Terpercaya</p>
        <p>
            <a href="#beranda">Beranda</a> &middot;
            <a href="#tentang">Tentang Kami</a> &middot;
            <a href="#layanan">Layanan</a> &middot;
            <a href="#kendaraan">Kendaraan</a> &middot;
            <a href="#kontak">Kontak</a>
        </p>
        <p>WhatsApp: <a href="https://wa.me/6282210818086" target="_blank" rel="noopener">0822-1081-8086</a></p>
        <p>© {{ date('Y') }} RENTALKU. All Rights Reserved.</p>
    </footer>

    <a class="wa-float"
       href="https://wa.me/6282210818086"
       target="_blank" rel="noopener">
        ☎ WhatsApp
    </a>

</body>
</html>
