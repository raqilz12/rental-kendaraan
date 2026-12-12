@extends('layouts.admin')

@section('title', 'Geofencing | RENTALKU')
@section('heading', 'Zona Geofencing')
@section('menu', 'geofence')

@section('content')
    <section class="content">
        <div class="header">
            <h3>Daftar Zona Geofence</h3>
            @if(auth()->user()->role === 'admin')
                <a href="{{ route('admin.geofence.create') }}" class="btn">+ Tambah Zona</a>
            @endif
        </div>

        <p class="hint" style="margin-bottom:16px;">
            Titik GPS pelanggan dievaluasi terhadap zona aktif, baik lingkaran
            (Haversine ke titik pusat) maupun poligon (Point-in-Polygon).
            Kendaraan dianggap di dalam area bila berada di dalam salah satu
            zona aktif; status dan jaraknya dicatat pada setiap titik GPS.
        </p>

        @if($geofences->isEmpty())
            <div class="empty">
                <h3 style="margin-bottom:8px;">Belum ada zona geofence</h3>
                <p>
                    Selama belum ada zona aktif, titik GPS tetap tersimpan tetapi
                    status geofence-nya belum dievaluasi.
                </p>
            </div>
        @else
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>Nama Zona</th>
                            <th>Titik Pusat</th>
                            <th>Bentuk Zona</th>
                            <th>Status</th>
                            <th>Titik GPS</th>
                            <th>Di Luar Area</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($geofences as $geofence)
                            <tr>
                                <td>
                                    <a href="{{ route('admin.geofence.show', $geofence) }}" class="edit">
                                        {{ $geofence->nama }}
                                    </a>
                                    @if($geofence->keterangan)
                                        <br><small>{{ $geofence->keterangan }}</small>
                                    @endif
                                </td>
                                <td>
                                    {{ number_format((float) $geofence->latitude, 7) }},
                                    {{ number_format((float) $geofence->longitude, 7) }}
                                </td>
                                <td>
                                    @if(($geofence->tipe ?? 'lingkaran') === 'poligon')
                                        <span class="status">Poligon</span><br>
                                        {{ count($geofence->poligon ?? []) }} titik sudut
                                    @else
                                        <span class="status">Lingkaran</span><br>
                                        Radius {{ number_format((int) $geofence->radius_meter) }} meter
                                    @endif
                                </td>
                                <td>
                                    <span class="status {{ $geofence->aktif ? 'aktif' : 'nonaktif' }}">
                                        {{ $geofence->aktif ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </td>
                                <td>{{ number_format($geofence->total_titik) }}</td>
                                <td>{{ number_format($geofence->total_di_luar) }}</td>
                                <td>
                                    <div class="action">
                                        <a href="{{ route('admin.geofence.show', $geofence) }}" class="edit">Detail</a>
                                        @if(auth()->user()->role === 'admin')
                                            <a href="{{ route('admin.geofence.edit', $geofence) }}" class="edit">Edit</a>
                                            <form method="POST" action="{{ route('admin.geofence.toggle-aktif', $geofence) }}">
                                                @csrf
                                                <button type="submit" class="edit" style="border:0;background:none;cursor:pointer;font-size:14px;">
                                                    {{ $geofence->aktif ? 'Nonaktifkan' : 'Aktifkan' }}
                                                </button>
                                            </form>
                                            <form method="POST" action="{{ route('admin.geofence.destroy', $geofence) }}"
                                                  onsubmit="return confirm('Hapus zona geofence ini? Riwayat titik GPS tetap tersimpan.');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="delete">Hapus</button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="pager">
                {{ $geofences->links() }}
            </div>
        @endif
    </section>
@endsection
