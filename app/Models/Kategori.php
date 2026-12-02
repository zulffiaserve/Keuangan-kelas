<?php

namespace App\Models;

use App\Models\Concerns\BelongsToKelas;
use Illuminate\Database\Eloquent\Model;

class Kategori extends Model
{
    use BelongsToKelas;

    protected $table = 'kategori';

    protected $fillable = [
        'nama_kategori',
        'kelas_id',
        'jenis',
        'keterangan',
        'is_active',
    ];
}
