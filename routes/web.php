<?php

use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\ChecklistSerahTerimaController;
use App\Http\Controllers\CustomerPenyewaanController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DokumentasiKendaraanController;
use App\Http\Controllers\FilePrivatController;
use App\Http\Controllers\GeofenceController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\NotifikasiWhatsappController;
use App\Http\Controllers\KendaraanController;
use App\Http\Controllers\PelangganController;
use App\Http\Controllers\PetaPelacakanController;
use App\Http\Controllers\PembayaranController;
use App\Http\Controllers\PengaturanQrisController;
use App\Http\Controllers\PengembalianController;
use App\Http\Controllers\PenyewaanController;
use App\Http\Controllers\PetugasController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RekomendasiController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\PelacakanGpsController;

// Homepage publik: tamu melihat katalog kendaraan tersedia,
// pengguna login diarahkan ke dashboard sesuai role.
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/dashboard', function () {
    return redirect('/');
})->middleware(['auth'])->name('dashboard');
// Profil pengguna
Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

// Halaman staf. Nama route dan URL dipertahankan seperti sebelumnya,
// hanya pembagian hak aksesnya yang ditegaskan per peran:
//
// - Petugas lapangan menginput dan menjalankan operasional: pelanggan,
//   penyewaan, pencatatan pembayaran manual, pengembalian, dokumentasi
//   kondisi, checklist serah terima, dan pengiriman notifikasi WhatsApp.
// - Admin berperan sebagai owner: memantau data operasional (lihat saja),
//   memverifikasi/menolak pembayaran, mengelola kendaraan, akun petugas,
//   QRIS merchant, zona geofence, laporan, audit log, dan menghapus data
//   sebagai koreksi. Admin tidak menginput data operasional.

// Khusus admin/owner: pantau, setujui, kelola aset & pengaturan.
Route::middleware(['auth', 'role:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'admin'])->name('dashboard');

        Route::resource('kendaraan', KendaraanController::class)
            ->except(['index', 'show']);
        Route::resource('pelanggan', PelangganController::class)
            ->only(['destroy']);
        Route::resource('penyewaan', PenyewaanController::class)
            ->only(['destroy']);

        // Verifikasi pembayaran khusus owner: petugas yang mencatat
        // pembayaran tidak menyetujui catatannya sendiri.
        Route::post('pembayaran/{pembayaran}/verifikasi', [PembayaranController::class, 'verifikasi'])->name('pembayaran.verifikasi');
        Route::post('pembayaran/{pembayaran}/tolak', [PembayaranController::class, 'tolak'])->name('pembayaran.tolak');
        Route::resource('pembayaran', PembayaranController::class)
            ->only(['destroy']);

        // Kelola zona geofence hanya admin (petugas hanya melihat).
        Route::post('geofence/{geofence}/toggle-aktif', [GeofenceController::class, 'toggleAktif'])
            ->name('geofence.toggle-aktif');
        Route::resource('geofence', GeofenceController::class)
            ->except(['index', 'show']);

        // Pengaturan QRIS merchant tetap khusus admin.
        Route::get('pengaturan-qris', [PengaturanQrisController::class, 'edit'])
            ->name('pengaturan-qris.edit');
        Route::put('pengaturan-qris', [PengaturanQrisController::class, 'update'])
            ->name('pengaturan-qris.update');

        // Laporan dan ekspor CSV khusus admin.
        Route::get('laporan', [LaporanController::class, 'index'])->name('laporan.index');
        Route::get('laporan/ekspor/{jenis}', [LaporanController::class, 'ekspor'])
            ->middleware('throttle:10,1')->name('laporan.ekspor');

        // Manajemen akun petugas khusus admin. Nama parameter
        // dipaksa {petugas} agar tidak diubah singularisasi
        // bawaan Laravel (Bahasa Inggris).
        Route::resource('petugas', PetugasController::class)
            ->parameters(['petugas' => 'petugas']);

        // Audit log khusus admin, hanya dibaca.
        Route::get('audit-log', [AuditLogController::class, 'index'])
            ->name('audit-log.index');
        Route::get('audit-log/{auditLog}', [AuditLogController::class, 'show'])
            ->name('audit-log.show');

        // Hapus dokumentasi kondisi hanya admin.
        Route::delete('dokumentasi/{dokumentasi}', [DokumentasiKendaraanController::class, 'destroy'])
            ->name('dokumentasi.destroy');

        // Hapus checklist serah terima hanya admin.
        Route::delete('checklist/{checklist}', [ChecklistSerahTerimaController::class, 'destroy'])
            ->name('checklist.destroy');
    });

// Khusus petugas lapangan: input dan proses operasional.
// Admin/owner ditolak (403) dari seluruh route ini.
Route::middleware(['auth', 'role:petugas'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::resource('pelanggan', PelangganController::class)
            ->only(['create', 'store', 'edit', 'update']);

        // hitung harus didefinisikan sebelum resource agar tidak
        // tertangkap route penyewaan/{penyewaan} (show).
        Route::get('penyewaan/hitung', [PenyewaanController::class, 'hitung'])->name('penyewaan.hitung');
        Route::post('penyewaan/{penyewaan}/konfirmasi', [PenyewaanController::class, 'konfirmasi'])->name('penyewaan.konfirmasi');
        Route::post('penyewaan/{penyewaan}/mulai', [PenyewaanController::class, 'mulai'])->name('penyewaan.mulai');
        Route::post('penyewaan/{penyewaan}/batal', [PenyewaanController::class, 'batal'])->name('penyewaan.batal');
        Route::resource('penyewaan', PenyewaanController::class)
            ->only(['create', 'store', 'edit', 'update']);

        // Pencatatan pembayaran manual di loket oleh petugas:
        // tunai langsung berhasil, transfer/e-wallet/QRIS manual
        // menunggu verifikasi owner.
        Route::resource('pembayaran', PembayaranController::class)
            ->only(['create', 'store', 'edit', 'update']);

        Route::get('pengembalian/create', [PengembalianController::class, 'create'])->name('pengembalian.create');
        Route::post('pengembalian', [PengembalianController::class, 'store'])->name('pengembalian.store');

        // Dokumentasi kondisi armada per penyewaan (petugas).
        Route::get('penyewaan/{penyewaan}/dokumentasi/create', [DokumentasiKendaraanController::class, 'create'])
            ->name('penyewaan.dokumentasi.create');
        Route::post('penyewaan/{penyewaan}/dokumentasi', [DokumentasiKendaraanController::class, 'store'])
            ->name('penyewaan.dokumentasi.store');
        Route::get('dokumentasi/{dokumentasi}/edit', [DokumentasiKendaraanController::class, 'edit'])
            ->name('dokumentasi.edit');
        Route::put('dokumentasi/{dokumentasi}', [DokumentasiKendaraanController::class, 'update'])
            ->name('dokumentasi.update');

        // Checklist serah terima per penyewaan (petugas).
        Route::get('penyewaan/{penyewaan}/checklist/create', [ChecklistSerahTerimaController::class, 'create'])
            ->name('penyewaan.checklist.create');
        Route::post('penyewaan/{penyewaan}/checklist', [ChecklistSerahTerimaController::class, 'store'])
            ->name('penyewaan.checklist.store');
        Route::get('checklist/{checklist}/edit', [ChecklistSerahTerimaController::class, 'edit'])
            ->name('checklist.edit');
        Route::put('checklist/{checklist}', [ChecklistSerahTerimaController::class, 'update'])
            ->name('checklist.update');

        // Pengiriman notifikasi WhatsApp wa.me oleh petugas.
        Route::post('notifikasi-whatsapp/{notifikasi}/buka', [NotifikasiWhatsappController::class, 'buka'])
            ->name('notifikasi-whatsapp.buka');
        Route::post('notifikasi-whatsapp/{notifikasi}/abaikan', [NotifikasiWhatsappController::class, 'abaikan'])
            ->name('notifikasi-whatsapp.abaikan');
    });

// Admin & petugas (lihat saja): owner memantau data operasional,
// petugas membuka data yang sama untuk bekerja.
Route::middleware(['auth', 'role:admin,petugas'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::resource('kendaraan', KendaraanController::class)
            ->only(['index', 'show']);
        Route::resource('pelanggan', PelangganController::class)
            ->only(['index', 'show']);
        Route::resource('penyewaan', PenyewaanController::class)
            ->only(['index', 'show']);
        Route::resource('pembayaran', PembayaranController::class)
            ->only(['index', 'show']);

        // Bukti pembayaran privat: hanya admin & petugas yang
        // boleh membuka, tidak lagi lewat URL /storage publik.
        Route::get('pembayaran/{pembayaran}/bukti', [FilePrivatController::class, 'buktiPembayaranStaf'])
            ->name('pembayaran.bukti');

        Route::get('pengembalian', [PengembalianController::class, 'index'])->name('pengembalian.index');
        Route::get('pengembalian/{pengembalian}', [PengembalianController::class, 'show'])->name('pengembalian.show');

        Route::get('penyewaan/{penyewaan}/dokumentasi', [DokumentasiKendaraanController::class, 'index'])
            ->name('penyewaan.dokumentasi.index');
        Route::get('dokumentasi/{dokumentasi}', [DokumentasiKendaraanController::class, 'show'])
            ->name('dokumentasi.show');
        // Foto dokumentasi privat untuk admin & petugas.
        Route::get('dokumentasi/{dokumentasi}/foto/{posisi}', [FilePrivatController::class, 'fotoDokumentasi'])
            ->name('dokumentasi-kendaraan.foto');

        Route::get('penyewaan/{penyewaan}/checklist', [ChecklistSerahTerimaController::class, 'index'])
            ->name('penyewaan.checklist.index');
        // Tanda tangan checklist privat untuk admin & petugas.
        Route::get('checklist/{checklist}/tanda-tangan', [FilePrivatController::class, 'tandaTanganChecklist'])
            ->name('checklist.tanda-tangan');

        // Owner memantau status notifikasi; pengiriman oleh petugas.
        Route::get('notifikasi-whatsapp', [NotifikasiWhatsappController::class, 'index'])
            ->name('notifikasi-whatsapp.index');

        // Zona geofence: petugas hanya melihat daftar dan detail.
        Route::resource('geofence', GeofenceController::class)
            ->only(['index', 'show']);

        // Peta pelacakan GPS kendaraan (read-only, admin & petugas).
        Route::get('peta', [PetaPelacakanController::class, 'index'])
            ->name('peta.index');
        Route::get('peta/{kendaraan}/riwayat', [PetaPelacakanController::class, 'riwayat'])
            ->name('peta.riwayat');
    });

// Dashboard petugas khusus petugas; admin memakai dashboard admin.
Route::middleware(['auth', 'role:petugas'])
    ->get('/petugas/dashboard', [DashboardController::class, 'petugas'])
    ->name('petugas.dashboard');

// Halaman customer
Route::middleware(['auth', 'role:customer'])
    ->prefix('customer')
    ->name('customer.')
    ->group(function () {

        Route::get('/dashboard', [CustomerController::class, 'dashboard'])
            ->name('dashboard');

        Route::get('/profil', [CustomerController::class, 'profil'])
            ->name('profil.index');

        Route::put('/profil', [CustomerController::class, 'profilUpdate'])
            ->middleware('throttle:10,1')->name('profil.update');

        Route::get('/rekomendasi', [RekomendasiController::class, 'index'])
            ->name('rekomendasi.index');

        Route::get('/kendaraan/{kendaraan}', [CustomerController::class, 'kendaraanShow'])
            ->name('kendaraan.show');

        Route::get('/kendaraan/{kendaraan}/pesan', [
            CustomerPenyewaanController::class,
            'create'
        ])->name('penyewaan.create');

        Route::post('/kendaraan/{kendaraan}/pesan', [
            CustomerPenyewaanController::class,
            'store'
        ])->middleware('throttle:10,1')->name('penyewaan.store');

        Route::get('/riwayat-penyewaan', [
            CustomerPenyewaanController::class,
            'riwayat'
        ])->name('penyewaan.riwayat');

        Route::post('/penyewaan/{penyewaan}/bayar', [
            CustomerPenyewaanController::class,
            'bayar'
        ])->middleware('throttle:10,1')->name('penyewaan.bayar');

        Route::post('/pembayaran/{pembayaran}/bukti', [
            CustomerPenyewaanController::class,
            'unggahBukti'
        ])->middleware('throttle:10,1')->name('pembayaran.bukti');

        // Customer hanya boleh membuka bukti pembayaran miliknya.
        Route::get('/pembayaran/{pembayaran}/bukti', [
            FilePrivatController::class,
            'buktiPembayaranCustomer'
        ])->name('pembayaran.bukti.lihat');

        // Frontend mengirim lokasi maksimal tiap 10 detik;
        // throttle menjaga endpoint dari kiriman berlebihan.
        Route::post('/penyewaan/{penyewaan}/lokasi', [
            PelacakanGpsController::class,
            'simpanLokasi'
        ])->middleware('throttle:12,1')->name('penyewaan.lokasi');
    });


require __DIR__.'/auth.php';
