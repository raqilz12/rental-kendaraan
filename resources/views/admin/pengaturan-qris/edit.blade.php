@extends('layouts.admin')

@section('title', 'Pengaturan QRIS | RENTALKU')
@section('heading', 'Pengaturan QRIS Merchant')
@section('menu', 'pengaturan-qris')

@section('content')
    <section class="content">
        <div class="header">
            <h3>QRIS Merchant Tetap</h3>
        </div>

        <p class="hint" style="margin-bottom:18px;">
            Gambar QRIS ini ditampilkan ke semua customer yang membayar dengan QRIS.
            Customer memindai QRIS, membayar sesuai nominal tagihannya, lalu mengunggah
            bukti pembayaran. Status pembayaran menjadi <strong>Menunggu Verifikasi</strong>
            dan baru <strong>Berhasil</strong> setelah Anda memverifikasinya secara manual
            melalui aplikasi merchant. Sistem tidak memverifikasi pembayaran secara otomatis.
        </p>

        @if($pengaturan->gambar_qris)
            <div style="margin-bottom:18px;">
                <p style="margin-bottom:10px;"><strong>QRIS saat ini ({{ $pengaturan->nama_merchant }}):</strong></p>
                <img src="{{ asset('storage/'.$pengaturan->gambar_qris) }}"
                     alt="QRIS {{ $pengaturan->nama_merchant }}"
                     style="max-width:260px;background:white;padding:10px;border:1px solid #e2e8f0;border-radius:10px;">
            </div>
        @else
            <p class="alert error">
                Gambar QRIS belum diatur. Customer akan melihat pesan untuk menghubungi admin
                sampai gambar QRIS diunggah di sini.
            </p>
        @endif

        <form method="POST" action="{{ route('admin.pengaturan-qris.update') }}" enctype="multipart/form-data">
            @csrf
            @method('PUT')

            <div class="grid">
                <div class="field">
                    <label for="nama_merchant">Nama Merchant</label>
                    <input type="text" id="nama_merchant" name="nama_merchant"
                           value="{{ old('nama_merchant', $pengaturan->nama_merchant) }}" required>
                </div>

                <div class="field">
                    <label for="gambar_qris">Gambar QRIS</label>
                    <input type="file" id="gambar_qris" name="gambar_qris"
                           accept=".jpg,.jpeg,.png,.webp">
                    <small>Format JPG, PNG, atau WEBP, maksimal 2 MB. Kosongkan bila tidak ingin mengganti gambar.</small>
                </div>

                <div class="field full">
                    <label for="keterangan">Keterangan untuk Customer</label>
                    <textarea id="keterangan" name="keterangan" rows="3"
                              placeholder="Contoh: Pastikan nama merchant yang muncul adalah RENTALKU.">{{ old('keterangan', $pengaturan->keterangan) }}</textarea>
                </div>
            </div>

            <div class="actions">
                <button type="submit" class="btn">Simpan Pengaturan QRIS</button>
            </div>
        </form>

        @if($pengaturan->diperbaruiOleh || $pengaturan->updated_at)
            <p class="hint" style="margin-top:16px;">
                Terakhir diperbarui
                @if($pengaturan->diperbaruiOleh)
                    oleh {{ $pengaturan->diperbaruiOleh->name }}
                @endif
                @if($pengaturan->updated_at)
                    pada {{ $pengaturan->updated_at->format('d/m/Y H:i') }}
                @endif
                .
            </p>
        @endif
    </section>
@endsection
