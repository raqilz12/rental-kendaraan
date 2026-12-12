@extends('layouts.admin')

@section('title', 'Audit Log | RENTALKU')
@section('heading', 'Audit Log')
@section('menu', 'audit-log')

@section('content')
    <section class="content">
        <div class="header">
            <h3>Jejak Aktivitas Sistem</h3>
        </div>

        <p class="hint" style="margin-bottom:18px;">
            Setiap pembuatan, perubahan, dan penghapusan data operasional
            tercatat di sini beserta pengguna yang melakukannya. Titik GPS
            tidak dicatat karena masuk sangat sering. Audit log hanya dapat
            dibaca dan tidak dapat diubah dari halaman ini.
        </p>

        <form method="GET" action="{{ route('admin.audit-log.index') }}" class="filters">
            <input type="text" name="pencarian" placeholder="Cari deskripsi atau nama pengguna..."
                   value="{{ $filter['pencarian'] ?? '' }}">

            <select name="modul">
                <option value="">Semua Modul</option>
                @foreach($daftarModul as $nilai => $label)
                    <option value="{{ $nilai }}" @selected(($filter['modul'] ?? '') === $nilai)>
                        {{ $label }}
                    </option>
                @endforeach
            </select>

            <select name="aksi">
                <option value="">Semua Aksi</option>
                @foreach($daftarAksi as $nilai => $label)
                    <option value="{{ $nilai }}" @selected(($filter['aksi'] ?? '') === $nilai)>
                        {{ $label }}
                    </option>
                @endforeach
            </select>

            <select name="user_id">
                <option value="">Semua Pengguna</option>
                @foreach($daftarPengguna as $pengguna)
                    <option value="{{ $pengguna->id }}" @selected((string) ($filter['user_id'] ?? '') === (string) $pengguna->id)>
                        {{ $pengguna->name }} ({{ $pengguna->role }})
                    </option>
                @endforeach
            </select>

            <input type="date" name="tanggal_mulai" value="{{ $filter['tanggal_mulai'] ?? '' }}"
                   title="Tanggal mulai">
            <input type="date" name="tanggal_selesai" value="{{ $filter['tanggal_selesai'] ?? '' }}"
                   title="Tanggal selesai">

            <button type="submit" class="btn">Filter</button>
            <a href="{{ route('admin.audit-log.index') }}" class="btn btn-muted">Reset</a>
        </form>

        @if($auditLogs->isEmpty())
            <div class="empty">
                Belum ada audit log yang cocok dengan filter.
            </div>
        @else
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>Waktu</th>
                            <th>Pengguna</th>
                            <th>Aksi</th>
                            <th>Modul</th>
                            <th>Deskripsi</th>
                            <th>Alamat IP</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($auditLogs as $log)
                            <tr>
                                <td>{{ $log->created_at?->format('d/m/Y H:i:s') }}</td>
                                <td>
                                    {{ $log->nama_pengguna ?? 'Sistem' }}
                                    @if($log->role_pengguna)
                                        <br><small class="hint">{{ $log->role_pengguna }}</small>
                                    @endif
                                </td>
                                <td>
                                    <span class="status {{ $log->aksi }}">
                                        {{ $daftarAksi[$log->aksi] ?? $log->aksi }}
                                    </span>
                                </td>
                                <td>{{ $daftarModul[$log->modul] ?? $log->modul }}</td>
                                <td>{{ $log->deskripsi }}</td>
                                <td>{{ $log->ip_address ?? '-' }}</td>
                                <td>
                                    <a href="{{ route('admin.audit-log.show', $log) }}" class="edit">Detail</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{ $auditLogs->links() }}
        @endif
    </section>
@endsection
