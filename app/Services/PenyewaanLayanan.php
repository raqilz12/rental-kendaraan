<?php

namespace App\Services;

use App\Models\ChecklistSerahTerima;
use App\Models\DokumentasiKendaraan;
use App\Models\Kendaraan;
use App\Models\Pelanggan;
use App\Models\Penyewaan;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PenyewaanLayanan
{
    /**
     * Menghitung durasi dan total biaya penyewaan.
     */
    public function hitung(
        Kendaraan $kendaraan,
        string $tanggalSewa,
        string $tanggalRencana
    ): array {
        $mulai = Carbon::parse($tanggalSewa)->startOfDay();
        $akhir = Carbon::parse($tanggalRencana)->startOfDay();

        $durasi = (int) round($mulai->diffInDays($akhir));

        if ($durasi < 1) {
            throw ValidationException::withMessages([
                'tanggal_rencana_kembali' =>
                    'Tanggal rencana kembali harus setelah tanggal sewa. Durasi minimal 1 hari.',
            ]);
        }

        $harga = round((float) $kendaraan->harga_sewa_harian, 2);

        return [
            'durasi_sewa' => $durasi,
            'harga_sewa_harian' => $harga,
            'total_biaya' => round($durasi * $harga, 2),
        ];
    }

    /**
     * Membuat penyewaan baru.
     */
    public function buat(array $data): Penyewaan
    {
        return DB::transaction(function () use ($data) {
            $pelanggan = Pelanggan::query()
                ->lockForUpdate()
                ->findOrFail($data['pelanggan_id']);

            $kendaraan = Kendaraan::query()
                ->lockForUpdate()
                ->findOrFail($data['kendaraan_id']);

            $this->pastikanBisaDisewa(
                $kendaraan,
                $pelanggan,
                $data['tanggal_sewa'],
                $data['tanggal_rencana_kembali']
            );

            $hitung = $this->hitung(
                $kendaraan,
                $data['tanggal_sewa'],
                $data['tanggal_rencana_kembali']
            );

            return Penyewaan::create([
                'kode_penyewaan' => $this->kodeBaru(),
                'pelanggan_id' => $pelanggan->id,
                'kendaraan_id' => $kendaraan->id,
                'tanggal_sewa' => $data['tanggal_sewa'],
                'tanggal_rencana_kembali' => $data['tanggal_rencana_kembali'],
                'durasi_sewa' => $hitung['durasi_sewa'],
                'harga_sewa_harian' => $hitung['harga_sewa_harian'],
                'total_biaya' => $hitung['total_biaya'],
                'catatan' => $data['catatan'] ?? null,
                'status' => 'menunggu',
            ]);
        });
    }

    /**
     * Memperbarui data penyewaan.
     */
    public function perbarui(
        Penyewaan $penyewaan,
        array $data
    ): Penyewaan {
        if ($penyewaan->status !== 'menunggu') {
            throw ValidationException::withMessages([
                'status' => 'Hanya penyewaan berstatus menunggu yang dapat diubah.',
            ]);
        }

        return DB::transaction(function () use ($penyewaan, $data) {
            $penyewaan = Penyewaan::query()
                ->lockForUpdate()
                ->findOrFail($penyewaan->id);

            // Periksa ulang setelah lock: status bisa berubah oleh
            // request lain di antara pemeriksaan awal dan transaksi.
            if ($penyewaan->status !== 'menunggu') {
                throw ValidationException::withMessages([
                    'status' => 'Hanya penyewaan berstatus menunggu yang dapat diubah.',
                ]);
            }

            $pelanggan = Pelanggan::query()
                ->lockForUpdate()
                ->findOrFail($data['pelanggan_id']);

            $kendaraan = Kendaraan::query()
                ->lockForUpdate()
                ->findOrFail($data['kendaraan_id']);

            $this->pastikanBisaDisewa(
                $kendaraan,
                $pelanggan,
                $data['tanggal_sewa'],
                $data['tanggal_rencana_kembali'],
                $penyewaan->id
            );

            $hitung = $this->hitung(
                $kendaraan,
                $data['tanggal_sewa'],
                $data['tanggal_rencana_kembali']
            );

            $penyewaan->update([
                'pelanggan_id' => $pelanggan->id,
                'kendaraan_id' => $kendaraan->id,
                'tanggal_sewa' => $data['tanggal_sewa'],
                'tanggal_rencana_kembali' => $data['tanggal_rencana_kembali'],
                'durasi_sewa' => $hitung['durasi_sewa'],
                'harga_sewa_harian' => $hitung['harga_sewa_harian'],
                'total_biaya' => $hitung['total_biaya'],
                'catatan' => $data['catatan'] ?? null,
            ]);

            return $penyewaan->fresh();
        });
    }

    /**
     * Mengubah status penyewaan.
     */
    public function ubahStatus(
        Penyewaan $penyewaan,
        string $aksi
    ): Penyewaan {
        return DB::transaction(function () use ($penyewaan, $aksi) {

            $penyewaan = Penyewaan::query()
                ->lockForUpdate()
                ->findOrFail($penyewaan->id);

            $kendaraan = Kendaraan::query()
                ->lockForUpdate()
                ->findOrFail($penyewaan->kendaraan_id);

            // Validasi konfirmasi
            if (
                $aksi === 'konfirmasi' &&
                $penyewaan->status !== 'menunggu'
            ) {
                throw ValidationException::withMessages([
                    'status' => 'Hanya penyewaan menunggu yang dapat dikonfirmasi.',
                ]);
            }

            // Validasi mulai
            if (
                $aksi === 'mulai' &&
                $penyewaan->status !== 'dikonfirmasi'
            ) {
                throw ValidationException::withMessages([
                    'status' => 'Penyewaan harus dikonfirmasi sebelum dimulai.',
                ]);
            }

            // Validasi pembatalan
            if (
                $aksi === 'batal' &&
                !in_array(
                    $penyewaan->status,
                    ['menunggu', 'dikonfirmasi'],
                    true
                )
            ) {
                throw ValidationException::withMessages([
                    'status' => 'Penyewaan yang sudah berlangsung diselesaikan lewat pengembalian.',
                ]);
            }

            /*
             * ADMIN MENGONFIRMASI PENYEWAAN
             */
            if ($aksi === 'konfirmasi') {

                if ($kendaraan->status === 'perawatan') {
                    throw ValidationException::withMessages([
                        'kendaraan_id' => 'Kendaraan sedang perawatan dan tidak dapat dikonfirmasi.',
                    ]);
                }

                // Periksa bentrok jadwal dengan penyewaan lain
                $bentrok = Penyewaan::query()
                    ->where('kendaraan_id', $kendaraan->id)
                    ->where('id', '!=', $penyewaan->id)
                    ->whereIn('status', ['dikonfirmasi', 'berlangsung'])
                    ->whereDate(
                        'tanggal_sewa',
                        '<=',
                        $penyewaan->tanggal_rencana_kembali
                    )
                    ->whereDate(
                        'tanggal_rencana_kembali',
                        '>=',
                        $penyewaan->tanggal_sewa
                    )
                    ->exists();

                if ($bentrok) {
                    throw ValidationException::withMessages([
                        'kendaraan_id' =>
                            'Jadwal kendaraan bertabrakan dengan penyewaan yang sudah dikonfirmasi.',
                    ]);
                }

                // Ubah status penyewaan. Status kendaraan TIDAK diubah
                // menjadi disewa di sini: kendaraan baru disewa saat
                // penyewaan dimulai (kendaraan diserahkan). Dengan begitu
                // pemesanan periode lain yang tidak bertabrakan tetap bisa
                // diajukan dan dikonfirmasi, sedangkan periode yang
                // bertabrakan ditolak oleh pemeriksaan bentrok di atas.
                $penyewaan->update([
                    'status' => 'dikonfirmasi',
                ]);
            }

            /*
             * ADMIN MEMULAI PENYEWAAN
             */
            if ($aksi === 'mulai') {

                // Kendaraan tidak diserahkan sebelum tanggal sewa;
                // mulai lebih awal harus lewat perubahan jadwal resmi
                // agar durasi dan total tetap sesuai yang dibayar.
                if (now()->toDateString() < $penyewaan->tanggal_sewa->toDateString()) {
                    throw ValidationException::withMessages([
                        'status' =>
                            'Penyewaan belum dapat dimulai sebelum tanggal sewa ('
                            . $penyewaan->tanggal_sewa->format('d-m-Y') . ').',
                    ]);
                }

                if ($kendaraan->status === 'perawatan') {
                    throw ValidationException::withMessages([
                        'kendaraan_id' =>
                            'Kendaraan sedang perawatan dan tidak dapat mulai disewa.',
                    ]);
                }

                // Kendaraan tidak dapat diserahkan sebelum tagihan lunas:
                // total pembayaran berstatus berhasil harus menutup
                // total_biaya penyewaan. Pembayaran menunggu verifikasi
                // (termasuk bukti QRIS yang baru diunggah) belum dihitung.
                $terbayar = round((float) $penyewaan->pembayaran()
                    ->where('status_pembayaran', 'berhasil')
                    ->sum('jumlah_bayar'), 2);

                if ($terbayar + 0.01 < round((float) $penyewaan->total_biaya, 2)) {
                    $sisa = round((float) $penyewaan->total_biaya - $terbayar, 2);

                    throw ValidationException::withMessages([
                        'status' =>
                            'Penyewaan belum dapat dimulai karena pembayaran belum lunas. Sisa tagihan: Rp '
                            . number_format($sisa, 0, ',', '.') . '.',
                    ]);
                }

                // Satu kendaraan fisik hanya boleh dipakai satu penyewaan
                // berlangsung pada saat yang sama.
                $sedangDipakai = Penyewaan::query()
                    ->where('kendaraan_id', $kendaraan->id)
                    ->where('id', '!=', $penyewaan->id)
                    ->where('status', 'berlangsung')
                    ->exists();

                if ($sedangDipakai) {
                    throw ValidationException::withMessages([
                        'kendaraan_id' =>
                            'Kendaraan masih dipakai penyewaan lain yang sedang berlangsung.',
                    ]);
                }

                $penyewaan->update([
                    'status' => 'berlangsung',
                ]);

                // Kendaraan diserahkan: status menjadi disewa
                $kendaraan->update([
                    'status' => 'disewa',
                ]);
            }

            /*
             * ADMIN MEMBATALKAN PENYEWAAN
             */
            if ($aksi === 'batal') {

                if (
                    $penyewaan->pembayaran()
                        ->where('status_pembayaran', 'berhasil')
                        ->exists()
                ) {
                    throw ValidationException::withMessages([
                        'status' =>
                            'Penyewaan memiliki pembayaran berhasil dan tidak dapat dibatalkan.',
                    ]);
                }

                $penyewaan->update([
                    'status' => 'dibatalkan',
                ]);

                // Status kendaraan mengikuti keadaan sebenarnya: tetap
                // disewa bila masih ada penyewaan lain yang berlangsung,
                // tetap perawatan bila sedang perawatan, selain itu
                // tersedia. Pembatalan pemesanan masa depan tidak boleh
                // membuat kendaraan yang sedang dipakai tampak tersedia.
                if ($kendaraan->status !== 'perawatan') {
                    $masihDipakai = Penyewaan::query()
                        ->where('kendaraan_id', $kendaraan->id)
                        ->where('status', 'berlangsung')
                        ->exists();

                    $kendaraan->update([
                        'status' => $masihDipakai ? 'disewa' : 'tersedia',
                    ]);
                }
            }

            return $penyewaan->fresh([
                'pelanggan',
                'kendaraan',
            ]);
        });
    }

    /**
     * Menghapus penyewaan.
     */
    public function hapus(Penyewaan $penyewaan): void
    {
        DB::transaction(function () use ($penyewaan) {
            $penyewaan = Penyewaan::query()
                ->lockForUpdate()
                ->findOrFail($penyewaan->id);

            if ($penyewaan->status !== 'menunggu') {
                throw ValidationException::withMessages([
                    'status' => 'Hanya penyewaan menunggu yang dapat dihapus.',
                ]);
            }

            if ($penyewaan->pembayaran()->exists()) {
                throw ValidationException::withMessages([
                    'status' => 'Penyewaan yang sudah memiliki pembayaran tidak dapat dihapus.',
                ]);
            }

            // Dokumentasi/checklist adalah bukti serah terima; jangan
            // sampai terhapus cascade atau error FK mentah.
            if (
                DokumentasiKendaraan::query()
                    ->where('penyewaan_id', $penyewaan->id)->exists()
                || ChecklistSerahTerima::query()
                    ->where('penyewaan_id', $penyewaan->id)->exists()
            ) {
                throw ValidationException::withMessages([
                    'status' =>
                        'Penyewaan yang sudah memiliki dokumentasi atau checklist tidak dapat dihapus.',
                ]);
            }

            $penyewaan->delete();
        });
    }

    /**
     * Memastikan kendaraan dapat disewa.
     */
    private function pastikanBisaDisewa(
        Kendaraan $kendaraan,
        Pelanggan $pelanggan,
        string $mulai,
        string $akhir,
        ?int $abaikanId = null
    ): void {

        if ($pelanggan->status !== 'aktif') {
            throw ValidationException::withMessages([
                'pelanggan_id' =>
                    'Pelanggan nonaktif tidak dapat melakukan penyewaan.',
            ]);
        }

        if ($kendaraan->status === 'perawatan') {
            throw ValidationException::withMessages([
                'kendaraan_id' =>
                    'Kendaraan sedang perawatan dan tidak dapat disewa.',
            ]);
        }

        $bentrok = Penyewaan::query()
            ->where('kendaraan_id', $kendaraan->id)
            ->whereIn(
                'status',
                ['menunggu', 'dikonfirmasi', 'berlangsung']
            )
            ->when(
                $abaikanId,
                fn ($query) => $query->where('id', '!=', $abaikanId)
            )
            ->whereDate('tanggal_sewa', '<=', $akhir)
            ->whereDate('tanggal_rencana_kembali', '>=', $mulai)
            ->exists();

        if ($bentrok) {
            throw ValidationException::withMessages([
                'kendaraan_id' =>
                    'Kendaraan sudah memiliki penyewaan pada periode yang bertabrakan.',
            ]);
        }
    }

    /**
     * Membuat kode penyewaan otomatis.
     */
    private function kodeBaru(): string
    {
        $terakhir = Penyewaan::query()
            ->lockForUpdate()
            ->orderByDesc('id')
            ->value('kode_penyewaan');

        $nomor = 1;

        if (
            is_string($terakhir) &&
            preg_match('/(\d+)$/', $terakhir, $cocok)
        ) {
            $nomor = ((int) $cocok[1]) + 1;
        }

        return 'SW-' . str_pad(
            (string) $nomor,
            5,
            '0',
            STR_PAD_LEFT
        );
    }
}
