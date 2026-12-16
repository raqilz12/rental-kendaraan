<?php

namespace App\Http\Controllers;

use App\Models\Kendaraan;
use App\Models\Pelanggan;
use App\Models\Pembayaran;
use App\Models\PelacakanGps;
use App\Models\Penyewaan;
use App\Models\ChecklistSerahTerima;
use App\Models\NotifikasiWhatsapp;
use Carbon\Carbon;
use Illuminate\Support\Facades\Schema;

class DashboardController extends Controller
{
    public function admin()
    {
        $stats = [
            'total_kendaraan' => Kendaraan::count(),
            'kendaraan_tersedia' => Kendaraan::where('status', 'tersedia')->count(),
            'kendaraan_disewa' => Kendaraan::where('status', 'disewa')->count(),
            'total_pelanggan' => Pelanggan::count(),
            'total_penyewaan' => Penyewaan::count(),
            'penyewaan_aktif' => Penyewaan::whereIn('status', ['dikonfirmasi', 'berlangsung'])->count(),
            'total_pembayaran' => Pembayaran::count(),
            // Pantauan owner: pembayaran menunggu verifikasi dan
            // penyewaan menunggu konfirmasi petugas.
            'pembayaran_menunggu_verifikasi' => Pembayaran::where('status_pembayaran', 'menunggu_verifikasi')->count(),
            'penyewaan_menunggu_konfirmasi' => Penyewaan::where('status', 'menunggu')->count(),
            'pendapatan' => (float) Pembayaran::where('status_pembayaran', 'berhasil')->sum('jumlah_bayar'),
            // Kendaraan yang lokasi GPS terakhirnya di luar area geofence.
            'kendaraan_di_luar_area' => Kendaraan::query()
                ->with('lokasiTerakhir')
                ->get()
                ->filter(fn (Kendaraan $kendaraan) => $kendaraan->lokasiTerakhir?->status_geofence === 'di_luar')
                ->count(),
            // Titik GPS mencurigakan (anomali perpindahan) 7 hari terakhir.
            'titik_gps_mencurigakan' => PelacakanGps::query()
                ->where('status_anomali', 'mencurigakan')
                ->where('waktu_pelacakan', '>=', now()->subDays(7))
                ->count(),
        ];

        $aktivitas = Penyewaan::with(['pelanggan', 'kendaraan'])
            ->latest()
            ->limit(8)
            ->get();

        // Grafik pendapatan 6 bulan terakhir (termasuk bulan berjalan),
        // hanya pembayaran berstatus berhasil berdasarkan tanggal
        // pembayaran. Pengelompokan per bulan dilakukan di PHP agar
        // sama di MySQL dan SQLite (test).
        $namaBulan = [
            1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
            'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
        ];

        $mulaiGrafik = now()->startOfMonth()->subMonths(5);

        $perBulan = Pembayaran::query()
            ->where('status_pembayaran', 'berhasil')
            ->where('tanggal_pembayaran', '>=', $mulaiGrafik)
            ->get(['tanggal_pembayaran', 'jumlah_bayar'])
            ->groupBy(fn (Pembayaran $pembayaran) => $pembayaran->tanggal_pembayaran->format('Y-m'))
            ->map(fn ($grup) => (float) $grup->sum('jumlah_bayar'));

        $grafikPendapatan = collect(range(0, 5))->map(function (int $geser) use ($mulaiGrafik, $namaBulan, $perBulan) {
            $bulan = $mulaiGrafik->copy()->addMonths($geser);

            return [
                'label' => $namaBulan[(int) $bulan->format('n')].' '.$bulan->format('Y'),
                'label_singkat' => substr($namaBulan[(int) $bulan->format('n')], 0, 3).' '.$bulan->format('y'),
                'total' => (float) ($perBulan[$bulan->format('Y-m')] ?? 0),
            ];
        });

        $maksimumGrafik = max(1, (float) $grafikPendapatan->max('total'));

        return view('admin.dashboard', compact(
            'stats',
            'aktivitas',
            'grafikPendapatan',
            'maksimumGrafik'
        ));
    }

    public function petugas()
    {
        // "Hari ini" operasional memakai Asia/Jakarta agar tugas
        // serah terima dan pengembalian mengikuti tanggal lokal
        // petugas, walau timezone aplikasi masih UTC.
        $hariIni = Carbon::now('Asia/Jakarta');
        $tanggalHariIni = $hariIni->toDateString();

        $namaHari = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
        $namaBulan = [
            1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
            'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
        ];
        $tanggalTampil = $namaHari[(int) $hariIni->format('w')].', '
            .$hariIni->format('j').' '.$namaBulan[(int) $hariIni->format('n')]
            .' '.$hariIni->format('Y');

        $stats = [
            'unit_tersedia' => Kendaraan::where('status', 'tersedia')->count(),
            'unit_disewa' => Kendaraan::where('status', 'disewa')->count(),
            'unit_perawatan' => Kendaraan::where('status', 'perawatan')->count(),
            'penyewaan_berlangsung' => Penyewaan::where('status', 'berlangsung')->count(),
        ];

        // Tugas serah terima hari ini: penyewaan terkonfirmasi yang
        // mulai hari ini, siap didokumentasikan dan di-checklist.
        $mulaiHariIni = Penyewaan::with(['pelanggan', 'kendaraan', 'dokumentasiKendaraan'])
            ->where('status', 'dikonfirmasi')
            ->whereDate('tanggal_sewa', $tanggalHariIni)
            ->orderBy('kode_penyewaan')
            ->get();

        // Tugas pengembalian: berlangsung yang rencana kembalinya
        // hari ini atau sudah lewat (terlambat tampil lebih dulu).
        $kembaliHariIni = Penyewaan::with(['pelanggan', 'kendaraan', 'dokumentasiKendaraan'])
            ->where('status', 'berlangsung')
            ->whereDate('tanggal_rencana_kembali', '<=', $tanggalHariIni)
            ->orderBy('tanggal_rencana_kembali')
            ->get();

        // Penyewaan yang waktu sewanya sudah habis dan belum kembali.
        $penyewaanTerlambat = $kembaliHariIni
            ->filter(fn (Penyewaan $item) => $item->apakahTerlambat($hariIni))
            ->values();

        $menungguKonfirmasi = Penyewaan::with(['pelanggan', 'kendaraan'])
            ->where('status', 'menunggu')
            ->latest()
            ->limit(5)
            ->get();

        $jumlahMenungguKonfirmasi = Penyewaan::where('status', 'menunggu')->count();

        // Dokumentasi before/after yang belum lengkap.
        $dokumentasiBelumLengkap = Penyewaan::with(['pelanggan', 'kendaraan', 'dokumentasiKendaraan'])
            ->where(function ($query) {
                $query->where(function ($q) {
                    $q->whereIn('status', ['dikonfirmasi', 'berlangsung'])
                        ->whereDoesntHave('dokumentasiKendaraan', fn ($d) => $d->where('jenis', 'sebelum'));
                })->orWhere(function ($q) {
                    $q->whereIn('status', ['berlangsung', 'selesai'])
                        ->whereDoesntHave('dokumentasiKendaraan', fn ($d) => $d->where('jenis', 'sesudah'));
                });
            })
            ->orderByDesc('tanggal_rencana_kembali')
            ->limit(10)
            ->get();

        // Checklist sebelum yang sudah ada, agar tombol tugas
        // mengarah ke daftar checklist, bukan form buat baru.
        $checklistSebelumAda = ChecklistSerahTerima::query()
            ->where('jenis', 'sebelum')
            ->whereIn('penyewaan_id', $mulaiHariIni->pluck('id'))
            ->pluck('penyewaan_id')
            ->all();

        $unitTersedia = Kendaraan::where('status', 'tersedia')
            ->orderBy('nama_kendaraan')
            ->limit(12)
            ->get();

        // Peringatan ringkas: unit berlangsung yang titik GPS
        // terakhirnya di luar area geofence.
        $diLuarGeofence = Penyewaan::with(['pelanggan', 'kendaraan.lokasiTerakhir'])
            ->where('status', 'berlangsung')
            ->get()
            ->filter(fn (Penyewaan $penyewaan) => $penyewaan->kendaraan?->lokasiTerakhir?->status_geofence === 'di_luar')
            ->values();

        $notifikasiMenunggu = Schema::hasTable('notifikasi_whatsapp')
            ? NotifikasiWhatsapp::where('status', 'menunggu')->count()
            : 0;

        return view('petugas.dashboard', compact(
            'tanggalTampil',
            'tanggalHariIni',
            'stats',
            'mulaiHariIni',
            'kembaliHariIni',
            'penyewaanTerlambat',
            'menungguKonfirmasi',
            'jumlahMenungguKonfirmasi',
            'dokumentasiBelumLengkap',
            'checklistSebelumAda',
            'unitTersedia',
            'diLuarGeofence',
            'notifikasiMenunggu'
        ));
    }
}
