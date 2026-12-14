<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail {{ $kendaraan->nama_kendaraan }} | RENTALKU</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="alternate icon" href="{{ asset('favicon.ico') }}">
    <style>
        * { margin:0; padding:0; box-sizing:border-box; font-family:Arial, Helvetica, sans-serif; }
        body { background:#f4f7fb; color:#1e293b; }
        .navbar { background:#142b4a; color:white; padding:18px 6%; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:14px; }
        .logo { font-size:25px; font-weight:bold; }
        .logo span { color:#60a5fa; }
        .nav-right { display:flex; align-items:center; gap:22px; flex-wrap:wrap; }
        .nav-link { color:#e2e8f0; text-decoration:none; font-size:14px; font-weight:600; }
        .nav-link:hover { color:#60a5fa; }
        .logout { background:#dc2626; color:white; padding:10px 19px; border:none; border-radius:7px; cursor:pointer; font-size:13px; font-weight:bold; }
        .container { max-width:1000px; margin:auto; padding:35px 24px; }
        .panel { background:white; border:1px solid #e8edf4; border-radius:14px; padding:26px; box-shadow:0 4px 15px rgba(0,0,0,.04); }
        .foto { width:100%; max-height:420px; object-fit:cover; border-radius:12px; margin-bottom:22px; background:#e2e8f0; }
        .foto-kosong { height:240px; display:flex; align-items:center; justify-content:center; background:#e2e8f0; color:#64748b; border-radius:12px; margin-bottom:22px; }
        h1 { font-size:28px; color:#142b4a; margin-bottom:8px; }
        .kategori { color:#2563eb; font-size:13px; font-weight:bold; text-transform:uppercase; letter-spacing:.4px; margin-bottom:10px; }
        .badge { display:inline-block; padding:5px 11px; border-radius:20px; font-size:12px; font-weight:bold; background:#e2e8f0; color:#334155; }
        .badge.tersedia { background:#dcfce7; color:#166534; }
        .badge.disewa { background:#dbeafe; color:#1e40af; }
        .badge.perawatan { background:#fef3c7; color:#92400e; }
        .grid-info { display:grid; grid-template-columns:repeat(2,1fr); gap:14px 24px; font-size:14px; margin:20px 0; }
        .grid-info dt { color:#64748b; }
        .grid-info dd { font-weight:600; }
        .harga { color:#1d4ed8; font-size:26px; font-weight:bold; margin:14px 0; }
        .harga small { color:#64748b; font-size:13px; font-weight:normal; }
        .deskripsi { color:#475569; line-height:1.7; font-size:14px; }
        h2 { font-size:19px; color:#142b4a; margin:26px 0 12px; }
        ul.periode { list-style:none; font-size:14px; }
        ul.periode li { padding:10px 12px; border:1px solid #e2e8f0; border-radius:8px; margin-bottom:8px; background:#f8fafc; }
        .catatan { color:#64748b; font-size:13px; line-height:1.6; }
        .peringatan { background:#fffbeb; border:1px solid #fde68a; color:#92400e; border-radius:10px; padding:14px 16px; font-size:14px; line-height:1.6; margin-top:18px; }
        .btn-pesan { display:block; max-width:340px; margin-top:20px; padding:13px; background:#2563eb; color:white; text-align:center; text-decoration:none; border-radius:7px; font-size:15px; font-weight:bold; }
        .btn-pesan:hover { background:#1d4ed8; }
        footer { margin-top:45px; background:#142b4a; color:#cbd5e1; text-align:center; padding:25px 15px; font-size:13px; }
        @media (max-width:700px){ .grid-info{grid-template-columns:1fr;} .container{padding:22px 16px;} }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="logo">RENTAL<span>KU</span></div>
        <div class="nav-right">
            <a href="{{ route('customer.dashboard') }}" class="nav-link">Dashboard</a>
            <a href="{{ route('customer.rekomendasi.index') }}" class="nav-link">Rekomendasi</a>
            <a href="{{ route('customer.penyewaan.riwayat') }}" class="nav-link">Riwayat Penyewaan</a>
            <a href="{{ route('customer.profil.index') }}" class="nav-link">Profil</a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="logout">Keluar</button>
            </form>
        </div>
    </nav>

    <main class="container">
        <section class="panel">
            @if($kendaraan->foto)
                <img src="{{ asset('storage/' . $kendaraan->foto) }}" class="foto" alt="{{ $kendaraan->nama_kendaraan }}">
            @else
                <div class="foto-kosong">Foto belum tersedia</div>
            @endif

            <div class="kategori">{{ $kendaraan->jenis_kendaraan }}</div>
            <h1>{{ $kendaraan->nama_kendaraan }}</h1>
            <span class="badge {{ $kendaraan->status }}">
                {{ $kendaraan->status === 'disewa' ? 'Sedang Disewa' : ucfirst($kendaraan->status) }}
            </span>

            <dl class="grid-info">
                <div><dt>Merek</dt><dd>{{ $kendaraan->merek }}</dd></div>
                <div><dt>Tahun</dt><dd>{{ $kendaraan->tahun }}</dd></div>
                <div><dt>Transmisi</dt><dd>{{ $kendaraan->transmisi ?? '-' }}</dd></div>
                <div><dt>Kapasitas penumpang</dt><dd>{{ $kendaraan->kapasitas_penumpang ?? '-' }} orang</dd></div>
            </dl>

            @if($kendaraan->deskripsi)
                <p class="deskripsi">{{ $kendaraan->deskripsi }}</p>
            @endif

            <div class="harga">
                Rp {{ number_format($kendaraan->harga_sewa_harian, 0, ',', '.') }}
                <small>/ hari</small>
            </div>

            <h2>Periode Terisi Mendatang</h2>
            @if($periodeTerisi->isNotEmpty())
                <ul class="periode">
                    @foreach($periodeTerisi as $periode)
                        <li>{{ $periode->tanggal_sewa->format('d/m/Y') }} s.d. {{ $periode->tanggal_rencana_kembali->format('d/m/Y') }}</li>
                    @endforeach
                </ul>
                <p class="catatan">Tanggal di atas sudah terisi pemesanan lain. Anda tetap dapat memesan untuk tanggal di luar periode tersebut; sistem memeriksa bentrok jadwal saat pemesanan dikirim.</p>
            @else
                <p class="catatan">Belum ada periode terisi mendatang untuk kendaraan ini.</p>
            @endif

            @if($kendaraan->status === 'perawatan')
                <p class="peringatan">Kendaraan ini sedang dalam perawatan dan tidak dapat dipesan untuk sementara waktu. Silakan pilih kendaraan lain pada katalog.</p>
            @else
                <a href="{{ route('customer.penyewaan.create', $kendaraan->id) }}" class="btn-pesan">Pesan Kendaraan Ini</a>
            @endif
        </section>
    </main>

    <footer>
        &copy; {{ date('Y') }} <strong>RENTALKU</strong>. Sistem Informasi Rental Kendaraan.
    </footer>
</body>
</html>
