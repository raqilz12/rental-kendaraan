<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>RENTALKU — Penyewaan Kendaraan</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: Arial, Helvetica, sans-serif; }
        body { min-height: 100vh; background: linear-gradient(135deg, #142b4a 0%, #1e40af 55%, #2563eb 100%); color: #1e293b; }
        .auth-wrap { min-height: 100vh; display: grid; grid-template-columns: 1.1fr 1fr; }
        .auth-brand {
            display: flex; flex-direction: column; justify-content: center;
            padding: 56px; color: #fff;
        }
        .auth-logo { font-size: 34px; font-weight: 800; letter-spacing: .02em; text-decoration: none; color: #fff; }
        .auth-logo span { color: #60a5fa; }
        .auth-tagline { margin-top: 18px; font-size: 26px; line-height: 1.35; font-weight: 700; max-width: 520px; }
        .auth-desc { margin-top: 14px; color: #dbeafe; line-height: 1.7; max-width: 500px; font-size: 15px; }
        .auth-points { margin-top: 28px; display: flex; flex-direction: column; gap: 12px; }
        .auth-points li {
            list-style: none; display: flex; align-items: center; gap: 12px;
            background: rgba(255,255,255,.08); border: 1px solid rgba(255,255,255,.16);
            border-radius: 12px; padding: 13px 16px; max-width: 500px; font-size: 14px;
        }
        .auth-points .dot {
            flex: 0 0 auto; width: 10px; height: 10px; border-radius: 50%; background: #60a5fa;
        }
        .auth-back { margin-top: 32px; color: #bfdbfe; text-decoration: none; font-size: 14px; font-weight: 600; }
        .auth-back:hover { color: #fff; text-decoration: underline; }
        .auth-side { display: flex; align-items: center; justify-content: center; padding: 36px 24px; }
        .auth-card {
            width: 100%; max-width: 440px; background: #fff; border-radius: 18px;
            padding: 36px 34px; box-shadow: 0 24px 60px rgba(2, 6, 23, .35);
        }
        .auth-card .mini-logo { display: none; font-size: 24px; font-weight: 800; color: #142b4a; text-decoration: none; margin-bottom: 18px; }
        .auth-card .mini-logo span { color: #2563eb; }
        .auth-title { font-size: 24px; color: #142b4a; margin-bottom: 8px; }
        .auth-subtitle { color: #64748b; font-size: 14px; line-height: 1.6; margin-bottom: 24px; }
        .auth-field { margin-bottom: 16px; }
        .auth-field label { display: block; font-size: 14px; font-weight: 600; color: #334155; margin-bottom: 7px; }
        .auth-field input[type="text"],
        .auth-field input[type="email"],
        .auth-field input[type="password"] {
            width: 100%; padding: 12px 14px; border: 1px solid #cbd5e1; border-radius: 10px;
            font-size: 15px; background: #fff; color: #1e293b; outline: none;
            transition: border-color .15s, box-shadow .15s;
        }
        .auth-field input:focus { border-color: #2563eb; box-shadow: 0 0 0 3px rgba(37, 99, 235, .18); }
        .auth-error { color: #dc2626; font-size: 13px; margin-top: 6px; }
        .auth-status {
            background: #dcfce7; color: #166534; border-radius: 10px;
            padding: 12px 14px; font-size: 14px; margin-bottom: 18px; line-height: 1.5;
        }
        .auth-row { display: flex; align-items: center; justify-content: space-between; gap: 12px; margin: 4px 0 20px; flex-wrap: wrap; }
        .auth-remember { display: inline-flex; align-items: center; gap: 8px; font-size: 14px; color: #475569; cursor: pointer; }
        .auth-remember input { width: 16px; height: 16px; accent-color: #2563eb; }
        .auth-link { color: #2563eb; text-decoration: none; font-size: 14px; font-weight: 600; }
        .auth-link:hover { text-decoration: underline; }
        .auth-btn {
            display: block; width: 100%; background: #2563eb; color: #fff; border: 0;
            padding: 13px 16px; border-radius: 10px; font-size: 15px; font-weight: 700;
            cursor: pointer; text-align: center; text-decoration: none; transition: background .15s;
        }
        .auth-btn:hover { background: #1d4ed8; }
        .auth-btn-muted { background: #e2e8f0; color: #334155; }
        .auth-btn-muted:hover { background: #cbd5e1; }
        .auth-alt { text-align: center; margin-top: 20px; font-size: 14px; color: #64748b; }
        .auth-actions { display: flex; flex-direction: column; gap: 12px; margin-top: 20px; }
        @media (max-width: 900px) {
            .auth-wrap { grid-template-columns: 1fr; }
            .auth-brand { display: none; }
            .auth-card .mini-logo { display: inline-block; }
            .auth-side { padding: 24px 16px; }
            .auth-card { padding: 28px 22px; }
        }
    </style>
</head>
<body>
    <div class="auth-wrap">
        <section class="auth-brand">
            <a href="{{ route('home') }}" class="auth-logo">RENTAL<span>KU</span></a>
            <p class="auth-tagline">Sewa kendaraan lebih aman, terpantau, dan terdokumentasi.</p>
            <p class="auth-desc">
                RENTALKU membantu proses penyewaan kendaraan dari pemesanan, pembayaran QRIS,
                sampai pengembalian, lengkap dengan pelacakan lokasi dan dokumentasi kondisi armada.
            </p>
            <ul class="auth-points">
                <li><span class="dot"></span> Pemesanan kendaraan dengan jadwal anti-bentrok</li>
                <li><span class="dot"></span> Pelacakan GPS dan geofencing selama penyewaan berlangsung</li>
                <li><span class="dot"></span> Dokumentasi foto kondisi kendaraan sebelum dan sesudah sewa</li>
            </ul>
            <a href="{{ route('home') }}" class="auth-back">&larr; Kembali ke beranda</a>
        </section>

        <main class="auth-side">
            <div class="auth-card">
                <a href="{{ route('home') }}" class="mini-logo">RENTAL<span>KU</span></a>
                {{ $slot }}
            </div>
        </main>
    </div>
</body>
</html>
