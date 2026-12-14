<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuditLog extends Model
{
    protected $table = 'audit_logs';

    // Audit log bersifat append-only: tidak ada updated_at.
    public const UPDATED_AT = null;

    protected $fillable = [
        'user_id',
        'nama_pengguna',
        'role_pengguna',
        'aksi',
        'modul',
        'model_type',
        'model_id',
        'deskripsi',
        'data_lama',
        'data_baru',
        'ip_address',
        'user_agent',
    ];

    protected $casts = [
        'data_lama' => 'array',
        'data_baru' => 'array',
        'created_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        // Append-only ditegakkan model, bukan hanya konvensi:
        // baris audit tidak dapat diubah atau dihapus lewat Eloquent.
        static::updating(fn () => false);
        static::deleting(fn () => false);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
