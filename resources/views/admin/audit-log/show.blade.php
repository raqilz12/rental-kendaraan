@extends('layouts.admin')

@section('title', 'Detail Audit Log | RENTALKU')
@section('heading', 'Detail Audit Log')
@section('menu', 'audit-log')

@section('content')
    <section class="content">
        <div class="header">
            <h3>{{ $auditLog->deskripsi }}</h3>
            <a href="{{ route('admin.audit-log.index') }}" class="btn btn-muted">Kembali</a>
        </div>

        <dl class="detail-grid" style="margin-bottom:22px;">
            <dt>Waktu</dt>
            <dd>{{ $auditLog->created_at?->format('d/m/Y H:i:s') }}</dd>

            <dt>Pengguna</dt>
            <dd>
                {{ $auditLog->nama_pengguna ?? 'Sistem' }}
                @if($auditLog->role_pengguna)
                    ({{ $auditLog->role_pengguna }})
                @endif
            </dd>

            <dt>Aksi</dt>
            <dd>
                <span class="status {{ $auditLog->aksi }}">
                    {{ $daftarAksi[$auditLog->aksi] ?? $auditLog->aksi }}
                </span>
            </dd>

            <dt>Modul</dt>
            <dd>{{ $daftarModul[$auditLog->modul] ?? $auditLog->modul }}</dd>

            <dt>Data terkait</dt>
            <dd>
                @if($auditLog->model_type)
                    {{ class_basename($auditLog->model_type) }} #{{ $auditLog->model_id }}
                @else
                    -
                @endif
            </dd>

            <dt>Alamat IP</dt>
            <dd>{{ $auditLog->ip_address ?? '-' }}</dd>

            <dt>User Agent</dt>
            <dd>{{ $auditLog->user_agent ?? '-' }}</dd>
        </dl>

        @php
            $tampilNilai = function ($nilai) {
                if ($nilai === null) {
                    return '-';
                }
                if (is_bool($nilai)) {
                    return $nilai ? 'Ya' : 'Tidak';
                }
                if (is_array($nilai)) {
                    return json_encode($nilai, JSON_UNESCAPED_SLASHES);
                }
                return (string) $nilai;
            };
            $fieldSemua = collect(array_keys($auditLog->data_lama ?? []))
                ->merge(array_keys($auditLog->data_baru ?? []))
                ->unique();
        @endphp

        @if($fieldSemua->isEmpty())
            <div class="empty">Tidak ada rincian data lama/baru untuk kejadian ini.</div>
        @else
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>Field</th>
                            <th>Data Lama</th>
                            <th>Data Baru</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($fieldSemua as $field)
                            <tr>
                                <td><strong>{{ $field }}</strong></td>
                                <td>{{ $tampilNilai($auditLog->data_lama[$field] ?? null) }}</td>
                                <td>{{ $tampilNilai($auditLog->data_baru[$field] ?? null) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
@endsection
