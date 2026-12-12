<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pesan Kendaraan | RENTALKU</title>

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

        .back {
            color: white;
            text-decoration: none;
            font-size: 14px;
        }

        .container {
            max-width: 900px;
            margin: 35px auto;
            padding: 0 20px;
        }

        .heading {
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

        .card {
            background: white;
            border-radius: 14px;
            padding: 28px;
            border: 1px solid #e8edf4;
            box-shadow: 0 4px 15px rgba(0,0,0,.05);
        }

        .vehicle {
            display: flex;
            gap: 20px;
            padding-bottom: 24px;
            margin-bottom: 24px;
            border-bottom: 1px solid #edf0f5;
        }

        .vehicle img {
            width: 190px;
            height: 135px;
            object-fit: cover;
            border-radius: 10px;
        }

        .vehicle-info h2 {
            color: #142b4a;
            font-size: 20px;
            margin: 8px 0;
        }

        .vehicle-info p {
            color: #64748b;
            font-size: 13px;
            margin-bottom: 6px;
        }

        .price {
            color: #1d4ed8 !important;
            font-size: 17px !important;
            font-weight: bold;
            margin-top: 12px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        label {
            display: block;
            font-size: 14px;
            font-weight: bold;
            color: #334155;
            margin-bottom: 8px;
        }

        input, textarea {
            width: 100%;
            padding: 12px 14px;
            border: 1px solid #cbd5e1;
            border-radius: 7px;
            font-size: 14px;
            outline: none;
        }

        input:focus, textarea:focus {
            border-color: #2563eb;
        }

        textarea {
            resize: vertical;
            min-height: 90px;
        }

        .error {
            color: #dc2626;
            font-size: 12px;
            margin-top: 6px;
        }

        .alert {
            background: #fee2e2;
            color: #991b1b;
            padding: 12px;
            border-radius: 7px;
            margin-bottom: 18px;
            font-size: 14px;
        }

        .buttons {
            display: flex;
            gap: 12px;
            margin-top: 25px;
        }

        .btn {
            padding: 12px 20px;
            border-radius: 7px;
            text-decoration: none;
            border: none;
            cursor: pointer;
            font-size: 14px;
            font-weight: bold;
        }

        .btn-submit {
            background: #2563eb;
            color: white;
        }

        .btn-submit:hover {
            background: #1d4ed8;
        }

        .btn-back {
            background: #e2e8f0;
            color: #334155;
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
            .vehicle {
                flex-direction: column;
            }

            .vehicle img {
                width: 100%;
                height: 190px;
            }

            .card {
                padding: 20px;
            }

            .buttons {
                flex-direction: column;
            }

            .btn {
                text-align: center;
            }
        }
    </style>
</head>

<body>

<nav class="navbar">
    <div class="logo">RENTAL<span>KU</span></div>
    <a href="{{ route('customer.dashboard') }}" class="back">
        ← Kembali ke Dashboard
    </a>
</nav>

<main class="container">

    <div class="heading">
        <h1>Form Pemesanan Kendaraan</h1>
        <p>Lengkapi tanggal penyewaan untuk mengajukan pemesanan.</p>
    </div>

    <div class="card">

        <div class="vehicle">
            @if($kendaraan->foto)
                <img
                    src="{{ asset('storage/' . $kendaraan->foto) }}"
                    alt="{{ $kendaraan->nama_kendaraan }}"
                >
            @else
                <img
                    src="https://placehold.co/400x300?text=Foto+Kendaraan"
                    alt="Foto kendaraan"
                >
            @endif

            <div class="vehicle-info">
                <p>{{ $kendaraan->jenis_kendaraan }}</p>
                <h2>{{ $kendaraan->nama_kendaraan }}</h2>
                <p>Merek: {{ $kendaraan->merek }}</p>
                <p>Transmisi: {{ $kendaraan->transmisi ?? '-' }}</p>
                <p class="price">
                    Rp {{ number_format($kendaraan->harga_sewa_harian, 0, ',', '.') }} / hari
                </p>
            </div>
        </div>

        @if(session('error'))
            <div class="alert">{{ session('error') }}</div>
        @endif

        @if($kendaraan->status === 'disewa')
            <div class="alert">
                Kendaraan ini sedang disewa. Anda tetap dapat mengajukan
                pemesanan untuk tanggal lain; sistem akan menolak tanggal
                yang bertabrakan dengan penyewaan yang sudah ada.
            </div>
        @endif

        @if($errors->any())
            <div class="alert">
                @foreach($errors->all() as $pesan)
                    <div>{{ $pesan }}</div>
                @endforeach
            </div>
        @endif

        <form
            method="POST"
            action="{{ route('customer.penyewaan.store', $kendaraan->id) }}"
        >
            @csrf

            <div class="form-group">
                <label for="tanggal_sewa">Tanggal Mulai Sewa</label>
                <input
                    type="date"
                    id="tanggal_sewa"
                    name="tanggal_sewa"
                    min="{{ date('Y-m-d') }}"
                    value="{{ old('tanggal_sewa') }}"
                    required
                >
                @error('tanggal_sewa')
                    <div class="error">{{ $message }}</div>
                @enderror
            </div>

            <div class="form-group">
                <label for="tanggal_rencana_kembali">Tanggal Rencana Pengembalian</label>
                <input
                    type="date"
                    id="tanggal_rencana_kembali"
                    name="tanggal_rencana_kembali"
                    min="{{ date('Y-m-d', strtotime('+1 day')) }}"
                    value="{{ old('tanggal_rencana_kembali') }}"
                    required
                >
                @error('tanggal_rencana_kembali')
                    <div class="error">{{ $message }}</div>
                @enderror
            </div>

            <div class="form-group">
                <label for="catatan">Catatan (Opsional)</label>
                <textarea
                    id="catatan"
                    name="catatan"
                    placeholder="Tambahkan catatan jika diperlukan..."
                >{{ old('catatan') }}</textarea>
                @error('catatan')
                    <div class="error">{{ $message }}</div>
                @enderror
            </div>

            <div class="buttons">
                <button type="submit" class="btn btn-submit">
                    Ajukan Pemesanan
                </button>

                <a href="{{ route('customer.dashboard') }}" class="btn btn-back">
                    Batal
                </a>
            </div>
        </form>

    </div>
</main>

<footer>
    &copy; {{ date('Y') }} <strong>RENTALKU</strong>.
    Sistem Informasi Rental Kendaraan.
</footer>

</body>
</html>
