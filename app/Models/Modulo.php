<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Modulo extends Model
{
    /** Claves que nunca se asignan como extra por usuario. */
    public const CLAVES_NO_EXTRA = [
        'gestion_usuarios',
        'observatorio',
    ];

    protected $fillable = [
        'clave',
        'nombre',
        'descripcion',
        'route_name',
        'orden',
        'activo',
        'requires_manage_users',
    ];

    protected function casts(): array
    {
        return [
            'orden' => 'integer',
            'activo' => 'boolean',
            'requires_manage_users' => 'boolean',
        ];
    }

    /** @return HasMany<RoleModulo, $this> */
    public function roleModulos(): HasMany
    {
        return $this->hasMany(RoleModulo::class, 'modulo_id');
    }

    /** @return BelongsToMany<User, $this> */
    public function usuariosExtra(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'user_modulo');
    }

    public function esAsignableComoExtra(): bool
    {
        if (! $this->activo || $this->requires_manage_users) {
            return false;
        }

        return ! in_array((string) $this->clave, self::CLAVES_NO_EXTRA, true);
    }
}
