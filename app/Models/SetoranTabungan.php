<?php

namespace App\Models;

use App\Models\Concerns\BelongsToKelas;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SetoranTabungan extends Model
{
    use BelongsToKelas;

    protected $table = 'setoran_tabungan';

    protected $fillable = [
        'kelas_id',
        'tabungan_id',
        'siswa_id',
        'transaksi_id',
        'nominal',
        'tanggal_setoran',
    ];

    public function tabungan(): BelongsTo
    {
        return $this->belongsTo(Tabungan::class, 'tabungan_id');
    }

    public function transaksi(): BelongsTo
    {
        return $this->belongsTo(Transaksi::class, 'transaksi_id');
    }
}
