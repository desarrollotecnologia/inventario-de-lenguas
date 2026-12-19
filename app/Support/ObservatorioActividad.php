<?php

namespace App\Support;

use App\Models\ModuloAcceso;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Presencia en vivo y visitas reales del Observatorio.
 * Los refrescos automáticos (avisos, *-estado, sugerencias) no cuentan como visita.
 */
class ObservatorioActividad
{
    public const EN_LINEA_SEGUNDOS = 300;

    /** @param  Builder<ModuloAcceso>  $query */
    public static function soloVisitas(Builder $query): Builder
    {
        return $query->where(function (Builder $q): void {
            $q->whereNull('ruta')
                ->orWhere(function (Builder $w): void {
                    $w->where('ruta', 'not like', '%/avisos')
                        ->where('ruta', 'not like', '%-estado')
                        ->where('ruta', 'not like', '%/sugerencias%')
                        ->where('ruta', 'not like', '%/conectados');
                });
        });
    }

    public static function esRefrescoAutomatico(?string $ruta): bool
    {
        $ruta = strtolower(trim((string) $ruta));
        if ($ruta === '') {
            return false;
        }

        return str_ends_with($ruta, '/avisos')
            || str_ends_with($ruta, '-estado')
            || str_contains($ruta, '/sugerencias')
            || str_ends_with($ruta, '/conectados');
    }

    /**
     * Usuarios con sesión todavía válida.
     *
     * @param  array<string, string>  $nombresModulo
     * @return list<array<string, mixed>>
     */
    public static function conectados(array $nombresModulo, string $tz): array
    {
        $ahora = time();
        $vidaSesion = max(1, (int) config('session.lifetime', 120)) * 60;
        $corteSesion = $ahora - $vidaSesion;

        $sesiones = DB::table('sessions')
            ->whereNotNull('user_id')
            ->where('last_activity', '>=', $corteSesion)
            ->orderByDesc('last_activity')
            ->get(['user_id', 'ip_address', 'user_agent', 'last_activity']);

        if ($sesiones->isEmpty()) {
            return [];
        }

        /** @var array<int, array{user_id: int, last_activity: int, ips: array<string, true>, agentes: array<string, true>, sesiones: int}> $porUsuario */
        $porUsuario = [];
        foreach ($sesiones as $sesion) {
            $userId = (int) $sesion->user_id;
            if ($userId <= 0) {
                continue;
            }
            if (! isset($porUsuario[$userId])) {
                $porUsuario[$userId] = [
                    'user_id' => $userId,
                    'last_activity' => (int) $sesion->last_activity,
                    'ips' => [],
                    'agentes' => [],
                    'sesiones' => 0,
                ];
            }
            $porUsuario[$userId]['sesiones']++;
            $porUsuario[$userId]['last_activity'] = max(
                $porUsuario[$userId]['last_activity'],
                (int) $sesion->last_activity
            );
            $ip = trim((string) ($sesion->ip_address ?? ''));
            if ($ip !== '') {
                $porUsuario[$userId]['ips'][$ip] = true;
            }
            $agente = self::resumenAgente((string) ($sesion->user_agent ?? ''));
            if ($agente !== '—') {
                $porUsuario[$userId]['agentes'][$agente] = true;
            }
        }

        $userIds = array_keys($porUsuario);
        $users = User::query()
            ->whereIn('id', $userIds)
            ->get(['id', 'name', 'username', 'role', 'is_active'])
            ->keyBy('id');

        $ultimos = self::ultimosAccesos($userIds);

        $filas = [];
        foreach ($porUsuario as $userId => $info) {
            $user = $users->get($userId);
            if ($user === null) {
                continue;
            }
            $ultimo = $ultimos[$userId] ?? null;
            $hace = max(0, $ahora - (int) $info['last_activity']);
            $enLinea = $hace <= self::EN_LINEA_SEGUNDOS;
            $clave = (string) ($ultimo['modulo_clave'] ?? '');

            $filas[] = [
                'user_id' => $userId,
                'nombre' => $user->name ?: ($user->username ?: 'Usuario #'.$userId),
                'username' => (string) ($user->username ?? ''),
                'role' => (string) ($user->role ?? ''),
                'role_label' => self::etiquetaRol((string) ($user->role ?? '')),
                'estado' => $enLinea ? 'en_linea' : 'inactivo',
                'estado_label' => $enLinea ? 'En línea' : 'Inactivo',
                'modulo_clave' => $clave,
                'modulo' => $clave !== '' ? ($nombresModulo[$clave] ?? $clave) : '—',
                'ruta' => (string) ($ultimo['ruta'] ?? ''),
                'ip' => implode(', ', array_keys($info['ips'])) ?: '—',
                'equipo' => implode(', ', array_keys($info['agentes'])) ?: '—',
                'sesiones' => (int) $info['sesiones'],
                'hace' => self::haceTexto($hace),
                'ultima_actividad' => Carbon::createFromTimestamp((int) $info['last_activity'], $tz)->format('H:i:s'),
                'ultima_actividad_ts' => (int) $info['last_activity'],
            ];
        }

        usort($filas, static function (array $a, array $b): int {
            if ($a['estado'] !== $b['estado']) {
                return $a['estado'] === 'en_linea' ? -1 : 1;
            }

            return $b['ultima_actividad_ts'] <=> $a['ultima_actividad_ts'];
        });

        return $filas;
    }

    /**
     * @param  array<string, string>  $nombresModulo
     * @return array<string, mixed>|null
     */
    public static function fichaUsuario(int $userId, array $nombresModulo, string $tz, string $tzDb): ?array
    {
        $user = User::query()->find($userId, ['id', 'name', 'username', 'role', 'is_active']);
        if ($user === null) {
            return null;
        }

        $ahora = Carbon::now($tz);
        $inicio = $ahora->copy()->startOfDay()->timezone($tzDb);
        $fin = $ahora->copy()->endOfDay()->timezone($tzDb);

        $hoy = ModuloAcceso::query()
            ->where('user_id', $userId)
            ->where('created_at', '>=', $inicio)
            ->where('created_at', '<=', $fin);

        $totalHoy = (clone $hoy)->count();
        $visitasHoy = self::soloVisitas(clone $hoy);
        $visitasCount = (clone $visitasHoy)->count();

        $modulos = (clone $visitasHoy)
            ->select('modulo_clave', DB::raw('COUNT(*) as total'))
            ->groupBy('modulo_clave')
            ->orderByDesc('total')
            ->orderBy('modulo_clave')
            ->get()
            ->map(static function ($row) use ($nombresModulo): array {
                $clave = (string) $row->modulo_clave;

                return [
                    'clave' => $clave,
                    'nombre' => $nombresModulo[$clave] ?? $clave,
                    'total' => (int) $row->total,
                ];
            })
            ->values()
            ->all();

        $primera = (clone $visitasHoy)->orderBy('created_at')->orderBy('id')->first();
        $ultima = (clone $visitasHoy)->orderByDesc('created_at')->orderByDesc('id')->first();

        $recorrido = (clone $visitasHoy)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(40)
            ->get()
            ->map(static function (ModuloAcceso $a) use ($nombresModulo, $tz): array {
                $clave = (string) $a->modulo_clave;

                return [
                    'modulo' => $nombresModulo[$clave] ?? $clave,
                    'ruta' => (string) ($a->ruta ?? ''),
                    'ip' => (string) ($a->ip ?? ''),
                    'hora' => $a->created_at?->timezone($tz)->format('H:i:s') ?? '—',
                ];
            })
            ->values()
            ->all();

        return [
            'user_id' => (int) $user->id,
            'nombre' => $user->name ?: ($user->username ?: 'Usuario #'.$user->id),
            'username' => (string) ($user->username ?? ''),
            'role_label' => self::etiquetaRol((string) ($user->role ?? '')),
            'activo' => (bool) $user->is_active,
            'visitas_hoy' => $visitasCount,
            'refrescos_hoy' => max(0, $totalHoy - $visitasCount),
            'primera_visita' => $primera?->created_at?->timezone($tz)->format('H:i:s') ?? '—',
            'ultima_visita' => $ultima?->created_at?->timezone($tz)->format('H:i:s') ?? '—',
            'modulos' => $modulos,
            'recorrido' => $recorrido,
        ];
    }

    public static function etiquetaRol(string $role): string
    {
        if ($role === '') {
            return '—';
        }

        $asignables = config('modulos_por_rol.asignables');
        if (is_array($asignables) && isset($asignables[$role])) {
            return (string) $asignables[$role];
        }

        return $role;
    }

    /**
     * @param  list<int>  $userIds
     * @return array<int, array{modulo_clave: string, ruta: string}>
     */
    private static function ultimosAccesos(array $userIds): array
    {
        if ($userIds === []) {
            return [];
        }

        $ultimosIds = ModuloAcceso::query()
            ->selectRaw('MAX(id) as id')
            ->whereIn('user_id', $userIds)
            ->groupBy('user_id')
            ->pluck('id');

        if ($ultimosIds->isEmpty()) {
            return [];
        }

        $rows = ModuloAcceso::query()
            ->whereIn('id', $ultimosIds)
            ->get(['user_id', 'modulo_clave', 'ruta']);

        $out = [];
        foreach ($rows as $row) {
            $out[(int) $row->user_id] = [
                'modulo_clave' => (string) $row->modulo_clave,
                'ruta' => (string) ($row->ruta ?? ''),
            ];
        }

        return $out;
    }

    private static function haceTexto(int $segundos): string
    {
        if ($segundos < 60) {
            return 'hace '.$segundos.' s';
        }
        if ($segundos < 3600) {
            return 'hace '.intdiv($segundos, 60).' min';
        }

        return 'hace '.intdiv($segundos, 3600).' h';
    }

    private static function resumenAgente(string $ua): string
    {
        $ua = trim($ua);
        if ($ua === '') {
            return '—';
        }

        $navegador = 'Navegador';
        if (str_contains($ua, 'Edg/')) {
            $navegador = 'Edge';
        } elseif (str_contains($ua, 'Chrome/')) {
            $navegador = 'Chrome';
        } elseif (str_contains($ua, 'Firefox/')) {
            $navegador = 'Firefox';
        } elseif (str_contains($ua, 'Safari/')) {
            $navegador = 'Safari';
        }

        $equipo = 'Equipo';
        if (str_contains($ua, 'Windows')) {
            $equipo = 'Windows';
        } elseif (str_contains($ua, 'Android')) {
            $equipo = 'Android';
        } elseif (str_contains($ua, 'iPhone') || str_contains($ua, 'iPad')) {
            $equipo = 'iPhone/iPad';
        } elseif (str_contains($ua, 'Mac OS')) {
            $equipo = 'Mac';
        }

        return $navegador.' · '.$equipo;
    }
}
