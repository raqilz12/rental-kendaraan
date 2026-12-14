<?php

namespace App\Services;

use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Penyajian file privat RENTALKU (bukti pembayaran dan foto
 * dokumentasi kondisi).
 *
 * Semua file dilayani hanya dari disk 'privat' yang tidak punya
 * URL publik. File lama wajib dipindahkan sekali dengan
 * `php artisan rentalku:pindah-file-privat`; fallback baca dari
 * disk public sengaja dicabut agar bukti/foto lama tidak dapat
 * dibuka tanpa login lewat URL /storage.
 */
class FilePrivatLayanan
{
    public function ada(?string $path): bool
    {
        return $path !== null && $path !== ''
            && Storage::disk('privat')->exists($path);
    }

    /**
     * Respons inline (gambar/PDF tampil di browser) dengan nama
     * file aman. Mengembalikan null bila file tidak ditemukan di
     * disk privat; pemanggil yang menentukan abort 404.
     */
    public function respons(?string $path, string $namaFile): ?StreamedResponse
    {
        if (! $this->ada($path)) {
            return null;
        }

        return Storage::disk('privat')->response($path, $namaFile, [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * Hapus dari kedua disk: file baru di privat, file lama
     * mungkin masih di public.
     *
     * @param  string|array<int, string>|null  $path
     */
    public function hapus(string|array|null $path): void
    {
        if ($path === null || $path === '' || $path === []) {
            return;
        }

        Storage::disk('privat')->delete($path);
        Storage::disk('public')->delete($path);
    }
}
