@extends('layouts.admin')

@section('title', 'Catat Pengembalian | RENTALKU')
@section('heading', 'Catat Pengembalian')
@section('menu', 'pengembalian')

@section('content')
    <section class="content">
        <div class="header">
            <h3>Form Pengembalian</h3>
            <a href="{{ route('admin.pengembalian.index') }}" class="btn btn-muted">Kembali</a>
        </div>

        @if($daftarPenyewaan->isEmpty())
            <div class="empty">Tidak ada penyewaan berstatus berlangsung. Mulai sewa terlebih dahulu.</div>
        @else
            <form method="POST" action="{{ route('admin.pengembalian.store') }}">
                @csrf
                <div class="grid">
                    <div class="field full">
                        <label for="penyewaan_id">Penyewaan</label>
                        <select id="penyewaan_id" name="penyewaan_id" required>
                            <option value="">Pilih penyewaan berlangsung</option>
                            @foreach($daftarPenyewaan as $item)
                                <option value="{{ $item->id }}" @selected((int) old('penyewaan_id', $terpilih) === $item->id)>
                                    {{ $item->kode_penyewaan }} — {{ $item->pelanggan->nama_lengkap ?? '-' }} — {{ $item->kendaraan->nama_kendaraan ?? '-' }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field">
                        <label for="tanggal_pengembalian">Tanggal Pengembalian</label>
                        <input id="tanggal_pengembalian" type="datetime-local" name="tanggal_pengembalian" value="{{ old('tanggal_pengembalian', now()->format('Y-m-d\TH:i')) }}" required>
                    </div>
                    <div class="field">
                        <label for="biaya_kerusakan">Biaya Kerusakan</label>
                        <input id="biaya_kerusakan" type="number" min="0" step="1000" name="biaya_kerusakan" value="{{ old('biaya_kerusakan', 0) }}">
                    </div>
                    <div class="field">
                        <label for="kondisi_sebelum">Kondisi Sebelum</label>
                        <input id="kondisi_sebelum" type="text" name="kondisi_sebelum" value="{{ old('kondisi_sebelum') }}">
                    </div>
                    <div class="field">
                        <label for="kondisi_sesudah">Kondisi Sesudah</label>
                        <input id="kondisi_sesudah" type="text" name="kondisi_sesudah" value="{{ old('kondisi_sesudah') }}">
                    </div>
                    <div class="field full">
                        <label for="catatan">Catatan</label>
                        <textarea id="catatan" name="catatan" rows="3">{{ old('catatan') }}</textarea>
                    </div>
                </div>
                <p class="hint" style="margin-top:12px;">Denda keterlambatan dihitung otomatis dari selisih tanggal rencana kembali dengan tanggal pengembalian, dikali harga sewa harian.</p>
                <div class="actions">
                    <button type="submit" class="btn">Simpan Pengembalian</button>
                </div>
            </form>
        @endif
    </section>
@endsection
