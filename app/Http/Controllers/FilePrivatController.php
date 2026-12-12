<?php

namespace App\Http\Controllers;

use App\Models\ChecklistSerahTerima;
use App\Models\DokumentasiKendaraan;
use App\Models\Pembayaran;
use App\Services\FilePrivatLayanan;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Membuka file privat lewat route terautentikasi.
 *
 * Hak akses dijaga middleware role pada route:
 * - buktiPembayaranStaf: admin & petugas (petugas memang boleh
 *   melihat pembayaran).
 * - buktiPembayaranCustomer: customer pemilik penyewaan saja,
 *   bukan pemilik mendapat 404 agar keberadaan data tidak bocor.
 * - fotoDokumentasi: admin & petugas; customer tetap 403 dari
 *   area staf seperti dokumentasi kondisi selama ini.
 * - tandaTanganChecklist: admin & petugas, sama seperti
 *   dokumentasi kondisi.
 */
class FilePrivatController extends Controller
{
    private const POSISI_FOTO = [
        'foto_depan',
        'foto_belakang',
        'foto_samping_kanan',
        'foto_samping_kiri',
        'foto_interior',
        'foto_tambahan',
    ];

    public function __construct(private FilePrivatLayanan $filePrivat) {}

    public function buktiPembayaranStaf(Pembayaran $pembayaran): StreamedResponse
    {
        return $this->layaniBukti($pembayaran);
    }

    public function buktiPembayaranCustomer(Request $request, Pembayaran $pembayaran): StreamedResponse
    {
        $pelanggan = $request->user()->pelanggan;

        if (! $pelanggan
            || ! $pembayaran->penyewaan
            || $pembayaran->penyewaan->pelanggan_id != $pelanggan->id) {
            abort(404);
        }

        return $this->layaniBukti($pembayaran);
    }

    public function fotoDokumentasi(DokumentasiKendaraan $dokumentasi, string $posisi): StreamedResponse
    {
        if (! in_array($posisi, self::POSISI_FOTO, true)) {
            abort(404);
        }

        $path = $dokumentasi->{$posisi};
        $respons = $this->filePrivat->respons(
            $path,
            $this->namaAman('dokumentasi-'.$dokumentasi->jenis.'-'.$posisi, $path)
        );

        abort_if($respons === null, 404, 'Foto dokumentasi tidak ditemukan.');

        return $respons;
    }

    public function tandaTanganChecklist(ChecklistSerahTerima $checklist): StreamedResponse
    {
        $path = $checklist->tanda_tangan;
        $respons = $this->filePrivat->respons(
            $path,
            $this->namaAman('tanda-tangan-'.$checklist->jenis.'-penyewaan-'.$checklist->penyewaan_id, $path)
        );

        abort_if($respons === null, 404, 'Tanda tangan checklist tidak ditemukan.');

        return $respons;
    }

    private function layaniBukti(Pembayaran $pembayaran): StreamedResponse
    {
        $path = $pembayaran->bukti_pembayaran;
        $respons = $this->filePrivat->respons(
            $path,
            $this->namaAman('bukti-'.($pembayaran->kode_pembayaran ?? $pembayaran->id), $path)
        );

        abort_if($respons === null, 404, 'Bukti pembayaran tidak ditemukan.');

        return $respons;
    }

    private function namaAman(string $dasar, ?string $path): string
    {
        $ekstensi = strtolower(pathinfo((string) $path, PATHINFO_EXTENSION));
        $dasar = preg_replace('/[^A-Za-z0-9_-]+/', '-', $dasar) ?: 'berkas';

        return $ekstensi !== '' ? $dasar.'.'.$ekstensi : $dasar;
    }
}
