<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Checklist serah terima kendaraan per penyewaan, melengkapi
 * dokumentasi foto kondisi. Satu checklist 'sebelum' (serah
 * terima awal) dan satu 'sesudah' (pengembalian) per penyewaan,
 * sehingga keduanya bisa dibandingkan.
 */
class ChecklistSerahTerima extends Model
{
    protected $table = 'checklist_serah_terima';

    /** Item kelengkapan kendaraan => label Bahasa Indonesia. */
    public const KELENGKAPAN = [
        'stnk' => 'STNK',
        'kunci_cadangan' => 'Kunci Cadangan',
        'dongkrak' => 'Dongkrak',
        'ban_serep' => 'Ban Serep',
        'segitiga_pengaman' => 'Segitiga Pengaman',
        'p3k' => 'Kotak P3K',
        'apar' => 'APAR',
    ];

    /** Nilai kondisi yang sah => label. */
    public const KONDISI = [
        'baik' => 'Baik',
        'cukup' => 'Cukup',
        'perlu_perhatian' => 'Perlu Perhatian',
    ];

    /** Field kondisi pada tabel => label. */
    public const FIELD_KONDISI = [
        'kondisi_ban' => 'Kondisi Ban',
        'kondisi_bodi' => 'Kondisi Bodi',
        'kondisi_interior' => 'Kondisi Interior',
        'kondisi_mesin' => 'Kondisi Mesin',
        'kelistrikan_ac' => 'Kelistrikan & AC',
    ];

    /** Level bahan bakar yang sah => label. */
    public const BAHAN_BAKAR = [
        'kosong' => 'Kosong',
        'seperempat' => '1/4',
        'setengah' => '1/2',
        'tiga_perempat' => '3/4',
        'penuh' => 'Penuh',
    ];

    protected $fillable = [
        'penyewaan_id',
        'kendaraan_id',
        'petugas_id',
        'jenis',
        'odometer_km',
        'bahan_bakar',
        'kondisi_ban',
        'kondisi_bodi',
        'kondisi_interior',
        'kondisi_mesin',
        'kelistrikan_ac',
        'kelengkapan',
        'catatan',
        'nama_penerima',
        'tanda_tangan',
        'waktu_serah_terima',
    ];

    protected function casts(): array
    {
        return [
            'kelengkapan' => 'array',
            'odometer_km' => 'integer',
            'waktu_serah_terima' => 'datetime',
        ];
    }

    public function penyewaan(): BelongsTo
    {
        return $this->belongsTo(Penyewaan::class);
    }

    public function kendaraan(): BelongsTo
    {
        return $this->belongsTo(Kendaraan::class);
    }

    public function petugas(): BelongsTo
    {
        return $this->belongsTo(User::class, 'petugas_id');
    }

    public function labelKondisi(string $field): string
    {
        return self::KONDISI[$this->{$field}] ?? '-';
    }

    public function labelBahanBakar(): string
    {
        return self::BAHAN_BAKAR[$this->bahan_bakar] ?? '-';
    }
}
