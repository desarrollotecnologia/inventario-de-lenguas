<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Schema;

#[Fillable(['workcolbeef_user_id', 'name', 'username', 'email', 'avatar_path', 'password', 'role', 'is_active', 'must_change_password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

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
            'is_active' => 'boolean',
            'must_change_password' => 'boolean',
        ];
    }

    /** URL pública de la foto de perfil, o null. */
    public function avatarUrl(): ?string
    {
        if ($this->avatar_path === null || $this->avatar_path === '') {
            return null;
        }

        return asset('storage/'.$this->avatar_path);
    }

    /** Iniciales para el avatar vacío (máx. 2). */
    public function avatarInitials(): string
    {
        $parts = preg_split('/\s+/', trim((string) $this->name)) ?: [];
        $initials = '';
        foreach ($parts as $part) {
            if ($part === '') {
                continue;
            }
            $initials .= mb_strtoupper(mb_substr($part, 0, 1));
            if (mb_strlen($initials) >= 2) {
                break;
            }
        }

        return $initials !== '' ? $initials : '?';
    }

    /**
     * Solo super administrador: gestión de usuarios y asignación de roles.
     */
    public function canManageUsers(): bool
    {
        return $this->role === 'super_admin' && $this->is_active;
    }

    /**
     * Puede registrar decomiso manual (no solo visualizar listado / Excel).
     */
    public function canRegistrarDecomisoManual(): bool
    {
        if (! $this->is_active || ! $this->canAccessModule('decomisos')) {
            return false;
        }

        $soloLectura = config('modulos_por_rol.decomisos_solo_lectura', []);
        if (! is_array($soloLectura)) {
            return true;
        }

        return ! in_array((string) ($this->role ?? ''), $soloLectura, true);
    }

    /**
     * Tarjeta del menú (incluye módulos que solo aplican con {@see self::canManageUsers()}).
     */
    public function canSeeMenuModule(Modulo $modulo): bool
    {
        if (! $this->is_active) {
            return false;
        }

        if ($modulo->requires_manage_users) {
            return $this->canManageUsers();
        }

        return $this->canAccessModule($modulo->clave);
    }

    /**
     * Módulos adicionales (excepciones) sobre la matriz del rol.
     *
     * @return BelongsToMany<Modulo, $this>
     */
    public function modulosExtra(): BelongsToMany
    {
        return $this->belongsToMany(Modulo::class, 'user_modulo');
    }

    /**
     * Permiso para rutas con middleware `module:*`.
     * Acceso = módulos del rol ∪ extras del usuario.
     * Matriz local (`role_modulo` + `modulos`); si no hay datos, config/modulos_por_rol.php.
     *
     * @param  string  $module  Clave del módulo (p. ej. inventario, ingresos).
     */
    public function canAccessModule(string $module): bool
    {
        if (! $this->is_active) {
            return false;
        }

        if ($this->roleGrantsModule($module)) {
            return true;
        }

        return $this->hasModuloExtra($module);
    }

    /**
     * Módulos que otorga el rol (activos), sin extras.
     *
     * @return EloquentCollection<int, Modulo>
     */
    public function modulosDelRol(?string $role = null): EloquentCollection
    {
        $role = $role ?? (string) ($this->role ?? '');

        if ($role === '' || ! Schema::hasTable('role_modulo') || ! Schema::hasTable('modulos')) {
            return $this->modulosDelRolDesdeConfig($role);
        }

        $hayMatrizParaRol = RoleModulo::query()->where('role', $role)->exists();
        if (! $hayMatrizParaRol) {
            return $this->modulosDelRolDesdeConfig($role);
        }

        return Modulo::query()
            ->where('activo', true)
            ->whereHas('roleModulos', static function ($q) use ($role): void {
                $q->where('role', $role);
            })
            ->orderBy('orden')
            ->orderBy('nombre')
            ->get();
    }

    public function hasModuloExtra(string $module): bool
    {
        if (! Schema::hasTable('user_modulo') || ! Schema::hasTable('modulos')) {
            return false;
        }

        return $this->modulosExtra()
            ->where('modulos.clave', $module)
            ->where('modulos.activo', true)
            ->exists();
    }

    /**
     * Sincroniza extras: solo módulos activos asignables que el rol no trae.
     *
     * @param  list<int|string>  $moduloIds
     * @return list<int>
     */
    public function syncModulosExtra(array $moduloIds, ?string $role = null): array
    {
        $role = $role ?? (string) ($this->role ?? '');
        $idsRol = $this->modulosDelRol($role)->pluck('id')->all();

        $validIds = Modulo::query()
            ->whereIn('id', array_map('intval', $moduloIds))
            ->where('activo', true)
            ->where('requires_manage_users', false)
            ->whereNotIn('clave', Modulo::CLAVES_NO_EXTRA)
            ->whereNotIn('id', $idsRol)
            ->pluck('id')
            ->map(static fn ($id): int => (int) $id)
            ->values()
            ->all();

        $this->modulosExtra()->sync($validIds);

        return $validIds;
    }

    private function roleGrantsModule(string $module): bool
    {
        if (! Schema::hasTable('role_modulo') || ! Schema::hasTable('modulos')) {
            return $this->canAccessModuleFromConfig($module);
        }

        $role = $this->role ?? '';
        $hayMatrizParaRol = RoleModulo::query()->where('role', $role)->exists();

        if (! $hayMatrizParaRol) {
            return $this->canAccessModuleFromConfig($module);
        }

        return RoleModulo::query()
            ->where('role', $role)
            ->whereHas('modulo', static function ($q) use ($module): void {
                $q->where('clave', $module)->where('activo', true);
            })
            ->exists();
    }

    /** @param  string  $module  Clave en config/modulos_por_rol.php (roles.*) */
    private function canAccessModuleFromConfig(string $module): bool
    {
        $role = $this->role ?? '';
        /** @var list<string>|null $modules */
        $modules = config('modulos_por_rol.roles.'.$role);

        return is_array($modules) && in_array($module, $modules, true);
    }

    /**
     * @return EloquentCollection<int, Modulo>
     */
    private function modulosDelRolDesdeConfig(string $role): EloquentCollection
    {
        /** @var list<string>|null $claves */
        $claves = config('modulos_por_rol.roles.'.$role);
        if (! is_array($claves) || $claves === [] || ! Schema::hasTable('modulos')) {
            return new EloquentCollection;
        }

        return Modulo::query()
            ->where('activo', true)
            ->whereIn('clave', $claves)
            ->orderBy('orden')
            ->orderBy('nombre')
            ->get();
    }

    /** Único registro con rol super_admin en la base (no se puede eliminar). */
    public function isSoleSuperAdmin(): bool
    {
        if ($this->role !== 'super_admin') {
            return false;
        }

        return self::query()->where('role', 'super_admin')->count() === 1;
    }

    /** Único super_admin activo: no se puede inactivar (bloqueo de acceso total). */
    public function isSoleActiveSuperAdmin(): bool
    {
        if ($this->role !== 'super_admin' || ! $this->is_active) {
            return false;
        }

        return self::query()->where('role', 'super_admin')->where('is_active', true)->count() === 1;
    }
}
