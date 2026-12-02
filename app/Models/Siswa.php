<?php

namespace App\Models;

use App\Models\Concerns\BelongsToKelas;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Siswa extends Model
{
    use BelongsToKelas;

    protected $table = 'siswa';

    protected $fillable = [
        'kelas_id',
        'user_id',
        'nama_siswa',
        'nis',
        'no_hp_siswa',
        'nisn',
        'tanggal_lahir',
        'jenis_kelamin',
        'alamat',
        'nama_wali',
        'no_hp_wali',
        'email_wali',
        'hubungan_wali',
        'status',
    ];

    protected $casts = [
        'tanggal_lahir' => 'date',
    ];

    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function transaksi()
    {
        return $this->hasMany(Transaksi::class, 'siswa_id');
    }

    public function tagihan()
    {
        return $this->hasMany(Tagihan::class, 'siswa_id');
    }

    public function setoranTabungan(): HasMany
    {
        return $this->hasMany(SetoranTabungan::class);
    }
}
