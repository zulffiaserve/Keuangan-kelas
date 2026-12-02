<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

trait BelongsToKelas
{
    protected static function bootBelongsToKelas(): void
    {
        static::addGlobalScope('kelas', function (Builder $builder) {
            $kelasId = auth()->user()?->kelas_id;
            $column = $builder->getModel()->qualifyColumn('kelas_id');

            if ($kelasId) {
                $builder->where($column, $kelasId);
            } else {
                $builder->whereRaw('1 = 0');
            }
        });

        static::creating(function (Model $model) {
            $kelasId = auth()->user()?->kelas_id;

            if (! $model->getAttribute('kelas_id') && $kelasId) {
                $model->setAttribute('kelas_id', $kelasId);
            }

            if ($kelasId && (int) $model->getAttribute('kelas_id') !== (int) $kelasId) {
                abort(403, 'Data tidak dapat dipindahkan ke kelas lain.');
            }
        });

        static::updating(function (Model $model) {
            $kelasId = auth()->user()?->kelas_id;

            if ($kelasId && (int) $model->getAttribute('kelas_id') !== (int) $kelasId) {
                abort(403, 'Data tidak dapat dipindahkan ke kelas lain.');
            }
        });
    }
}
