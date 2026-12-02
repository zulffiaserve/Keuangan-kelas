<?php

namespace App\Models;

use App\Models\Concerns\BelongsToKelas;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Tagihan extends Model
{
    use BelongsToKelas;

    protected $table = 'tagihan';

    protected $fillable = [
        'siswa_id',
        'kelas_id',
        'kategori_id',
        'tabungan_id',
        'judul',
        'nominal',
        'tanggal_jatuh_tempo',
        'status',
        'catatan',
    ];

    protected $casts = [
        'nominal' => 'decimal:2',
        'tanggal_jatuh_tempo' => 'date',
    ];

    public function siswa(): BelongsTo
    {
        return $this->belongsTo(Siswa::class);
    }

    public function kategori(): BelongsTo
    {
        return $this->belongsTo(Kategori::class);
    }

    public function tabungan(): BelongsTo
    {
        return $this->belongsTo(Tabungan::class, 'tabungan_id');
    }
}
