
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>RENTALKU - Rental Kendaraan</title>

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
            height: 76px;
            padding: 0 7%;
            display: flex;
            align-items: center;
            justify-content: space-between;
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
            gap: 30px;
        }

        .nav-menu a {
            color: #344054;
            font-size: 14px;
            font-weight: 600;
        }

        .nav-menu a:hover {
            color: #2585e8;
        }

        .contact {
            background: #168b55;
            color: white !important;
            padding: 12px 18px;
            border-radius: 8px;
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

        .section {
            padding: 75px 8%;
            text-align: center;
        }

        .section h2 {
            font-size: 32px;
            color: #123b72;
            margin-bottom: 15px;
        }

        .section p {
            color: #667085;
            line-height: 1.7;
        }

        .features {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 22px;
            margin-top: 40px;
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

        .footer {
            background: #071b36;
            color: white;
            text-align: center;
            padding: 30px 15px;
            line-height: 2;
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

        @media(max-width: 750px) {
            .navbar {
                padding: 15px 5%;
                height: auto;
                flex-wrap: wrap;
                gap: 15px;
            }

            .nav-menu {
                width: 100%;
                gap: 16px;
                flex-wrap: wrap;
            }

            .nav-menu a {
                font-size: 12px;
            }

            .hero {
                min-height: 520px;
                padding: 65px 7%;
            }

            .features {
                grid-template-columns: 1fr;
            }

            .btn {
                margin: 5px 0;
            }
        }
    </style>
</head>

<body>

    <nav class="navbar">
        <div class="logo">RENTAL<span>KU</span></div>

        <div class="nav-menu">
            <a href="#beranda">Beranda</a>
            <a href="#layanan">Layanan</a>
            <a href="#tentang">Tentang Kami</a>
            <a href="{{ route('login') }}">Login</a>
            <a class="contact"
               href="https://wa.me/6282210818086"
               target="_blank">
                ☎ 0822-1081-8086
            </a>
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

            <a href="{{ route('login') }}" class="btn">
                Pesan Kendaraan
            </a>

            <a href="https://wa.me/6282210818086"
               target="_blank" class="btn btn-wa">
                Chat WhatsApp
            </a>
        </div>
    </section>

    <section class="section" id="layanan">
        <h2>Layanan RENTALKU</h2>
        <p>Kemudahan dan kenyamanan dalam setiap perjalanan Anda.</p>

        <div class="features">
            <div class="feature">
                <div class="icon">🚘</div>
                <h3>Pilihan Kendaraan</h3>
                <p>Beragam pilihan kendaraan sesuai kebutuhan perjalanan.</p>
            </div>

            <div class="feature">
                <div class="icon">📱</div>
                <h3>Pemesanan Mudah</h3>
                <p>Proses pemesanan kendaraan melalui sistem online.</p>
            </div>

            <div class="feature">
                <div class="icon">💬</div>
                <h3>Layanan WhatsApp</h3>
                <p>Hubungi kami secara langsung untuk informasi penyewaan.</p>
            </div>
        </div>
    </section>

    <section class="section" id="tentang">
        <h2>Tentang RENTALKU</h2>
        <p>
            RENTALKU merupakan layanan penyewaan kendaraan yang
            membantu pelanggan mendapatkan kendaraan untuk berbagai
            kebutuhan perjalanan dengan proses yang mudah dan praktis.
        </p>
    </section>

    <footer class="footer">
        <h3>RENTALKU</h3>
        <p>Rental Kendaraan Mudah dan Terpercaya</p>
        <p>WhatsApp: 0822-1081-8086</p>
        <p>© {{ date('Y') }} RENTALKU. All Rights Reserved.</p>
    </footer>

    <a class="wa-float"
       href="https://wa.me/6282210818086"
       target="_blank">
        ☎ WhatsApp
    </a>

</body>
</html>
