<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil Saya | RENTALKU</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="alternate icon" href="{{ asset('favicon.ico') }}">
    <style>
        *{margin:0;padding:0;box-sizing:border-box;font-family:Arial,Helvetica,sans-serif}
        body{background:#f4f7fb;color:#1e293b}
        .navbar{background:#142b4a;color:#fff;padding:18px 6%;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px}
        .logo{font-size:24px;font-weight:800}.logo span{color:#60a5fa}
        .nav-right{display:flex;align-items:center;gap:20px;flex-wrap:wrap}
        .nav-link{color:#e2e8f0;text-decoration:none;font-weight:600;font-size:15px}
        .nav-link:hover,.nav-link.active{color:#60a5fa}
        .logout{background:#dc2626;color:#fff;border:none;padding:9px 20px;border-radius:999px;font-weight:700;cursor:pointer}
        .container{max-width:1100px;margin:0 auto;padding:32px 20px 56px}
        h1{color:#142b4a;margin-bottom:6px}.sub{color:#64748b;margin-bottom:24px}
        .panel{background:#fff;border-radius:16px;box-shadow:0 4px 18px rgba(20,43,74,.08);padding:26px;margin-bottom:24px}
        .panel h2{color:#142b4a;margin-bottom:16px;font-size:21px}
        .grid-info{display:grid;grid-template-columns:1fr 1fr;gap:16px 32px}
        .grid-info dt{color:#64748b;font-size:14px;margin-bottom:3px}
        .grid-info dd{font-weight:700;color:#142b4a;word-break:break-word}
        .summary{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:16px;margin-bottom:24px}
        .summary-card{background:#fff;border-radius:16px;box-shadow:0 4px 18px rgba(20,43,74,.08);padding:20px}
        .summary-card p{color:#64748b;font-size:14px}.summary-card h3{color:#142b4a;font-size:28px}
        label{display:block;font-weight:700;font-size:14px;margin:14px 0 6px;color:#142b4a}
        input,textarea{width:100%;padding:11px 12px;border:1px solid #cbd5e1;border-radius:10px;font-size:15px;font-family:inherit}
        .error{color:#dc2626;font-size:13px;margin-top:4px}
        .btn{background:#2563eb;color:#fff;border:none;cursor:pointer;font-weight:700;padding:12px 26px;border-radius:999px;font-size:15px;margin-top:18px}
        .catatan{color:#64748b;font-size:14px;line-height:1.6}
        .peringatan{background:#fef9c3;border:1px solid #fde047;color:#713f12;border-radius:12px;padding:14px 16px;margin-bottom:20px}
        .sukses{background:#dcfce7;border:1px solid #86efac;color:#166534;border-radius:12px;padding:14px 16px;margin-bottom:20px}
        .table-wrap{overflow-x:auto}
        table{width:100%;border-collapse:collapse;font-size:14px}
        th,td{text-align:left;padding:10px 8px;border-bottom:1px solid #e2e8f0;white-space:nowrap}
        th{color:#142b4a}
        .badge{display:inline-block;border-radius:999px;padding:3px 11px;font-size:12px;font-weight:700;background:#dbeafe;color:#1e40af}
        @media(max-width:700px){.grid-info{grid-template-columns:1fr}.navbar{padding:16px 5%}}
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="logo">RENTAL<span>KU</span></div>
        <div class="nav-right">
            <a href="{{ route('customer.dashboard') }}" class="nav-link">Dashboard</a>
            <a href="{{ route('customer.rekomendasi.index') }}" class="nav-link">Rekomendasi</a>
            <a href="{{ route('customer.penyewaan.riwayat') }}" class="nav-link">Riwayat Penyewaan</a>
            <a href="{{ route('customer.profil.index') }}" class="nav-link active">Profil</a>
            <div>Halo, <strong>{{ Auth::user()->name }}</strong></div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="logout">Keluar</button>
            </form>
        </div>
    </nav>

    <main class="container">
        <h1>Profil Saya</h1>
        <p class="sub">Informasi akun, ringkasan penyewaan, dan data pribadi Anda.</p>

        @if(session('success'))<p class="sukses">{{ session('success') }}</p>@endif
        @if(session('error'))<p class="peringatan">{{ session('error') }}</p>@endif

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
                    <div><dt>Alamat</dt><dd>{{ $pelanggan->alamat ?? '-' }}</dd></div>
                    @if($pelanggan->nik)
                        <div><dt>NIK</dt><dd>{{ str_repeat('•', max(0, strlen($pelanggan->nik) - 4)) . substr($pelanggan->nik, -4) }}</dd></div>
                    @endif
                @endif
            </dl>
            @unless($pelanggan)
                <p class="peringatan" style="margin-top:16px;">Profil pelanggan belum terhubung ke akun ini, sehingga data penyewaan belum dapat ditampilkan dan pemesanan belum dapat dilakukan. Silakan hubungi petugas RENTALKU untuk melengkapi profil pelanggan.</p>
            @endunless
        </section>

        @if($pelanggan)
        <section class="panel">
            <h2>Edit Profil</h2>
            <form method="POST" action="{{ route('customer.profil.update') }}">
                @csrf
                @method('PUT')
                <label for="nama_lengkap">Nama pelanggan</label>
                <input id="nama_lengkap" name="nama_lengkap" value="{{ old('nama_lengkap', $pelanggan->nama_lengkap) }}" required maxlength="100">
                @error('nama_lengkap')<p class="error">{{ $message }}</p>@enderror

                <label for="nomor_hp">Nomor HP (WhatsApp)</label>
                <input id="nomor_hp" name="nomor_hp" value="{{ old('nomor_hp', $pelanggan->nomor_hp) }}" placeholder="08xxxxxxxxxx" maxlength="20">
                @error('nomor_hp')<p class="error">{{ $message }}</p>@enderror

                <label for="alamat">Alamat</label>
                <textarea id="alamat" name="alamat" rows="3" maxlength="500">{{ old('alamat', $pelanggan->alamat) }}</textarea>
                @error('alamat')<p class="error">{{ $message }}</p>@enderror

                <p class="catatan" style="margin-top:12px;">Email, kode pelanggan, dan status tidak dapat diubah dari halaman ini. Hubungi petugas bila perlu perubahan.</p>
                <button type="submit" class="btn">Simpan Profil</button>
            </form>
        </section>

        <section class="summary">
            <div class="summary-card"><p>Menunggu Konfirmasi</p><h3>{{ $ringkasan['menunggu'] }}</h3></div>
            <div class="summary-card"><p>Dikonfirmasi</p><h3>{{ $ringkasan['dikonfirmasi'] }}</h3></div>
            <div class="summary-card"><p>Sedang Berlangsung</p><h3>{{ $ringkasan['berlangsung'] }}</h3></div>
            <div class="summary-card"><p>Selesai</p><h3>{{ $ringkasan['selesai'] }}</h3></div>
        </section>

        <section class="panel">
            <h2>GPS Terakhir</h2>
            @if($gpsTerakhir)
                <p class="catatan">
                    {{ $gpsTerakhir->waktu_pelacakan->format('d/m/Y H:i') }}
                    ({{ $gpsTerakhir->latitude }}, {{ $gpsTerakhir->longitude }})
                    @if($gpsTerakhir->status_geofence === 'di_dalam')
                        — <strong>Di dalam area</strong>{{ $gpsTerakhir->geofence ? ' '.$gpsTerakhir->geofence->nama : '' }}
                    @elseif($gpsTerakhir->status_geofence === 'di_luar')
                        — <strong>Di luar area</strong>{{ $gpsTerakhir->geofence ? ' '.$gpsTerakhir->geofence->nama : '' }}
                    @else
                        — status geofence belum dievaluasi
                    @endif
                </p>
            @else
                <p class="catatan">Belum ada data GPS untuk penyewaan yang sedang berlangsung.</p>
            @endif
            <p class="catatan">Lokasi berasal dari GPS smartphone Anda selama penyewaan berlangsung, bukan tracker fisik kendaraan.</p>
        </section>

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
                <p class="catatan">Belum ada data pengembalian.</p>
            @endif
        </section>

        <section class="panel">
            <h2>Riwayat Penyewaan Terakhir</h2>
            @if($riwayatTerakhir->isNotEmpty())
                <div class="table-wrap">
                <table>
                    <thead><tr><th>Kode</th><th>Kendaraan</th><th>Tanggal</th><th>Status</th><th>Total</th><th>Sisa Tagihan</th><th>Pembayaran</th></tr></thead>
                    <tbody>
                    @foreach($riwayatTerakhir as $item)
                        <tr>
                            <td>{{ $item->kode_penyewaan }}</td>
                            <td>{{ $item->kendaraan->nama_kendaraan }}</td>
                            <td>{{ $item->tanggal_sewa->format('d/m/Y') }} s.d. {{ $item->tanggal_rencana_kembali->format('d/m/Y') }}</td>
                            <td><span class="badge">{{ ucfirst($item->status) }}</span></td>
                            <td>Rp {{ number_format($item->total_biaya, 0, ',', '.') }}</td>
                            <td>Rp {{ number_format($item->sisa_tagihan, 0, ',', '.') }}</td>
                            <td>{{ $item->status_pembayaran_ringkas }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
                </div>
                <p class="catatan" style="margin-top:12px;"><a href="{{ route('customer.penyewaan.riwayat') }}">Lihat riwayat lengkap, QRIS, dan unggah bukti pembayaran</a></p>
            @else
                <p class="catatan">Belum ada riwayat penyewaan.</p>
            @endif
        </section>
        @endif
    </main>
</body>
</html>
