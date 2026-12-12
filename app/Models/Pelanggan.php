<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\User;

class Pelanggan extends Model
{
    protected $table = 'pelanggan';

    protected $fillable = [
        'user_id',
        'kode_pelanggan',
        'nama_lengkap',
        'nik',
        'jenis_kelamin',
        'nomor_hp',
        'email',
        'alamat',
        'nomor_sim',
        'tanggal_lahir',
        'status',
    ];
    protected function casts(): array
    {
        return [
            'tanggal_lahir' => 'date',
        ];
    }

    public function penyewaan(): HasMany
    {
        return $this->hasMany(Penyewaan::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
