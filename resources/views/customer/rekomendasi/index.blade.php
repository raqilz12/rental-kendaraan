<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rekomendasi Kendaraan | RENTALKU</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="alternate icon" href="{{ asset('favicon.ico') }}">
    <style>
        * { margin:0; padding:0; box-sizing:border-box; font-family:Arial, Helvetica, sans-serif; }
        body { background:#f4f7fb; color:#1e293b; }
        .navbar { background:#142b4a; color:#fff; padding:18px 6%; display:flex; justify-content:space-between; align-items:center; }
        .logo { font-size:24px; font-weight:800; letter-spacing:.5px; }
        .logo span { color:#60a5fa; }
        .navbar a { color:#fff; text-decoration:none; font-weight:600; }
        .container { max-width:1100px; margin:0 auto; padding:32px 20px 56px; }
        h1 { color:#142b4a; margin-bottom:8px; }
        .sub { color:#64748b; margin-bottom:24px; }
        .card { background:#fff; border-radius:16px; box-shadow:0 4px 18px rgba(20,43,74,.08); padding:24px; margin-bottom:24px; }
        .grid-form { display:grid; grid-template-columns:repeat(auto-fit,minmax(180px,1fr)); gap:16px; }
        label { display:block; font-weight:700; font-size:14px; margin-bottom:6px; color:#142b4a; }
        input, select { width:100%; padding:11px 12px; border:1px solid #cbd5e1; border-radius:10px; font-size:15px; }
        .error { color:#dc2626; font-size:13px; margin-top:4px; }
        .btn { display:inline-block; background:#2563eb; color:#fff; border:none; cursor:pointer; font-weight:700; padding:12px 26px; border-radius:999px; text-decoration:none; font-size:15px; }
        .btn-abu { background:#e2e8f0; color:#142b4a; }
        .bobot { display:grid; grid-template-columns:repeat(auto-fit,minmax(200px,1fr)); gap:14px; }
        .bobot div { background:#eff6ff; border-radius:12px; padding:14px; }
        .bobot strong { color:#142b4a; }
        .hasil { display:grid; grid-template-columns:repeat(auto-fit,minmax(320px,1fr)); gap:20px; }
        .kendaraan { background:#fff; border-radius:16px; box-shadow:0 4px 18px rgba(20,43,74,.08); overflow:hidden; display:flex; flex-direction:column; }
        .kendaraan img { width:100%; height:180px; object-fit:cover; background:#dbeafe; }
        .tanpa-foto { height:180px; background:linear-gradient(135deg,#142b4a,#2563eb); color:#fff; display:flex; align-items:center; justify-content:center; font-size:22px; font-weight:800; }
        .isi { padding:18px; display:flex; flex-direction:column; gap:10px; flex:1; }
        .peringkat { display:inline-block; background:#142b4a; color:#fff; font-weight:800; border-radius:999px; padding:3px 12px; font-size:13px; }
        .badge { display:inline-block; border-radius:999px; padding:3px 11px; font-size:12px; font-weight:700; }
        .badge-hijau { background:#dcfce7; color:#166534; }
        .badge-merah { background:#fee2e2; color:#991b1b; }
        .badge-kuning { background:#fef9c3; color:#854d0e; }
        .bar { background:#e2e8f0; border-radius:999px; height:12px; overflow:hidden; }
        .bar span { display:block; height:100%; background:linear-gradient(90deg,#2563eb,#60a5fa); }
        .rincian { font-size:14px; color:#475569; display:grid; grid-template-columns:1fr 1fr; gap:4px 14px; }
        .alasan { font-size:14px; color:#334155; padding-left:18px; }
        .harga { font-size:20px; font-weight:800; color:#142b4a; }
        .aksi { margin-top:auto; display:flex; gap:10px; }
        .aksi .btn { flex:1; text-align:center; padding:11px 8px; }
        .kosong { text-align:center; color:#64748b; padding:36px 16px; }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="logo">RENTAL<span>KU</span></div>
        <div style="display:flex;gap:18px;flex-wrap:wrap;"><a href="{{ route('customer.dashboard') }}">Dashboard</a><a href="{{ route('customer.rekomendasi.index') }}">Rekomendasi</a><a href="{{ route('customer.penyewaan.riwayat') }}">Riwayat Penyewaan</a><a href="{{ route('customer.profil.index') }}">Profil</a></div>
    </nav>

    <main class="container">
        <h1>Rekomendasi Kendaraan</h1>
        <p class="sub">Ceritakan kebutuhan Anda, sistem menilai setiap kendaraan dengan skor berbobot (Weighted Scoring) dan mengurutkan yang paling cocok.</p>

        <section class="card">
            <form method="GET" action="{{ route('customer.rekomendasi.index') }}">
                <div class="grid-form">
                    <div>
                        <label for="penumpang">Jumlah Penumpang *</label>
                        <input type="number" id="penumpang" name="penumpang" min="1" max="50" required
                               value="{{ old('penumpang', $kebutuhan['penumpang'] ?? '') }}" placeholder="Mis. 5">
                        @error('penumpang')<p class="error">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="budget">Budget Maks / Hari (Rp)</label>
                        <input type="number" id="budget" name="budget" min="1" step="1000"
                               value="{{ old('budget', $kebutuhan['budget'] ?? '') }}" placeholder="Opsional">
                        @error('budget')<p class="error">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="transmisi">Transmisi</label>
                        <select id="transmisi" name="transmisi">
                            <option value="">Semua transmisi</option>
                            @foreach($opsiTransmisi as $opsi)
                                <option value="{{ $opsi }}" @selected(old('transmisi', $kebutuhan['transmisi'] ?? '') === $opsi)>{{ $opsi }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="jenis">Jenis Kendaraan</label>
                        <select id="jenis" name="jenis">
                            <option value="">Semua jenis</option>
                            @foreach($opsiJenis as $opsi)
                                <option value="{{ $opsi }}" @selected(old('jenis', $kebutuhan['jenis'] ?? '') === $opsi)>{{ $opsi }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="tanggal_mulai">Tanggal Mulai</label>
                        <input type="date" id="tanggal_mulai" name="tanggal_mulai"
                               value="{{ old('tanggal_mulai', $kebutuhan['tanggal_mulai'] ?? '') }}">
                        @error('tanggal_mulai')<p class="error">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="tanggal_selesai">Tanggal Selesai</label>
                        <input type="date" id="tanggal_selesai" name="tanggal_selesai"
                               value="{{ old('tanggal_selesai', $kebutuhan['tanggal_selesai'] ?? '') }}">
                        @error('tanggal_selesai')<p class="error">{{ $message }}</p>@enderror
                    </div>
                </div>
                <div style="margin-top:20px; display:flex; gap:12px; flex-wrap:wrap;">
                    <button type="submit" class="btn">Cari Rekomendasi</button>
                    <a href="{{ route('customer.rekomendasi.index') }}" class="btn btn-abu">Atur Ulang</a>
                </div>
            </form>
        </section>

        <section class="card">
            <h2 style="color:#142b4a; margin-bottom:14px;">Cara Skor Dihitung (total 100)</h2>
            <div class="bobot">
                <div><strong>Kapasitas — maks {{ $bobot['kapasitas'] }}</strong><br>Kapasitas pas dengan penumpang dapat skor tertinggi; kursi berlebih mengurangi skor bertahap. Kapasitas kurang tidak ditampilkan.</div>
                <div><strong>Harga — maks {{ $bobot['harga'] }}</strong><br>Di bawah budget skor tinggi; melebihi budget turun tajam dan ditandai. Tanpa budget, yang termurah skornya tertinggi.</div>
                <div><strong>Ketersediaan — maks {{ $bobot['ketersediaan'] }}</strong><br>Tanggal bebas bentrok dapat skor penuh; bentrok jadwal skornya 0 dan ditandai.</div>
                <div><strong>Popularitas — maks {{ $bobot['popularitas'] }}</strong><br>Dari jumlah penyewaan yang pernah selesai dan berlangsung, dibandingkan kendaraan lain.</div>
            </div>
            <p style="margin-top:14px; color:#64748b; font-size:14px;">Transmisi dan jenis yang dipilih menjadi filter: hanya kendaraan yang cocok yang dinilai. Kendaraan dalam perawatan tidak pernah direkomendasikan.</p>
        </section>

        @if($hasil !== null)
            <h2 style="color:#142b4a; margin-bottom:16px;">Hasil Rekomendasi untuk {{ $kebutuhan['penumpang'] }} Penumpang</h2>

            @if($hasil->isEmpty())
                <section class="card kosong">
                    <p><strong>Belum ada kendaraan yang muat untuk kebutuhan ini.</strong></p>
                    <p>Coba kurangi jumlah penumpang atau longgarkan filter transmisi dan jenis.</p>
                </section>
            @else
                <div class="hasil">
                    @foreach($hasil as $i => $item)
                        @php $kendaraan = $item['kendaraan']; @endphp
                        <article class="kendaraan">
                            @if($kendaraan->foto)
                                <img src="{{ asset('storage/' . $kendaraan->foto) }}" alt="{{ $kendaraan->nama_kendaraan }}">
                            @else
                                <div class="tanpa-foto">{{ $kendaraan->merek }}</div>
                            @endif
                            <div class="isi">
                                <div>
                                    <span class="peringkat">Peringkat {{ $i + 1 }}</span>
                                    @if($kebutuhan['tanggal_mulai'])
                                        @if($item['bentrok'])
                                            <span class="badge badge-merah">Bentrok jadwal</span>
                                        @else
                                            <span class="badge badge-hijau">Bebas pada tanggal pilihan</span>
                                        @endif
                                    @endif
                                    @if($item['melebihi_budget'])
                                        <span class="badge badge-kuning">Melebihi budget</span>
                                    @endif
                                </div>
                                <h3 style="color:#142b4a;">{{ $kendaraan->nama_kendaraan }} <small style="color:#64748b;">({{ $kendaraan->merek }})</small></h3>
                                <p style="color:#64748b; font-size:14px;">
                                    {{ $kendaraan->jenis_kendaraan }} &middot; {{ $kendaraan->transmisi ?? '-' }} &middot; {{ $kendaraan->kapasitas_penumpang }} penumpang
                                </p>
                                <p class="harga">Rp {{ number_format($kendaraan->harga_sewa_harian, 0, ',', '.') }} <small style="font-size:13px; color:#64748b;">/ hari</small></p>
                                @if($item['estimasi_total'])
                                    <p style="font-size:14px; color:#475569;">Estimasi {{ $item['durasi'] }} hari: <strong>Rp {{ number_format($item['estimasi_total'], 0, ',', '.') }}</strong></p>
                                @endif
                                <div>
                                    <strong>Skor total: {{ number_format($item['skor_total'], 1, ',', '.') }} / 100</strong>
                                    <div class="bar"><span style="width: {{ min(100, $item['skor_total']) }}%"></span></div>
                                </div>
                                <div class="rincian">
                                    <span>Kapasitas: {{ number_format($item['rincian']['kapasitas'], 1, ',', '.') }}/{{ $bobot['kapasitas'] }}</span>
                                    <span>Harga: {{ number_format($item['rincian']['harga'], 1, ',', '.') }}/{{ $bobot['harga'] }}</span>
                                    <span>Ketersediaan: {{ number_format($item['rincian']['ketersediaan'], 1, ',', '.') }}/{{ $bobot['ketersediaan'] }}</span>
                                    <span>Popularitas: {{ number_format($item['rincian']['popularitas'], 1, ',', '.') }}/{{ $bobot['popularitas'] }}</span>
                                </div>
                                <ul class="alasan">
                                    @foreach($item['alasan'] as $alasan)
                                        <li>{{ $alasan }}</li>
                                    @endforeach
                                </ul>
                                <div class="aksi">
                                    <a class="btn btn-abu" href="{{ route('customer.kendaraan.show', $kendaraan) }}">Lihat Detail</a>
                                    <a class="btn" href="{{ route('customer.penyewaan.create', $kendaraan) }}">Pesan</a>
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
        @endif
    </main>
</body>
</html>
