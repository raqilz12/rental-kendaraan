<?php

use App\Http\Controllers\CustomerPenyewaanController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\KendaraanController;
use App\Http\Controllers\PelangganController;
use App\Http\Controllers\PembayaranController;
use App\Http\Controllers\PengembalianController;
use App\Http\Controllers\PenyewaanController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\PelacakanGpsController;

Route::get('/', function () {
    if (!auth()->check()) {
        return redirect()->route('login');
    }

    return match (auth()->user()->role) {
        'admin' => redirect()->route('admin.dashboard'),
        'petugas' => redirect()->route('petugas.dashboard'),
        'customer' => redirect()->route('customer.dashboard'),
        default => abort(403),
    };
});
Route::get('/dashboard', function () {
    return redirect('/');
})->middleware(['auth'])->name('dashboard');
// Profil pengguna
Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

// Halaman staf (admin & petugas)
Route::middleware(['auth', 'role:admin,petugas'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {

        Route::get('/dashboard', [DashboardController::class, 'admin'])->name('dashboard');

        Route::resource('kendaraan', KendaraanController::class);
        Route::resource('pelanggan', PelangganController::class);

        Route::get('penyewaan/hitung', [PenyewaanController::class, 'hitung'])->name('penyewaan.hitung');
        Route::post('penyewaan/{penyewaan}/konfirmasi', [PenyewaanController::class, 'konfirmasi'])->name('penyewaan.konfirmasi');
        Route::post('penyewaan/{penyewaan}/mulai', [PenyewaanController::class, 'mulai'])->name('penyewaan.mulai');
        Route::post('penyewaan/{penyewaan}/batal', [PenyewaanController::class, 'batal'])->name('penyewaan.batal');
        Route::resource('penyewaan', PenyewaanController::class);

        Route::post('pembayaran/{pembayaran}/verifikasi', [PembayaranController::class, 'verifikasi'])->name('pembayaran.verifikasi');
        Route::post('pembayaran/{pembayaran}/tolak', [PembayaranController::class, 'tolak'])->name('pembayaran.tolak');
        Route::resource('pembayaran', PembayaranController::class);

        Route::get('pengembalian', [PengembalianController::class, 'index'])->name('pengembalian.index');
        Route::get('pengembalian/create', [PengembalianController::class, 'create'])->name('pengembalian.create');
        Route::post('pengembalian', [PengembalianController::class, 'store'])->name('pengembalian.store');
        Route::get('pengembalian/{pengembalian}', [PengembalianController::class, 'show'])->name('pengembalian.show');
    });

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

        Route::get('/kendaraan/{kendaraan}/pesan', [
            CustomerPenyewaanController::class,
            'create'
        ])->name('penyewaan.create');

        Route::post('/kendaraan/{kendaraan}/pesan', [
            CustomerPenyewaanController::class,
            'store'
        ])->name('penyewaan.store');

        Route::get('/riwayat-penyewaan', [
            CustomerPenyewaanController::class,
            'riwayat'
        ])->name('penyewaan.riwayat');

        Route::post('/pembayaran/{pembayaran}/bukti', [
            CustomerPenyewaanController::class,
            'unggahBukti'
        ])->name('pembayaran.bukti');

        Route::post('/penyewaan/{penyewaan}/lokasi', [
            PelacakanGpsController::class,
            'simpanLokasi'
        ])->name('penyewaan.lokasi');
    });


require __DIR__.'/auth.php';
