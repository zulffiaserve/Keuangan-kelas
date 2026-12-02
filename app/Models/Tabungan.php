<?php

namespace App\Models;

use App\Models\Concerns\BelongsToKelas;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Tabungan extends Model
{
    use BelongsToKelas;

    protected $table = 'tabungan';

    protected $fillable = [
        'nama_program',
        'kelas_id',
        'deskripsi',
        'target_total',
        'target_per_siswa',
        'tanggal_mulai',
        'tanggal_target',
        'status',
    ];

    protected $casts = [
        'target_total' => 'decimal:2',
        'target_per_siswa' => 'decimal:2',
        'tanggal_mulai' => 'date',
        'tanggal_target' => 'date',
    ];

    public function transaksi(): HasMany
    {
        return $this->hasMany(Transaksi::class, 'tabungan_id');
    }

    public function tagihan(): HasMany
    {
        return $this->hasMany(Tagihan::class, 'tabungan_id');
    }

    public function setoran(): HasMany
    {
        return $this->hasMany(SetoranTabungan::class, 'tabungan_id');
    }
}
