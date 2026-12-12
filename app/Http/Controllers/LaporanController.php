<?php

namespace App\Http\Controllers;

use App\Models\DokumentasiKendaraan;
use App\Models\Kendaraan;
use App\Models\PelacakanGps;
use App\Models\Pelanggan;
use App\Models\Pembayaran;
use App\Models\Pengembalian;
use App\Models\Penyewaan;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Laporan khusus admin.
 *
 * Definisi periode per jenis data:
 * - Penyewaan: tanggal_sewa.
 * - Pembayaran/pendapatan: tanggal_pembayaran (hanya status berhasil
 *   yang dihitung sebagai pendapatan).
 * - Pengembalian: tanggal_pengembalian.
 * - Pelanggaran geofence: waktu_pelacakan titik GPS berstatus di_luar.
 * - Dokumentasi: waktu_dokumentasi.
 * - Pelanggan baru: created_at pelanggan.
 * - Total kendaraan per status: kondisi saat ini (snapshot), bukan periode.
 */
class LaporanController extends Controller
{
    private const STATUS_PENYEWAAN = ['menunggu', 'dikonfirmasi', 'berlangsung', 'selesai', 'dibatalkan'];

    private const METODE_PEMBAYARAN = ['tunai', 'transfer', 'e_wallet', 'qris'];

    private const JENIS_EKSPOR = ['penyewaan', 'pembayaran', 'pengembalian', 'geofence', 'dokumentasi'];

    public function index(Request $request)
    {
        $filter = $this->ambilFilter($request);

        $penyewaanQuery = $this->queryPenyewaan($filter);
        $pembayaranQuery = $this->queryPembayaran($filter);
        $pengembalianQuery = $this->queryPengembalian($filter);
        $geofenceQuery = $this->queryGeofence($filter);
        $dokumentasiQuery = $this->queryDokumentasi($filter);

        $pembayaranBerhasil = (clone $pembayaranQuery)->where('status_pembayaran', 'berhasil');

        $ringkasan = [
            'pendapatan' => (float) (clone $pembayaranBerhasil)->sum('jumlah_bayar'),
            'pembayaran_berhasil' => (clone $pembayaranQuery)->where('status_pembayaran', 'berhasil')->count(),
            'pembayaran_menunggu' => (clone $pembayaranQuery)->where('status_pembayaran', 'menunggu')->count(),
            'pembayaran_menunggu_verifikasi' => (clone $pembayaranQuery)->where('status_pembayaran', 'menunggu_verifikasi')->count(),
            'pembayaran_ditolak' => (clone $pembayaranQuery)->where('status_pembayaran', 'ditolak')->count(),
            'pendapatan_per_metode' => collect(self::METODE_PEMBAYARAN)->mapWithKeys(fn (string $metode) => [
                $metode => (float) (clone $pembayaranBerhasil)
                    ->where('metode_pembayaran', $metode)
                    ->sum('jumlah_bayar'),
            ]),
            'penyewaan_per_status' => collect(self::STATUS_PENYEWAAN)->mapWithKeys(fn (string $status) => [
                $status => (clone $penyewaanQuery)->where('status', $status)->count(),
            ]),
            'total_penyewaan' => (clone $penyewaanQuery)->count(),
            'nilai_penyewaan' => (float) (clone $penyewaanQuery)->sum('total_biaya'),
            'total_kendaraan' => Kendaraan::count(),
            'kendaraan_per_status' => collect(['tersedia', 'disewa', 'perawatan'])->mapWithKeys(fn (string $status) => [
                $status => Kendaraan::where('status', $status)->count(),
            ]),
            'total_pelanggan' => Pelanggan::count(),
            'pelanggan_baru' => Pelanggan::whereBetween('created_at', [$filter['mulai'], $filter['selesai_akhir']])->count(),
            'total_pengembalian' => (clone $pengembalianQuery)->count(),
            'total_denda' => (float) (clone $pengembalianQuery)->sum('denda_keterlambatan'),
            'total_biaya_kerusakan' => (float) (clone $pengembalianQuery)->sum('biaya_kerusakan'),
            'titik_di_luar_area' => (clone $geofenceQuery)->count(),
            'kendaraan_pernah_keluar' => (clone $geofenceQuery)->distinct()->count('kendaraan_id'),
            'dokumentasi_sebelum' => (clone $dokumentasiQuery)->where('jenis', 'sebelum')->count(),
            'dokumentasi_sesudah' => (clone $dokumentasiQuery)->where('jenis', 'sesudah')->count(),
        ];

        return view('admin.laporan.index', [
            'filter' => $filter,
            'ringkasan' => $ringkasan,
            'daftarKendaraan' => Kendaraan::orderBy('nama_kendaraan')->get(['id', 'nama_kendaraan', 'nomor_polisi']),
            'statusPenyewaan' => self::STATUS_PENYEWAAN,
            // Detail dibatasi 10 baris terbaru per tabel; data lengkap
            // tersedia lewat ekspor CSV dengan filter yang sama.
            'detailPenyewaan' => (clone $penyewaanQuery)
                ->with(['pelanggan', 'kendaraan'])
                ->latest('tanggal_sewa')->latest('id')->limit(10)->get(),
            'detailPembayaran' => (clone $pembayaranQuery)
                ->with('penyewaan.pelanggan')
                ->latest('tanggal_pembayaran')->latest('id')->limit(10)->get(),
            'detailPengembalian' => (clone $pengembalianQuery)
                ->with(['penyewaan.pelanggan', 'penyewaan.kendaraan'])
                ->latest('tanggal_pengembalian')->latest('id')->limit(10)->get(),
            'detailGeofence' => (clone $geofenceQuery)
                ->with(['kendaraan', 'geofence', 'penyewaan.pelanggan'])
                ->latest('waktu_pelacakan')->latest('id')->limit(10)->get(),
        ]);
    }

    public function ekspor(Request $request, string $jenis): StreamedResponse
    {
        abort_unless(in_array($jenis, self::JENIS_EKSPOR, true), 404);

        $filter = $this->ambilFilter($request);
        $namaFile = "laporan-{$jenis}-{$filter['tanggal_mulai']}-{$filter['tanggal_selesai']}.csv";

        return response()->streamDownload(function () use ($jenis, $filter) {
            $keluaran = fopen('php://output', 'w');

            // BOM UTF-8 agar Excel membaca karakter Indonesia dengan benar.
            fwrite($keluaran, "\xEF\xBB\xBF");

            match ($jenis) {
                'penyewaan' => $this->eksporPenyewaan($keluaran, $filter),
                'pembayaran' => $this->eksporPembayaran($keluaran, $filter),
                'pengembalian' => $this->eksporPengembalian($keluaran, $filter),
                'geofence' => $this->eksporGeofence($keluaran, $filter),
                'dokumentasi' => $this->eksporDokumentasi($keluaran, $filter),
            };

            fclose($keluaran);
        }, $namaFile, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Validasi dan normalisasi filter. Default periode: bulan berjalan.
     *
     * @return array{tanggal_mulai: string, tanggal_selesai: string, mulai: Carbon, selesai_akhir: Carbon, status: ?string, kendaraan_id: ?int}
     */
    private function ambilFilter(Request $request): array
    {
        $validasi = $request->validate([
            'tanggal_mulai' => ['nullable', 'date'],
            'tanggal_selesai' => ['nullable', 'date'],
            'status' => ['nullable', 'in:'.implode(',', self::STATUS_PENYEWAAN)],
            'kendaraan_id' => ['nullable', 'integer', 'exists:kendaraan,id'],
        ]);

        $mulai = isset($validasi['tanggal_mulai'])
            ? Carbon::parse($validasi['tanggal_mulai'])->startOfDay()
            : now()->startOfMonth()->startOfDay();
        $selesai = isset($validasi['tanggal_selesai'])
            ? Carbon::parse($validasi['tanggal_selesai'])->startOfDay()
            : now()->endOfMonth()->startOfDay();

        if ($selesai->lt($mulai)) {
            throw ValidationException::withMessages([
                'tanggal_selesai' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.',
            ]);
        }

        return [
            'tanggal_mulai' => $mulai->toDateString(),
            'tanggal_selesai' => $selesai->toDateString(),
            'mulai' => $mulai,
            'selesai_akhir' => $selesai->copy()->endOfDay(),
            'status' => $validasi['status'] ?? null,
            'kendaraan_id' => isset($validasi['kendaraan_id']) ? (int) $validasi['kendaraan_id'] : null,
        ];
    }

    private function queryPenyewaan(array $filter): Builder
    {
        return Penyewaan::query()
            ->whereBetween('tanggal_sewa', [$filter['tanggal_mulai'], $filter['tanggal_selesai']])
            ->when($filter['status'], fn (Builder $query, string $status) => $query->where('status', $status))
            ->when($filter['kendaraan_id'], fn (Builder $query, int $id) => $query->where('kendaraan_id', $id));
    }

    private function queryPembayaran(array $filter): Builder
    {
        return Pembayaran::query()
            ->whereBetween('tanggal_pembayaran', [$filter['mulai'], $filter['selesai_akhir']])
            ->when(
                $filter['status'] || $filter['kendaraan_id'],
                fn (Builder $query) => $query->whereHas('penyewaan', function (Builder $penyewaan) use ($filter) {
                    $penyewaan
                        ->when($filter['status'], fn (Builder $q, string $status) => $q->where('status', $status))
                        ->when($filter['kendaraan_id'], fn (Builder $q, int $id) => $q->where('kendaraan_id', $id));
                })
            );
    }

    private function queryPengembalian(array $filter): Builder
    {
        return Pengembalian::query()
            ->whereBetween('tanggal_pengembalian', [$filter['mulai'], $filter['selesai_akhir']])
            ->when(
                $filter['status'] || $filter['kendaraan_id'],
                fn (Builder $query) => $query->whereHas('penyewaan', function (Builder $penyewaan) use ($filter) {
                    $penyewaan
                        ->when($filter['status'], fn (Builder $q, string $status) => $q->where('status', $status))
                        ->when($filter['kendaraan_id'], fn (Builder $q, int $id) => $q->where('kendaraan_id', $id));
                })
            );
    }

    private function queryGeofence(array $filter): Builder
    {
        return PelacakanGps::query()
            ->where('status_geofence', 'di_luar')
            ->whereBetween('waktu_pelacakan', [$filter['mulai'], $filter['selesai_akhir']])
            ->when($filter['kendaraan_id'], fn (Builder $query, int $id) => $query->where('kendaraan_id', $id))
            ->when(
                $filter['status'],
                fn (Builder $query, string $status) => $query->whereHas(
                    'penyewaan',
                    fn (Builder $penyewaan) => $penyewaan->where('status', $status)
                )
            );
    }

    private function queryDokumentasi(array $filter): Builder
    {
        return DokumentasiKendaraan::query()
            ->whereBetween('waktu_dokumentasi', [$filter['mulai'], $filter['selesai_akhir']])
            ->when($filter['kendaraan_id'], fn (Builder $query, int $id) => $query->where('kendaraan_id', $id))
            ->when(
                $filter['status'],
                fn (Builder $query, string $status) => $query->whereHas(
                    'penyewaan',
                    fn (Builder $penyewaan) => $penyewaan->where('status', $status)
                )
            );
    }

    private function eksporPenyewaan($keluaran, array $filter): void
    {
        $this->tulisBaris($keluaran, [
            'Kode Penyewaan', 'Pelanggan', 'Kendaraan', 'Nomor Polisi',
            'Tanggal Sewa', 'Rencana Kembali', 'Kembali Aktual', 'Durasi (hari)',
            'Harga Harian', 'Total Biaya', 'Status',
        ]);

        $this->queryPenyewaan($filter)
            ->with(['pelanggan', 'kendaraan'])
            ->orderBy('tanggal_sewa')->orderBy('id')
            ->chunk(500, function ($baris) use ($keluaran) {
                foreach ($baris as $penyewaan) {
                    $this->tulisBaris($keluaran, [
                        $penyewaan->kode_penyewaan,
                        $penyewaan->pelanggan?->nama_lengkap,
                        $penyewaan->kendaraan?->nama_kendaraan,
                        $penyewaan->kendaraan?->nomor_polisi,
                        $penyewaan->tanggal_sewa?->format('Y-m-d'),
                        $penyewaan->tanggal_rencana_kembali?->format('Y-m-d'),
                        $penyewaan->tanggal_kembali_aktual?->format('Y-m-d'),
                        $penyewaan->durasi_sewa,
                        (float) $penyewaan->harga_sewa_harian,
                        (float) $penyewaan->total_biaya,
                        $penyewaan->status,
                    ]);
                }
            });
    }

    private function eksporPembayaran($keluaran, array $filter): void
    {
        $this->tulisBaris($keluaran, [
            'Kode Pembayaran', 'Kode Penyewaan', 'Pelanggan', 'Kendaraan',
            'Tanggal Pembayaran', 'Jumlah Bayar', 'Metode Pembayaran', 'Status Pembayaran',
        ]);

        $this->queryPembayaran($filter)
            ->with(['penyewaan.pelanggan', 'penyewaan.kendaraan'])
            ->orderBy('tanggal_pembayaran')->orderBy('id')
            ->chunk(500, function ($baris) use ($keluaran) {
                foreach ($baris as $pembayaran) {
                    $this->tulisBaris($keluaran, [
                        $pembayaran->kode_pembayaran,
                        $pembayaran->penyewaan?->kode_penyewaan,
                        $pembayaran->penyewaan?->pelanggan?->nama_lengkap,
                        $pembayaran->penyewaan?->kendaraan?->nama_kendaraan,
                        $pembayaran->tanggal_pembayaran?->format('Y-m-d H:i:s'),
                        (float) $pembayaran->jumlah_bayar,
                        $pembayaran->metode_pembayaran,
                        $pembayaran->status_pembayaran,
                    ]);
                }
            });
    }

    private function eksporPengembalian($keluaran, array $filter): void
    {
        $this->tulisBaris($keluaran, [
            'Kode Pengembalian', 'Kode Penyewaan', 'Pelanggan', 'Kendaraan',
            'Tanggal Pengembalian', 'Keterlambatan (hari)', 'Denda Keterlambatan',
            'Biaya Kerusakan', 'Kondisi Sesudah', 'Catatan',
        ]);

        $this->queryPengembalian($filter)
            ->with(['penyewaan.pelanggan', 'penyewaan.kendaraan'])
            ->orderBy('tanggal_pengembalian')->orderBy('id')
            ->chunk(500, function ($baris) use ($keluaran) {
                foreach ($baris as $pengembalian) {
                    $this->tulisBaris($keluaran, [
                        $pengembalian->kode_pengembalian,
                        $pengembalian->penyewaan?->kode_penyewaan,
                        $pengembalian->penyewaan?->pelanggan?->nama_lengkap,
                        $pengembalian->penyewaan?->kendaraan?->nama_kendaraan,
                        $pengembalian->tanggal_pengembalian?->format('Y-m-d H:i:s'),
                        $pengembalian->keterlambatan_hari,
                        (float) $pengembalian->denda_keterlambatan,
                        (float) $pengembalian->biaya_kerusakan,
                        $pengembalian->kondisi_sesudah,
                        $pengembalian->catatan,
                    ]);
                }
            });
    }

    private function eksporGeofence($keluaran, array $filter): void
    {
        $this->tulisBaris($keluaran, [
            'Waktu Pelacakan', 'Kendaraan', 'Nomor Polisi', 'Kode Penyewaan',
            'Pelanggan', 'Zona Geofence', 'Latitude', 'Longitude',
            'Jarak dari Pusat (meter)', 'Akurasi (meter)', 'Status Geofence',
        ]);

        $this->queryGeofence($filter)
            ->with(['kendaraan', 'geofence', 'penyewaan.pelanggan'])
            ->orderBy('waktu_pelacakan')->orderBy('id')
            ->chunk(500, function ($baris) use ($keluaran) {
                foreach ($baris as $titik) {
                    $this->tulisBaris($keluaran, [
                        $titik->waktu_pelacakan?->format('Y-m-d H:i:s'),
                        $titik->kendaraan?->nama_kendaraan,
                        $titik->kendaraan?->nomor_polisi,
                        $titik->penyewaan?->kode_penyewaan,
                        $titik->penyewaan?->pelanggan?->nama_lengkap,
                        $titik->geofence?->nama,
                        (float) $titik->latitude,
                        (float) $titik->longitude,
                        $titik->jarak_dari_pusat_meter !== null ? (float) $titik->jarak_dari_pusat_meter : null,
                        $titik->akurasi !== null ? (float) $titik->akurasi : null,
                        $titik->status_geofence,
                    ]);
                }
            });
    }

    private function eksporDokumentasi($keluaran, array $filter): void
    {
        $this->tulisBaris($keluaran, [
            'Waktu Dokumentasi', 'Jenis', 'Kode Penyewaan', 'Kendaraan',
            'Nomor Polisi', 'Petugas Pemeriksa', 'Catatan',
            'Foto Depan', 'Foto Belakang', 'Foto Samping Kanan',
            'Foto Samping Kiri', 'Foto Interior', 'Foto Tambahan',
        ]);

        $this->queryDokumentasi($filter)
            ->with(['penyewaan', 'kendaraan', 'petugas'])
            ->orderBy('waktu_dokumentasi')->orderBy('id')
            ->chunk(500, function ($baris) use ($keluaran) {
                foreach ($baris as $dokumentasi) {
                    $this->tulisBaris($keluaran, [
                        $dokumentasi->waktu_dokumentasi?->format('Y-m-d H:i:s'),
                        $dokumentasi->jenis,
                        $dokumentasi->penyewaan?->kode_penyewaan,
                        $dokumentasi->kendaraan?->nama_kendaraan,
                        $dokumentasi->kendaraan?->nomor_polisi,
                        $dokumentasi->petugas?->name,
                        $dokumentasi->catatan,
                        $dokumentasi->foto_depan,
                        $dokumentasi->foto_belakang,
                        $dokumentasi->foto_samping_kanan,
                        $dokumentasi->foto_samping_kiri,
                        $dokumentasi->foto_interior,
                        $dokumentasi->foto_tambahan,
                    ]);
                }
            });
    }

    /**
     * Tulis satu baris CSV. Sel teks yang diawali karakter rumus
     * (= + - @, tab, CR) diberi apostrof agar Excel tidak menjalankannya
     * sebagai formula (CSV injection). Nilai numerik tidak diubah.
     */
    private function tulisBaris($keluaran, array $nilai): void
    {
        $aman = array_map(function ($sel) {
            if (is_string($sel) && $sel !== '' && str_contains('=+-@'."\t\r", $sel[0])) {
                return "'".$sel;
            }

            return $sel;
        }, $nilai);

        fputcsv($keluaran, $aman);
    }
}
