<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * Audit log khusus admin (route dijaga middleware role:admin).
 * Hanya membaca; baris audit tidak dapat diubah/dihapus dari UI.
 */
class AuditLogController extends Controller
{
    private const MODUL = [
        'penyewaan' => 'Penyewaan',
        'pembayaran' => 'Pembayaran',
        'pengembalian' => 'Pengembalian',
        'kendaraan' => 'Kendaraan',
        'pelanggan' => 'Pelanggan',
        'geofence' => 'Zona Geofence',
        'dokumentasi_kendaraan' => 'Dokumentasi Kendaraan',
        'pengaturan_qris' => 'Pengaturan QRIS',
        'pengguna' => 'Pengguna',
    ];

    private const AKSI = [
        'dibuat' => 'Dibuat',
        'diperbarui' => 'Diperbarui',
        'dihapus' => 'Dihapus',
    ];

    public function index(Request $request)
    {
        $filter = $request->validate([
            'modul' => ['nullable', 'string', 'in:'.implode(',', array_keys(self::MODUL))],
            'aksi' => ['nullable', 'string', 'in:'.implode(',', array_keys(self::AKSI))],
            'user_id' => ['nullable', 'integer', 'exists:users,id'],
            'tanggal_mulai' => ['nullable', 'date'],
            'tanggal_selesai' => ['nullable', 'date'],
            'pencarian' => ['nullable', 'string', 'max:100'],
        ]);

        if (! empty($filter['tanggal_mulai']) && ! empty($filter['tanggal_selesai'])
            && $filter['tanggal_selesai'] < $filter['tanggal_mulai']) {
            throw ValidationException::withMessages([
                'tanggal_selesai' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.',
            ]);
        }

        $auditLogs = AuditLog::query()
            ->when($filter['modul'] ?? null, fn ($q, $modul) => $q->where('modul', $modul))
            ->when($filter['aksi'] ?? null, fn ($q, $aksi) => $q->where('aksi', $aksi))
            ->when($filter['user_id'] ?? null, fn ($q, $userId) => $q->where('user_id', $userId))
            ->when($filter['tanggal_mulai'] ?? null, fn ($q, $tgl) => $q->whereDate('created_at', '>=', $tgl))
            ->when($filter['tanggal_selesai'] ?? null, fn ($q, $tgl) => $q->whereDate('created_at', '<=', $tgl))
            ->when($filter['pencarian'] ?? null, function ($q, $kata) {
                $q->where(function ($sub) use ($kata) {
                    $sub->where('deskripsi', 'like', '%'.$kata.'%')
                        ->orWhere('nama_pengguna', 'like', '%'.$kata.'%');
                });
            })
            ->latest('created_at')
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        return view('admin.audit-log.index', [
            'auditLogs' => $auditLogs,
            'filter' => $filter,
            'daftarModul' => self::MODUL,
            'daftarAksi' => self::AKSI,
            'daftarPengguna' => User::query()->orderBy('name')->get(['id', 'name', 'role']),
        ]);
    }

    public function show(AuditLog $auditLog)
    {
        return view('admin.audit-log.show', [
            'auditLog' => $auditLog,
            'daftarModul' => self::MODUL,
            'daftarAksi' => self::AKSI,
        ]);
    }
}
