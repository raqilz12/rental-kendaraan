<?php

namespace App\Services;

use App\Models\Kendaraan;
use App\Models\Pengembalian;
use App\Models\Penyewaan;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PengembalianLayanan
{
    public function hitung(Penyewaan $penyewaan, string $tanggalPengembalian, float $biayaKerusakan = 0): array
    {
        $aktual = Carbon::parse($tanggalPengembalian)->startOfDay();
        $rencana = $penyewaan->tanggal_rencana_kembali->copy()->startOfDay();
        $terlambat = max(0, (int) round($rencana->diffInDays($aktual, false)));
        $denda = round($terlambat * (float) $penyewaan->harga_sewa_harian, 2);

        return [
            'keterlambatan_hari' => $terlambat,
            'denda_keterlambatan' => $denda,
            'biaya_kerusakan' => round($biayaKerusakan, 2),
            'total_tambahan' => round($denda + $biayaKerusakan, 2),
        ];
    }

    public function catat(array $data): Pengembalian
    {
        return DB::transaction(function () use ($data) {
            $penyewaan = Penyewaan::query()->lockForUpdate()->findOrFail($data['penyewaan_id']);
            $kendaraan = Kendaraan::query()->lockForUpdate()->findOrFail($penyewaan->kendaraan_id);

            if ($penyewaan->status !== 'berlangsung') {
                throw ValidationException::withMessages([
                    'penyewaan_id' => 'Hanya penyewaan berlangsung yang dapat dikembalikan.',
                ]);
            }

            if ($penyewaan->pengembalian()->exists()) {
                throw ValidationException::withMessages([
                    'penyewaan_id' => 'Penyewaan ini sudah memiliki data pengembalian.',
                ]);
            }

            $hitung = $this->hitung(
                $penyewaan,
                $data['tanggal_pengembalian'],
                (float) ($data['biaya_kerusakan'] ?? 0)
            );

            $pengembalian = Pengembalian::create([
                'kode_pengembalian' => $this->kodeBaru(),
                'penyewaan_id' => $penyewaan->id,
                'tanggal_pengembalian' => $data['tanggal_pengembalian'],
                'kondisi_sebelum' => $data['kondisi_sebelum'] ?? null,
                'kondisi_sesudah' => $data['kondisi_sesudah'] ?? null,
                'keterlambatan_hari' => $hitung['keterlambatan_hari'],
                'denda_keterlambatan' => $hitung['denda_keterlambatan'],
                'biaya_kerusakan' => $hitung['biaya_kerusakan'],
                'catatan' => $data['catatan'] ?? null,
            ]);

            $penyewaan->update([
                'status' => 'selesai',
                'tanggal_kembali_aktual' => Carbon::parse($data['tanggal_pengembalian'])->toDateString(),
            ]);

            $kendaraan->update(['status' => 'tersedia']);

            return $pengembalian->fresh(['penyewaan.pelanggan', 'penyewaan.kendaraan']);
        });
    }

    public function daftarPenyewaanAktif(?int $sertakanId = null)
    {
        return Penyewaan::query()
            ->with(['pelanggan', 'kendaraan'])
            ->where(function ($query) use ($sertakanId) {
                $query->where('status', 'berlangsung')
                    ->whereDoesntHave('pengembalian');

                if ($sertakanId) {
                    $query->orWhere('id', $sertakanId);
                }
            })
            ->latest()
            ->get();
    }

    private function kodeBaru(): string
    {
        $terakhir = Pengembalian::query()
            ->lockForUpdate()
            ->orderByDesc('id')
            ->value('kode_pengembalian');

        $nomor = 1;

        if (is_string($terakhir) && preg_match('/(\d+)$/', $terakhir, $cocok)) {
            $nomor = ((int) $cocok[1]) + 1;
        }

        return 'KB-'.str_pad((string) $nomor, 5, '0', STR_PAD_LEFT);
    }
}
