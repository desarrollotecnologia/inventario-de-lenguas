<?php

namespace App\Http\Controllers\Usuarios;

use App\Http\Controllers\Controller;
use App\Models\Modulo;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class GestionUsuariosController extends Controller
{
    public function index(): View
    {
        $usuarios = User::query()
            ->orderBy('name')
            ->paginate(25)
            ->withQueryString();

        return view('gestion-usuarios.index', [
            'usuarios' => $usuarios,
            'rolesAsignables' => config('modulos_por_rol.asignables', []),
        ]);
    }

    public function create(): View
    {
        return view('gestion-usuarios.create', [
            'rolesAsignables' => config('modulos_por_rol.asignables', []),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $rolesValidos = array_keys(config('modulos_por_rol.asignables', []));

        $name = trim($request->string('name')->toString());
        $usernameRaw = Str::lower(trim($request->string('username')->toString()));
        $usernameAuto = $request->input('username_mode') === 'auto';

        if ($usernameRaw === '') {
            $usernameNorm = self::asegurarUsernameUnico(self::usernameDesdeNombre($name));
        } elseif ($usernameAuto && ! str_contains($usernameRaw, '@')) {
            $usernameNorm = self::asegurarUsernameUnico($usernameRaw);
        } else {
            $usernameNorm = $usernameRaw;
        }

        $request->merge([
            'name' => $name,
            'username' => $usernameNorm,
        ]);

        $validated = $request->validate(
            [
                'name' => ['required', 'string', 'max:255'],
                'username' => self::reglasValidacionUsername(),
                'email' => ['required', 'string', 'lowercase', 'email', 'max:255'],
                'password' => ['required', 'string', 'min:8', 'confirmed'],
                'role' => ['required', 'string', Rule::in($rolesValidos)],
            ],
            [
                'name.required' => 'Indique el nombre completo.',
                'username.required' => 'Indique el nombre de usuario.',
                'username.unique' => 'Ese nombre de usuario ya está en uso.',
                'email.required' => 'Indique el correo electrónico.',
                'email.email' => 'El correo electrónico no es válido.',
                'password.required' => 'Indique la contraseña.',
                'password.min' => 'La contraseña debe tener al menos 8 caracteres.',
                'password.confirmed' => 'La confirmación de la contraseña no coincide.',
                'role.required' => 'Seleccione un rol.',
                'role.in' => 'El rol seleccionado no es válido.',
            ],
        );

        User::query()->create([
            'name' => $validated['name'],
            'username' => $validated['username'],
            'email' => $validated['email'],
            'password' => $validated['password'],
            'role' => $validated['role'],
            'is_active' => true,
            'email_verified_at' => null,
        ]);

        return redirect()
            ->route('gestion.usuarios.index')
            ->with(
                'status',
                'Usuario creado correctamente. Login: '.$validated['username'].'.'
            );
    }

    public function edit(User $user): View
    {
        $modulosCtx = $this->contextoModulosEdicion($user, (string) $user->role);
        $matrizUi = $this->matrizModulosPorRolParaUi();
        $roleActual = (string) $user->role;
        if ($roleActual !== '' && ! array_key_exists($roleActual, $matrizUi)) {
            $matrizUi[$roleActual] = $modulosCtx['del_rol']
                ->pluck('id')
                ->map(static fn ($id): int => (int) $id)
                ->values()
                ->all();
        }

        return view('gestion-usuarios.edit', [
            'usuario' => $user,
            'rolesAsignables' => config('modulos_por_rol.asignables', []),
            'modulosDelRol' => $modulosCtx['del_rol'],
            'modulosOperativos' => $modulosCtx['operativos'],
            'modulosExtraIds' => $modulosCtx['extra_ids'],
            'matrizModulosPorRol' => $matrizUi,
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $rolesValidos = array_keys(config('modulos_por_rol.asignables', []));
        if (is_string($user->role) && $user->role !== '' && ! in_array($user->role, $rolesValidos, true)) {
            $rolesValidos[] = $user->role;
        }

        $name = trim($request->string('name')->toString());
        $usernameRaw = Str::lower(trim($request->string('username')->toString()));
        $usernameAuto = $request->input('username_mode') === 'auto';

        if ($usernameRaw === '') {
            $usernameNorm = self::asegurarUsernameUnicoExcepto(self::usernameDesdeNombre($name), $user->id);
        } elseif ($usernameAuto && ! str_contains($usernameRaw, '@') && $usernameRaw !== Str::lower((string) $user->username)) {
            $usernameNorm = self::asegurarUsernameUnicoExcepto($usernameRaw, $user->id);
        } else {
            $usernameNorm = $usernameRaw;
        }

        $request->merge([
            'name' => $name,
            'username' => $usernameNorm,
        ]);

        $validated = $request->validate(
            [
                'name' => ['required', 'string', 'max:255'],
                'username' => self::reglasValidacionUsername($user->id),
                'email' => ['required', 'string', 'lowercase', 'email', 'max:255'],
                'role' => ['required', 'string', Rule::in($rolesValidos)],
                'modulos_extra' => ['nullable', 'array'],
                'modulos_extra.*' => ['integer', 'exists:modulos,id'],
            ],
            [
                'name.required' => 'Indique el nombre completo.',
                'username.required' => 'Indique el nombre de usuario.',
                'username.unique' => 'Ese nombre de usuario ya está en uso.',
                'email.required' => 'Indique el correo electrónico.',
                'email.email' => 'El correo electrónico no es válido.',
                'role.required' => 'Seleccione un rol.',
                'role.in' => 'El rol seleccionado no es válido.',
                'modulos_extra.*.exists' => 'Uno de los módulos adicionales no es válido.',
            ],
        );

        if (
            $user->role === 'super_admin'
            && $validated['role'] !== 'super_admin'
            && $user->isSoleActiveSuperAdmin()
        ) {
            return redirect()
                ->route('gestion.usuarios.edit', $user)
                ->with('gestion_error', 'Debe existir al menos un super administrador activo.');
        }

        $user->fill([
            'name' => $validated['name'],
            'username' => $validated['username'],
            'email' => $validated['email'],
            'role' => $validated['role'],
        ]);
        $user->save();

        $user->syncModulosExtra(
            array_map('intval', $validated['modulos_extra'] ?? []),
            $validated['role'],
        );

        return redirect()
            ->route('gestion.usuarios.index')
            ->with('status', 'Usuario actualizado: '.$user->username.'.');
    }

    /**
     * @return array{
     *     del_rol: \Illuminate\Database\Eloquent\Collection<int, Modulo>,
     *     operativos: \Illuminate\Database\Eloquent\Collection<int, Modulo>,
     *     extra_ids: list<int>
     * }
     */
    private function contextoModulosEdicion(User $user, string $role): array
    {
        $delRol = $user->modulosDelRol($role);

        $operativos = Modulo::query()
            ->where('activo', true)
            ->where('requires_manage_users', false)
            ->whereNotIn('clave', Modulo::CLAVES_NO_EXTRA)
            ->orderBy('orden')
            ->orderBy('nombre')
            ->get();

        $extraIds = $user->modulosExtra()
            ->pluck('modulos.id')
            ->map(static fn ($id): int => (int) $id)
            ->values()
            ->all();

        return [
            'del_rol' => $delRol,
            'operativos' => $operativos,
            'extra_ids' => $extraIds,
        ];
    }

    /**
     * Mapa rol → ids de módulo (para actualizar la UI al cambiar el select).
     *
     * @return array<string, list<int>>
     */
    private function matrizModulosPorRolParaUi(): array
    {
        $out = [];
        /** @var array<string, list<string>> $roles */
        $roles = config('modulos_por_rol.roles', []);
        $modulos = Modulo::query()
            ->where('activo', true)
            ->get(['id', 'clave']);

        foreach (array_keys(config('modulos_por_rol.asignables', [])) as $role) {
            $claves = $roles[$role] ?? [];
            if (! is_array($claves)) {
                $claves = [];
            }
            $out[$role] = $modulos
                ->filter(static fn (Modulo $m): bool => in_array($m->clave, $claves, true))
                ->pluck('id')
                ->map(static fn ($id): int => (int) $id)
                ->values()
                ->all();
        }

        return $out;
    }

    public function resetPassword(Request $request, User $user): RedirectResponse
    {
        $username = Str::lower(trim((string) $user->username));
        if ($username === '') {
            return redirect()
                ->route('gestion.usuarios.edit', $user)
                ->with('gestion_error', 'El usuario no tiene nombre de usuario; no se puede restablecer la clave.');
        }

        $user->password = $username;
        $user->must_change_password = true;
        $user->save();

        return redirect()
            ->route('gestion.usuarios.edit', $user)
            ->with(
                'status',
                'Contraseña restablecida. Temporal: el mismo nombre de usuario ('.$username.'). Al ingresar deberá definir una nueva.'
            );
    }

    /**
     * Reglas para el campo username: acepta usuario clásico (a-z, 0-9, ., _, -)
     * o un correo electrónico válido (en minúsculas).
     *
     * @return list<mixed>
     */
    public static function reglasValidacionUsername(?int $ignoreUserId = null): array
    {
        $unique = Rule::unique('users', 'username');
        if ($ignoreUserId !== null) {
            $unique = $unique->ignore($ignoreUserId);
        }

        return [
            'required',
            'string',
            'max:191',
            static function (string $attribute, mixed $value, \Closure $fail): void {
                $val = (string) $value;
                if (str_contains($val, '@')) {
                    if (preg_match('/\s/', $val) || filter_var($val, FILTER_VALIDATE_EMAIL) === false) {
                        $fail('Si usa un correo como usuario, debe ser un correo electrónico válido.');
                    }

                    return;
                }

                if (! preg_match('/^[a-z0-9._-]+$/', $val)) {
                    $fail('El usuario solo puede tener letras minúsculas, números, punto, guion y guion bajo, o ser un correo electrónico válido.');
                }
            },
            $unique,
        ];
    }

    /** Convierte "Juan Carreño" → "juan.carreno" (login). */
    public static function usernameDesdeNombre(string $name): string
    {
        $ascii = Str::ascii(trim($name));
        $slug = Str::lower($ascii);
        $slug = preg_replace('/[^a-z0-9]+/', '.', $slug) ?? '';
        $slug = trim($slug, '.');
        $slug = preg_replace('/\.{2,}/', '.', $slug) ?? $slug;

        if ($slug === '') {
            $slug = 'usuario';
        }

        return substr($slug, 0, 180);
    }

    public static function asegurarUsernameUnico(string $base, ?int $exceptUserId = null): string
    {
        return self::asegurarUsernameUnicoExcepto($base, $exceptUserId);
    }

    public static function asegurarUsernameUnicoExcepto(string $base, ?int $exceptUserId = null): string
    {
        $base = Str::lower(trim($base));
        $base = preg_replace('/[^a-z0-9._-]/', '', $base) ?? '';
        $base = trim($base, '.-_');
        if ($base === '') {
            $base = 'usuario';
        }
        $base = substr($base, 0, 180);

        $candidato = $base;
        $n = 2;
        while (
            User::query()
                ->where('username', $candidato)
                ->when($exceptUserId !== null, static fn ($q) => $q->where('id', '!=', $exceptUserId))
                ->exists()
        ) {
            $sufijo = (string) $n;
            $candidato = substr($base, 0, max(1, 191 - 1 - strlen($sufijo))).'.'.$sufijo;
            $n++;
            if ($n > 9999) {
                $candidato = $base.'.'.Str::lower(Str::random(4));
                break;
            }
        }

        return $candidato;
    }

    public function inactivar(Request $request, User $user): RedirectResponse
    {
        $actor = $request->user();
        if ($user->is($actor)) {
            return $this->gestionError('No puede inactivar su propia cuenta.');
        }

        if ($user->isSoleActiveSuperAdmin()) {
            return $this->gestionError('Debe existir al menos un super administrador activo.');
        }

        if (! $user->is_active) {
            return redirect()->route('gestion.usuarios.index')->with('status', 'El usuario ya estaba inactivo.');
        }

        $user->is_active = false;
        $user->save();

        return redirect()
            ->route('gestion.usuarios.index')
            ->with('status', 'Usuario inactivado. Ya no podrá iniciar sesión.');
    }

    public function activar(Request $request, User $user): RedirectResponse
    {
        if ($user->is_active) {
            return redirect()->route('gestion.usuarios.index')->with('status', 'El usuario ya estaba activo.');
        }

        $user->is_active = true;
        $user->save();

        return redirect()
            ->route('gestion.usuarios.index')
            ->with('status', 'Usuario reactivado. Ya puede iniciar sesión.');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            return $this->gestionError('No puede eliminar su propia cuenta.');
        }

        if ($user->isSoleSuperAdmin()) {
            return $this->gestionError('No se puede eliminar el único super administrador del sistema.');
        }

        $user->delete();

        return redirect()
            ->route('gestion.usuarios.index')
            ->with('status', 'Usuario eliminado de forma permanente.');
    }

    private function gestionError(string $message): RedirectResponse
    {
        return redirect()->route('gestion.usuarios.index')->with('gestion_error', $message);
    }
}
