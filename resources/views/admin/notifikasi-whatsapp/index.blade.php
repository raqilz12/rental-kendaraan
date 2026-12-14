@extends('layouts.admin')

@section('title', 'Notifikasi WhatsApp | RENTALKU')
@section('heading', 'Notifikasi WhatsApp')
@section('menu', 'notifikasi-whatsapp')

@section('content')
    <section class="content">
        <div class="header">
            <h3>Pesan WhatsApp Siap Kirim ({{ $jumlahMenunggu }} menunggu)</h3>
        </div>

        <p class="hint" style="margin-bottom:18px;">
            Sistem menyusun pesan otomatis untuk kejadian penting. Pesan
            <strong>belum terkirim</strong> sampai Anda menekan tombol
            Buka WhatsApp lalu menekan kirim di WhatsApp. Status
            "Sudah dibuka" hanya berarti tautan pernah dibuka staf.
        </p>

        <form method="GET" action="{{ route('admin.notifikasi-whatsapp.index') }}" class="filters">
            <select name="status">
                <option value="">Semua Status</option>
                @foreach($daftarStatus as $nilai => $label)
                    <option value="{{ $nilai }}" @selected($filterStatus === $nilai)>
                        {{ $label }}
                    </option>
                @endforeach
            </select>
            <select name="jenis">
                <option value="">Semua Jenis</option>
                @foreach($daftarJenis as $nilai => $label)
                    <option value="{{ $nilai }}" @selected($filterJenis === $nilai)>
                        {{ $label }}
                    </option>
                @endforeach
            </select>
            <button type="submit" class="btn">Filter</button>
            <a href="{{ route('admin.notifikasi-whatsapp.index') }}" class="btn btn-muted">Reset</a>
        </form>

        @if($notifikasi->isEmpty())
            <p class="hint">Belum ada notifikasi WhatsApp.</p>
        @else
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>Waktu</th>
                            <th>Jenis</th>
                            <th>Pelanggan</th>
                            <th>Penyewaan</th>
                            <th>Pesan</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($notifikasi as $item)
                            <tr>
                                <td>{{ $item->created_at->format('d/m/Y H:i') }}</td>
                                <td>{{ $item->labelJenis() }}</td>
                                <td>
                                    {{ $item->pelanggan?->nama_lengkap ?? '-' }}<br>
                                    <small>{{ $item->nomor_tujuan }}</small>
                                </td>
                                <td>{{ $item->penyewaan?->kode_penyewaan ?? '-' }}</td>
                                <td style="white-space:pre-line;min-width:280px;">{{ $item->pesan }}</td>
                                <td>
                                    <span class="status {{ $item->status }}">{{ $item->labelStatus() }}</span>
                                    @if($item->dibuka_pada)
                                        <br><small>Dibuka {{ $item->pembuka?->name }}
                                        {{ $item->dibuka_pada->format('d/m/Y H:i') }}</small>
                                    @endif
                                </td>
                                <td>
                                    @if($item->status === 'menunggu' && auth()->user()->role === 'petugas')
                                        <form method="POST" target="_blank"
                                              action="{{ route('admin.notifikasi-whatsapp.buka', $item) }}">
                                            @csrf
                                            <button type="submit" class="btn">Buka WhatsApp</button>
                                        </form>
                                        <form method="POST" style="margin-top:6px;"
                                              action="{{ route('admin.notifikasi-whatsapp.abaikan', $item) }}">
                                            @csrf
                                            <button type="submit" class="btn btn-muted">Abaikan</button>
                                        </form>
                                    @elseif($item->status === 'sudah_dibuka' && auth()->user()->role === 'petugas')
                                        <a href="{{ $item->tautanWa() }}" target="_blank" rel="noopener"
                                           class="btn btn-muted">Buka Lagi</a>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{ $notifikasi->links() }}
        @endif
    </section>
@endsection
