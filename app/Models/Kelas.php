<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Kelas extends Model
{
    protected $table = 'kelas';

    protected $fillable = [
        'nama_kelas',
        'tahun_ajaran',
        'wali_kelas',
        'kode_kelas',
        'qris_path',
        'rekening_tujuan',
    ];

    protected function casts(): array
    {
        return [
            'rekening_tujuan' => 'array',
        ];
    }

    public function siswa(): HasMany
    {
        return $this->hasMany(Siswa::class);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function bendaharas(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'class_treasurers', 'class_id', 'user_id')
            ->withPivot('position')
            ->withTimestamps();
    }
}
