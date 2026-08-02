<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Permission;
use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasApiTokens;

    /** @use HasFactory<UserFactory> */
    use HasFactory;

    use HasRoles;
    use Notifiable;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'institution',
        'phone',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Permohonan yang diajukan pengguna ini sebagai pemohon.
     *
     * @return HasMany<Application, $this>
     */
    public function applications(): HasMany
    {
        return $this->hasMany(Application::class, 'applicant_id');
    }

    /**
     * Hasil pemeriksaan hak akses selama satu permintaan.
     *
     * @var array<string, bool>
     */
    private array $abilityCache = [];

    /**
     * Memeriksa kepemilikan sebuah hak akses, dengan hasil yang diingat.
     *
     * Daftar permohonan memeriksa beberapa hak akses untuk setiap barisnya.
     * Tanpa pengingatan ini, satu halaman berisi seratus baris menghasilkan
     * ratusan penelusuran hak akses yang jawabannya selalu sama.
     */
    public function hasAbility(Permission $permission): bool
    {
        return $this->abilityCache[$permission->value] ??= $this->can($permission->value);
    }

    /**
     * Setiap pengguna hanya memegang satu peran pada sistem ini.
     */
    public function primaryRole(): ?UserRole
    {
        $name = $this->getRoleNames()->first();

        return $name === null ? null : UserRole::from($name);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }
}
