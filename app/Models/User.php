<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected static function booted(): void
    {
        static::created(function (User $user) {
            if ($user->role !== 'bendahara' || ! $user->kelas_id) {
                return;
            }

            $hasPrimary = DB::table('class_treasurers')
                ->where('class_id', $user->kelas_id)
                ->where('position', 'utama')
                ->exists();

            DB::table('class_treasurers')->insert([
                'class_id' => $user->kelas_id,
                'user_id' => $user->id,
                'position' => $hasPrimary ? 'pendamping' : 'utama',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });
    }

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'is_active',
        'kelas_id',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function siswa()
    {
        return $this->hasOne(Siswa::class, 'user_id');
    }

    public function kelas()
    {
        return $this->belongsTo(Kelas::class);
    }

    public function kelasBendahara(): BelongsToMany
    {
        return $this->belongsToMany(Kelas::class, 'class_treasurers', 'user_id', 'class_id')
            ->withPivot('position')
            ->withTimestamps();
    }

    public function isTreasurerForClass(int $classId, ?string $position = null): bool
    {
        return DB::table('class_treasurers')
            ->where('class_id', $classId)
            ->where('user_id', $this->getKey())
            ->when($position, fn ($query) => $query->where('position', $position))
            ->exists();
    }
}
