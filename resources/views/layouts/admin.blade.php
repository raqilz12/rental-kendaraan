<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'RENTALKU')</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="alternate icon" href="{{ asset('favicon.ico') }}">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: Arial, sans-serif; }
        body { background: #f4f7fb; color: #1e293b; }
        .sidebar {
            width: 250px; height: 100vh; background: #142b4a; color: white;
            position: fixed; top: 0; left: 0; padding: 25px 18px; overflow-y: auto;
        }
        .brand { font-size: 21px; font-weight: bold; margin-bottom: 32px; }
        .brand span { color: #60a5fa; }
        .menu-title { color: #9fb1c8; font-size: 12px; margin: 18px 10px 12px; letter-spacing: .04em; }
        .menu a {
            display: block; padding: 13px 12px; margin-bottom: 7px; color: #dbeafe;
            text-decoration: none; border-radius: 8px; font-size: 14px;
        }
        .menu a.active, .menu a:hover { background: #2563eb; color: white; }
        .btn-logout {
            width: 100%; padding: 13px; margin-top: 25px; background: #dc2626; color: white;
            border: 0; border-radius: 8px; cursor: pointer; font-size: 14px;
        }
        .main { margin-left: 250px; padding: 30px; }
        .topbar { display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px; gap: 12px; }
        .topbar h2 { font-size: 24px; }
        .profile { background: white; padding: 12px 18px; border-radius: 10px; font-size: 14px; }
        .content, .card-panel {
            background: white; padding: 22px; border-radius: 12px;
            box-shadow: 0 3px 12px rgba(0,0,0,.04);
        }
        .header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 18px; gap: 12px; }
        .header h3 { font-size: 18px; }
        .btn, button.btn {
            display: inline-block; background: #2563eb; color: white; padding: 11px 16px;
            border-radius: 8px; text-decoration: none; border: none; cursor: pointer; font-size: 14px;
        }
        .btn:hover, button.btn:hover { background: #1d4ed8; }
        .btn-muted { background: #64748b; }
        .btn-muted:hover { background: #475569; }
        .btn-danger { background: #dc2626; }
        .alert { padding: 13px 14px; margin-bottom: 16px; border-radius: 8px; }
        .alert.success { background: #dcfce7; color: #166534; }
        .alert.error { background: #fee2e2; color: #991b1b; }
        .filters { display: flex; flex-wrap: wrap; gap: 10px; margin-bottom: 18px; }
        .filters input, .filters select, .field input, .field select, .field textarea {
            padding: 11px 12px; border: 1px solid #cbd5e1; border-radius: 8px; background: white; font-size: 14px;
        }
        .filters input { min-width: 220px; }
        .table-responsive { width: 100%; overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; min-width: 760px; font-size: 14px; }
        th, td { padding: 12px; border-bottom: 1px solid #e2e8f0; text-align: left; vertical-align: middle; }
        th { background: #f8fafc; color: #475569; font-weight: 600; }
        tr:hover td { background: #f8fafc; }
        .status { padding: 5px 10px; border-radius: 20px; font-size: 12px; display: inline-block; background: #e2e8f0; color: #334155; }
        .tersedia, .aktif, .berhasil, .selesai, .di_dalam { background: #dcfce7; color: #166534; }
        .disewa, .berlangsung, .dikonfirmasi { background: #dbeafe; color: #1e40af; }
        .perawatan, .menunggu { background: #fef3c7; color: #92400e; }
        .menunggu_verifikasi { background: #ffedd5; color: #9a3412; }
        .dibuat { background: #dcfce7; color: #166534; }
        .diperbarui { background: #dbeafe; color: #1e40af; }
        .dihapus { background: #fee2e2; color: #991b1b; }
        .sudah_dibuka { background: #dcfce7; color: #166534; }
        .diabaikan { background: #e2e8f0; color: #64748b; }
        .nonaktif, .dibatalkan, .ditolak, .di_luar { background: #fee2e2; color: #991b1b; }
        .action { display: flex; align-items: center; gap: 12px; }
        .edit { color: #2563eb; text-decoration: none; }
        .delete { color: #dc2626; border: none; background: none; cursor: pointer; font-size: 14px; }
        .foto-kendaraan { width: 96px; height: 68px; object-fit: cover; border-radius: 8px; border: 1px solid #e2e8f0; }
        .foto-kosong {
            width: 96px; height: 68px; display: flex; justify-content: center; align-items: center;
            background: #e2e8f0; color: #64748b; border-radius: 8px; font-size: 11px; text-align: center;
        }
        .empty { padding: 28px; text-align: center; color: #64748b; background: #f8fafc; border-radius: 8px; }
        .pager { display: flex; gap: 10px; align-items: center; margin-top: 18px; flex-wrap: wrap; }
        .pager a, .pager span {
            padding: 8px 12px; border-radius: 8px; background: white; border: 1px solid #e2e8f0;
            text-decoration: none; color: #1e293b; font-size: 13px;
        }
        .pager a:hover { background: #2563eb; color: white; border-color: #2563eb; }
        .pager .disabled { color: #94a3b8; }
        .grid { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
        .field { display: flex; flex-direction: column; gap: 7px; }
        .field.full { grid-column: 1 / -1; }
        .field label { font-size: 14px; font-weight: 600; }
        .field small, .hint { color: #64748b; font-size: 12px; }
        .ringkasan { margin-top: 16px; padding: 14px 16px; background: #eff6ff; border-radius: 10px; color: #1e3a8a; }
        .ringkasan p { margin-top: 6px; }
        .error-list { color: #dc2626; margin-bottom: 14px; padding-left: 18px; }
        .actions { margin-top: 20px; display: flex; gap: 10px; flex-wrap: wrap; }
        .preview { max-width: 220px; border-radius: 8px; margin-top: 8px; border: 1px solid #e2e8f0; }
        .detail-grid { display: grid; grid-template-columns: 180px 1fr; gap: 10px 16px; font-size: 14px; }
        .detail-grid dt { color: #64748b; }
        .welcome {
            background: linear-gradient(120deg, #1e40af, #3b82f6); color: white;
            padding: 28px; border-radius: 14px; margin-bottom: 22px;
        }
        .welcome h2 { margin-bottom: 8px; font-size: 22px; }
        .stats { display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px; margin-bottom: 22px; }
        .stat { background: white; padding: 20px; border-radius: 12px; box-shadow: 0 3px 12px rgba(0,0,0,.04); }
        .stat p { color: #64748b; font-size: 13px; margin-bottom: 8px; }
        .stat h2 { font-size: 26px; color: #1e40af; }
        @media (max-width: 1100px) { .stats { grid-template-columns: repeat(2, 1fr); } }
        @media (max-width: 768px) {
            .sidebar { width: 190px; }
            .main { margin-left: 190px; padding: 16px; }
            .header, .topbar { align-items: flex-start; flex-direction: column; }
            .grid, .detail-grid, .stats { grid-template-columns: 1fr; }
        }
    </style>
    @stack('styles')
</head>
<body>
    @php($menu = trim($__env->yieldContent('menu')))
    <aside class="sidebar">
        <div class="brand">RENTAL<span>KU</span></div>
        <div class="menu-title">MENU UTAMA</div>
        
<nav class="menu">

    @if(Auth::user()->role === 'admin')

        <div class="menu-title">MENU OWNER</div>

        <a href="{{ route('admin.dashboard') }}"
           @class(['active' => $menu === 'dashboard'])>
            Dashboard
        </a>

        <a href="{{ route('admin.kendaraan.index') }}"
           @class(['active' => $menu === 'kendaraan'])>
            Data Kendaraan
        </a>

        <a href="{{ route('admin.pelanggan.index') }}"
           @class(['active' => $menu === 'pelanggan'])>
            Data Pelanggan
        </a>

        <a href="{{ route('admin.penyewaan.index') }}"
           @class(['active' => $menu === 'penyewaan'])>
            Data Penyewaan
        </a>

        <a href="{{ route('admin.pembayaran.index') }}"
           @class(['active' => $menu === 'pembayaran'])>
            Data Pembayaran
        </a>

        <a href="{{ route('admin.pengembalian.index') }}"
           @class(['active' => $menu === 'pengembalian'])>
            Data Pengembalian
        </a>

        <a href="{{ route('admin.pengaturan-qris.edit') }}"
           @class(['active' => $menu === 'pengaturan-qris'])>
            Pengaturan QRIS
        </a>

        <a href="{{ route('admin.peta.index') }}"
           @class(['active' => $menu === 'peta'])>
            Peta Pelacakan
        </a>

        <a href="{{ route('admin.geofence.index') }}"
           @class(['active' => $menu === 'geofence'])>
            Geofencing
        </a>

        <a href="{{ route('admin.laporan.index') }}"
           @class(['active' => $menu === 'laporan'])>
            Laporan
        </a>

        <a href="{{ route('admin.petugas.index') }}"
           @class(['active' => $menu === 'petugas'])>
            Data Petugas
        </a>

        <a href="{{ route('admin.audit-log.index') }}"
           @class(['active' => $menu === 'audit-log'])>
            Audit Log
        </a>

        <a href="{{ route('admin.notifikasi-whatsapp.index') }}"
           @class(['active' => $menu === 'notifikasi-whatsapp'])>
            Notifikasi WhatsApp
            @php($waMenunggu = \Illuminate\Support\Facades\Schema::hasTable('notifikasi_whatsapp')
                ? \App\Models\NotifikasiWhatsapp::where('status', 'menunggu')->count() : 0)
            @if($waMenunggu > 0)
                <span class="status menunggu">{{ $waMenunggu }}</span>
            @endif
        </a>

    @elseif(Auth::user()->role === 'petugas')

        <div class="menu-title">MENU PETUGAS</div>

        <a href="{{ route('petugas.dashboard') }}"
           @class(['active' => $menu === 'dashboard'])>
            Dashboard
        </a>

        <a href="{{ route('admin.kendaraan.index') }}"
           @class(['active' => $menu === 'kendaraan'])>
            Data Kendaraan
        </a>

        <a href="{{ route('admin.pelanggan.index') }}"
           @class(['active' => $menu === 'pelanggan'])>
            Data Pelanggan
        </a>

        <a href="{{ route('admin.penyewaan.index') }}"
           @class(['active' => $menu === 'penyewaan'])>
            Data Penyewaan
        </a>

        <a href="{{ route('admin.pembayaran.index') }}"
           @class(['active' => $menu === 'pembayaran'])>
            Data Pembayaran
        </a>

        <a href="{{ route('admin.pengembalian.index') }}"
           @class(['active' => $menu === 'pengembalian'])>
            Data Pengembalian
        </a>

        <a href="{{ route('admin.peta.index') }}"
           @class(['active' => $menu === 'peta'])>
            Peta Pelacakan
        </a>

        <a href="{{ route('admin.geofence.index') }}"
           @class(['active' => $menu === 'geofence'])>
            Geofencing
        </a>

        <a href="{{ route('admin.notifikasi-whatsapp.index') }}"
           @class(['active' => $menu === 'notifikasi-whatsapp'])>
            Notifikasi WhatsApp
            @php($waMenunggu = \Illuminate\Support\Facades\Schema::hasTable('notifikasi_whatsapp')
                ? \App\Models\NotifikasiWhatsapp::where('status', 'menunggu')->count() : 0)
            @if($waMenunggu > 0)
                <span class="status menunggu">{{ $waMenunggu }}</span>
            @endif
        </a>

    @endif

</nav>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="btn-logout">Keluar</button>
        </form>
    </aside>

    <main class="main">
        <div class="topbar">
            <h2>@yield('heading')</h2>
            <div class="profile">
                {{ Auth::user()->name }} |
                {{ Auth::user()->role === 'admin' ? 'Owner' : 'Petugas Operasional' }}
            </div>
        </div>

        @if(session('success'))
            <div class="alert success">{{ session('success') }}</div>
        @endif
        @if(session('error'))
            <div class="alert error">{{ session('error') }}</div>
        @endif
        @if($errors->any())
            <div class="alert error">
                <ul class="error-list" style="margin:0;">
                    @foreach($errors->all() as $pesan)
                        <li>{{ $pesan }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </main>
    @stack('scripts')
</body>
</html>
