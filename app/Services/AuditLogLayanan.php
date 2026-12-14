<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Pencatat audit log terpusat.
 *
 * Kegagalan mencatat audit tidak boleh menggagalkan transaksi utama
 * (misalnya tabel audit_logs belum dimigrasi), jadi seluruh proses
 * dibungkus try/catch.
 */
class AuditLogLayanan
{
    /**
     * Field yang tidak pernah boleh masuk data audit.
     * nik ikut disaring karena data pribadi pelanggan.
     */
    private const FIELD_SENSITIF = [
        'password',
        'remember_token',
        'token',
        '_token',
        'nik',
    ];

    public static function catat(
        string $aksi,
        string $modul,
        ?Model $model,
        string $deskripsi,
        ?array $dataLama = null,
        ?array $dataBaru = null
    ): void {
        try {
            $pengguna = Auth::user();
            $request = request();

            AuditLog::create([
                'user_id' => $pengguna?->id,
                'nama_pengguna' => $pengguna?->name ?? 'Sistem',
                'role_pengguna' => $pengguna?->role,
                'aksi' => $aksi,
                'modul' => $modul,
                'model_type' => $model ? $model::class : null,
                'model_id' => $model?->getKey(),
                'deskripsi' => $deskripsi,
                'data_lama' => $dataLama !== null ? self::saring($dataLama) : null,
                'data_baru' => $dataBaru !== null ? self::saring($dataBaru) : null,
                'ip_address' => $request?->ip(),
                'user_agent' => $request?->userAgent()
                    ? mb_substr($request->userAgent(), 0, 255)
                    : null,
            ]);
        } catch (Throwable $e) {
            // Audit bersifat pendukung; transaksi utama tetap berjalan,
            // tetapi kegagalannya dicatat agar tidak hilang diam-diam.
            Log::warning('Audit log gagal dicatat', [
                'aksi' => $aksi,
                'modul' => $modul,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Buang field sensitif dari data yang akan disimpan.
     */
    public static function saring(array $data): array
    {
        foreach (self::FIELD_SENSITIF as $field) {
            unset($data[$field]);
        }

        return $data;
    }
}
