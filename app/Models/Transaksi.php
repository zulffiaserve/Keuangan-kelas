<?php

namespace App\Models;

use App\Models\Concerns\BelongsToKelas;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Transaksi extends Model
{
    use BelongsToKelas;

    protected $table = 'transaksi';

    protected $fillable = [
        'kode_transaksi',
        'kelas_id',
        'siswa_id',
        'kategori_id',
        'tagihan_id',
        'tabungan_id',
        'user_id',
        'jenis',
        'sumber',
        'nominal',
        'tanggal_transaksi',
        'metode',
        'metode_pembayaran',
        'tujuan_bank',
        'bukti_transfer',
        'status',
        'keterangan',
        'bukti',
    ];

    protected $casts = [
        'tanggal_transaksi' => 'datetime',
        'nominal' => 'decimal:2',
    ];

    public function siswa(): BelongsTo
    {
        return $this->belongsTo(Siswa::class, 'siswa_id');
    }

    public function kategori(): BelongsTo
    {
        return $this->belongsTo(Kategori::class, 'kategori_id');
    }

    public function tagihan(): BelongsTo
    {
        return $this->belongsTo(Tagihan::class, 'tagihan_id');
    }

    public function tabungan(): BelongsTo
    {
        return $this->belongsTo(Tabungan::class, 'tabungan_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
