<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Penyewaan extends Model
{
    protected $table = 'penyewaan';

    protected $fillable = [
        'kode_penyewaan',
        'pelanggan_id',
        'kendaraan_id',
        'tanggal_sewa',
        'tanggal_rencana_kembali',
        'tanggal_kembali_aktual',
        'durasi_sewa',
        'harga_sewa_harian',
        'total_biaya',
        'catatan',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_sewa' => 'date',
            'tanggal_rencana_kembali' => 'date',
            'tanggal_kembali_aktual' => 'date',
            'harga_sewa_harian' => 'decimal:2',
            'total_biaya' => 'decimal:2',
        ];
    }

    /**
     * Hari keterlambatan penyewaan yang masih berlangsung dan belum
     * dikembalikan, dihitung dari tanggal rencana kembali terhadap
     * hari ini (Asia/Jakarta). Rumusnya sama dengan denda saat
     * pengembalian dicatat di PengembalianLayanan::hitung().
     */
    public function hariTerlambat(?Carbon $pada = null): int
    {
        if ($this->status !== 'berlangsung' || ! $this->tanggal_rencana_kembali) {
            return 0;
        }

        $hariIni = ($pada ?? Carbon::now('Asia/Jakarta'))->copy()->startOfDay();
        $rencana = $this->tanggal_rencana_kembali->copy()->startOfDay();

        return max(0, (int) round($rencana->diffInDays($hariIni, false)));
    }

    public function apakahTerlambat(?Carbon $pada = null): bool
    {
        return $this->hariTerlambat($pada) > 0;
    }

    /** Estimasi denda berjalan: hari terlambat x harga sewa harian. */
    public function estimasiDendaKeterlambatan(?Carbon $pada = null): float
    {
        return round($this->hariTerlambat($pada) * (float) $this->harga_sewa_harian, 2);
    }

    /** Penyewaan berlangsung yang kendaraannya belum kembali. */
    public function scopeBelumKembali(Builder $query): Builder
    {
        return $query->where('status', 'berlangsung')
            ->whereDoesntHave('pengembalian');
    }

    /** Penyewaan berlangsung yang sudah lewat tanggal rencana kembali. */
    public function scopeTerlambat(Builder $query, ?Carbon $pada = null): Builder
    {
        $hariIni = ($pada ?? Carbon::now('Asia/Jakarta'))->toDateString();

        return $query->belumKembali()
            ->whereDate('tanggal_rencana_kembali', '<', $hariIni);
    }

    public function pelanggan(): BelongsTo
    {
        return $this->belongsTo(Pelanggan::class);
    }

    public function kendaraan(): BelongsTo
    {
        return $this->belongsTo(Kendaraan::class);
    }

    public function pembayaran(): HasMany
    {
        return $this->hasMany(Pembayaran::class);
    }

    public function pengembalian(): HasOne
    {
        return $this->hasOne(Pengembalian::class);
    }
    public function pelacakanGps(): HasMany
    {
        return $this->hasMany(PelacakanGps::class);
    }

    public function dokumentasiKendaraan(): HasMany
    {
        return $this->hasMany(DokumentasiKendaraan::class);
    }
}
