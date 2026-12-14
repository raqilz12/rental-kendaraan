<?php

namespace App\Services;

use App\Models\Pembayaran;
use App\Models\Penyewaan;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class PembayaranLayanan
{
    public function catat(
        array $data,
        ?UploadedFile $bukti,
        ?UploadedFile $qris = null
    ): Pembayaran {
        return DB::transaction(function () use ($data, $bukti, $qris) {
            $penyewaan = Penyewaan::query()
                ->lockForUpdate()
                ->findOrFail($data['penyewaan_id']);

            $jumlah = round((float) $data['jumlah_bayar'], 2);

            $this->pastikanBisaDicatat($penyewaan, $jumlah);

            // Tunai langsung berhasil. Metode lain yang sudah membawa
            // bukti (transfer/e-wallet dicatat admin) langsung
            // menunggu_verifikasi; QRIS tanpa bukti masih menunggu
            // customer membayar dan mengunggah bukti.
            $status = $data['metode_pembayaran'] === 'tunai'
                ? 'berhasil'
                : ($bukti ? 'menunggu_verifikasi' : 'menunggu');

            $pembayaran = Pembayaran::create([
                'kode_pembayaran' => $this->kodeBaru(),
                'penyewaan_id' => $penyewaan->id,
                'tanggal_pembayaran' => $data['tanggal_pembayaran'],
                'jumlah_bayar' => $jumlah,
                'metode_pembayaran' => $data['metode_pembayaran'],
                'bukti_pembayaran' => $bukti?->store('pembayaran', 'privat'),
                'qris_image' => $qris?->store('qris', 'public'),
                'qris_expired_at' => $data['metode_pembayaran'] === 'qris'
                    ? ($data['qris_expired_at'] ?? null)
                    : null,
                'status_pembayaran' => $status,
                'catatan' => $data['catatan'] ?? null,
            ]);

            if ($status === 'berhasil') {
                $this->konfirmasiJikaLunas($penyewaan);
            }

            return $pembayaran;
        });
    }

    public function perbarui(
        Pembayaran $pembayaran,
        array $data,
        ?UploadedFile $bukti,
        ?UploadedFile $qris = null
    ): Pembayaran {
        if (! in_array($pembayaran->status_pembayaran, ['menunggu', 'menunggu_verifikasi'], true)) {
            throw ValidationException::withMessages([
                'status_pembayaran' =>
                    'Hanya pembayaran yang belum diverifikasi yang dapat diubah.',
            ]);
        }

        return DB::transaction(function () use (
            $pembayaran,
            $data,
            $bukti,
            $qris
        ) {
            $pembayaran = Pembayaran::query()
                ->lockForUpdate()
                ->findOrFail($pembayaran->id);

            $penyewaan = Penyewaan::query()
                ->lockForUpdate()
                ->findOrFail($pembayaran->penyewaan_id);

            // Periksa ulang setelah lock agar pembayaran yang baru
            // terverifikasi request lain tidak tertimpa form lama.
            if (! in_array($pembayaran->status_pembayaran, ['menunggu', 'menunggu_verifikasi'], true)) {
                throw ValidationException::withMessages([
                    'status_pembayaran' =>
                        'Hanya pembayaran yang belum diverifikasi yang dapat diubah.',
                ]);
            }

            $jumlah = round((float) $data['jumlah_bayar'], 2);

            $this->pastikanBisaDicatat(
                $penyewaan,
                $jumlah,
                $pembayaran->id
            );

            $pathBukti = $pembayaran->bukti_pembayaran;
            $pathQris = $pembayaran->qris_image;

            if ($bukti) {
                $pathBaru = $bukti->store('pembayaran', 'privat');
                $this->hapusBerkas($pathBukti);
                $pathBukti = $pathBaru;
            }

            if ($data['metode_pembayaran'] === 'qris') {
                if ($qris) {
                    $pathBaru = $qris->store('qris', 'public');
                    $this->hapusBerkas($pathQris);
                    $pathQris = $pathBaru;
                }
            } else {
                $this->hapusBerkas($pathQris);
                $pathQris = null;
            }

            $pembayaran->update([
                // Bukti sudah ada berarti menunggu verifikasi admin;
                // tanpa bukti kembali menunggu pembayaran customer.
                'status_pembayaran' => $pathBukti
                    ? 'menunggu_verifikasi'
                    : 'menunggu',
                'tanggal_pembayaran' => $data['tanggal_pembayaran'],
                'jumlah_bayar' => $jumlah,
                'metode_pembayaran' => $data['metode_pembayaran'],
                'bukti_pembayaran' => $pathBukti,
                'qris_image' => $pathQris,
                'qris_expired_at' => $data['metode_pembayaran'] === 'qris'
                    ? ($data['qris_expired_at'] ?? null)
                    : null,
                'catatan' => $data['catatan'] ?? null,
            ]);

            return $pembayaran->fresh();
        });
    }

    public function verifikasi(Pembayaran $pembayaran): Pembayaran
    {
        return DB::transaction(function () use ($pembayaran) {
            $pembayaran = Pembayaran::query()
                ->lockForUpdate()
                ->findOrFail($pembayaran->id);

            $penyewaan = Penyewaan::query()
                ->lockForUpdate()
                ->findOrFail($pembayaran->penyewaan_id);

            if (! in_array($pembayaran->status_pembayaran, ['menunggu', 'menunggu_verifikasi'], true)) {
                throw ValidationException::withMessages([
                    'status_pembayaran' =>
                        'Pembayaran ini tidak menunggu verifikasi.',
                ]);
            }

            if ($penyewaan->status === 'dibatalkan') {
                throw ValidationException::withMessages([
                    'status_pembayaran' =>
                        'Penyewaan sudah dibatalkan; pembayaran tidak dapat diverifikasi.',
                ]);
            }

            $terbayar = $this->nominal($penyewaan, ['berhasil']);

            $jumlah = round((float) $pembayaran->jumlah_bayar, 2);

            if (
                $jumlah >
                round((float) $penyewaan->total_biaya - $terbayar, 2)
            ) {
                throw ValidationException::withMessages([
                    'jumlah_bayar' =>
                        'Verifikasi melebihi sisa tagihan. Periksa pembayaran lain yang sudah berhasil.',
                ]);
            }

            $pembayaran->update([
                'status_pembayaran' => 'berhasil',
            ]);

            $this->konfirmasiJikaLunas($penyewaan);

            return $pembayaran->fresh();
        });
    }

    public function tolak(
        Pembayaran $pembayaran,
        ?string $catatan
    ): Pembayaran {
        return DB::transaction(function () use ($pembayaran, $catatan) {
            $pembayaran = Pembayaran::query()
                ->lockForUpdate()
                ->findOrFail($pembayaran->id);

            if (! in_array($pembayaran->status_pembayaran, ['menunggu', 'menunggu_verifikasi'], true)) {
                throw ValidationException::withMessages([
                    'status_pembayaran' =>
                        'Hanya pembayaran yang belum diverifikasi yang dapat ditolak.',
                ]);
            }

            $pembayaran->update([
                'status_pembayaran' => 'ditolak',
                'catatan' => $catatan ?: $pembayaran->catatan,
            ]);

            return $pembayaran->fresh();
        });
    }

    public function hapus(Pembayaran $pembayaran): void
    {
        DB::transaction(function () use ($pembayaran) {
            $pembayaran = Pembayaran::query()
                ->lockForUpdate()
                ->findOrFail($pembayaran->id);

            if ($pembayaran->status_pembayaran === 'berhasil') {
                throw ValidationException::withMessages([
                    'status_pembayaran' =>
                        'Pembayaran yang sudah berhasil tidak dapat dihapus.',
                ]);
            }

            $pathBukti = $pembayaran->bukti_pembayaran;
            $pathQris = $pembayaran->qris_image;

            $pembayaran->delete();

            // File dihapus setelah commit agar rollback tidak
            // meninggalkan database menunjuk file yang sudah hilang.
            DB::afterCommit(function () use ($pathBukti, $pathQris) {
                $this->hapusBerkas($pathBukti);
                $this->hapusBerkas($pathQris);
            });
        });
    }

    public function sisaDapatDicatat(
        Penyewaan $penyewaan,
        ?int $abaikanId = null
    ): float {
        $terpakai = $this->nominal(
            $penyewaan,
            ['berhasil', 'menunggu', 'menunggu_verifikasi'],
            $abaikanId
        );

        return max(
            0,
            round((float) $penyewaan->total_biaya - $terpakai, 2)
        );
    }

    private function konfirmasiJikaLunas(Penyewaan $penyewaan): void
    {
        $penyewaan->refresh();

        $totalBerhasil = $this->nominal(
            $penyewaan,
            ['berhasil']
        );

        if (
            $totalBerhasil >= (float) $penyewaan->total_biaya &&
            $penyewaan->status === 'menunggu'
        ) {
            app(PenyewaanLayanan::class)->ubahStatus(
                $penyewaan,
                'konfirmasi'
            );
        }
    }

    private function pastikanBisaDicatat(
        Penyewaan $penyewaan,
        float $jumlah,
        ?int $abaikanId = null
    ): void {
        if ($penyewaan->status === 'dibatalkan') {
            throw ValidationException::withMessages([
                'penyewaan_id' =>
                    'Penyewaan yang dibatalkan tidak dapat menerima pembayaran.',
            ]);
        }

        $sisa = $this->sisaDapatDicatat($penyewaan, $abaikanId);

        if ($sisa <= 0) {
            throw ValidationException::withMessages([
                'penyewaan_id' =>
                    'Tagihan penyewaan ini sudah tercatat lunas atau masih menunggu verifikasi.',
            ]);
        }

        if ($jumlah > $sisa) {
            throw ValidationException::withMessages([
                'jumlah_bayar' =>
                    'Jumlah bayar melebihi sisa yang dapat dicatat: Rp '
                    . number_format($sisa, 0, ',', '.') . '.',
            ]);
        }
    }

    private function nominal(
        Penyewaan $penyewaan,
        array $status,
        ?int $abaikanId = null
    ): float {
        $total = Pembayaran::query()
            ->where('penyewaan_id', $penyewaan->id)
            ->whereIn('status_pembayaran', $status)
            ->when(
                $abaikanId,
                fn ($query) => $query->where('id', '!=', $abaikanId)
            )
            ->sum('jumlah_bayar');

        return round((float) $total, 2);
    }

    private function kodeBaru(): string
    {
        $terakhir = Pembayaran::query()
            ->lockForUpdate()
            ->orderByDesc('id')
            ->value('kode_pembayaran');

        $nomor = 1;

        if (
            is_string($terakhir) &&
            preg_match('/(\d+)$/', $terakhir, $cocok)
        ) {
            $nomor = ((int) $cocok[1]) + 1;
        }

        return 'BYR-' . str_pad(
            (string) $nomor,
            5,
            '0',
            STR_PAD_LEFT
        );
    }

    private function hapusBerkas(?string $path): void
    {
        // Bukti pembayaran kini di disk privat; file lama sebelum
        // migrasi file privat mungkin masih di disk public, jadi
        // keduanya dibersihkan. Gambar QRIS per pembayaran lama
        // juga tertangani karena path-nya hanya ada di public.
        if ($path) {
            Storage::disk('privat')->delete($path);
            Storage::disk('public')->delete($path);
        }
    }
}
