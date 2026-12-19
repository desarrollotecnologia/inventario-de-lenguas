<?php

namespace App\Http\Controllers;

use App\Models\Modulo;
use App\Models\ModuloAcceso;
use App\Models\User;
use App\Services\ModulosMatrizSynchronizer;
use App\Support\FechaHoraLocalUi;
use App\Support\ObservatorioActividad;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ObservatorioController extends Controller
{
    public function __invoke(Request $request): View
    {
        $periodo = $request->string('periodo')->toString();
        if (! in_array($periodo, ['hoy', '7d', 'mes'], true)) {
            $periodo = 'hoy';
        }

        $tz = FechaHoraLocalUi::timezoneOperacion();
        $ahora = Carbon::now($tz);
        [$inicio, $fin, $periodoEtiqueta] = $this->rangoPeriodo($periodo, $ahora);
        // created_at se guarda sin zona, con el reloj de APP_TIMEZONE (UTC en el server 205;
        // puede ser America/Bogota en un equipo de pruebas). El rango se arma en la zona de
        // operación (Bogotá) y se convierte a la zona de la app para consultar sin cortar
        // la tarde (después de las 19:00 en el server).
        $tzDb = (string) config('app.timezone', 'UTC');
        $inicio = $inicio->copy()->timezone($tzDb);
        $fin = $fin->copy()->timezone($tzDb);

        $filtroModulo = substr($request->string('modulo')->trim()->toString(), 0, 64);
        $filtroUsuario = max(0, (int) $request->query('usuario', 0));
        $filtroRol = substr($request->string('rol')->trim()->toString(), 0, 32);
        $rolesAsignables = $this->rolesAsignables();
        if ($filtroRol !== '' && ! array_key_exists($filtroRol, $rolesAsignables) && ! in_array($filtroRol, ['operador', 'user'], true)) {
            $filtroRol = '';
        }
        $verRefrescos = $request->boolean('refrescos');

        $nombresModulo = $this->mapaNombresModulo();
        $conectados = ObservatorioActividad::conectados($nombresModulo, $tz);
        $enLineaAhora = count(array_filter($conectados, static fn (array $c): bool => $c['estado'] === 'en_linea'));
        $sesionesAbiertas = count($conectados);

        $baseTodos = $this->consultaPeriodo($inicio, $fin, $filtroUsuario, $filtroRol);
        $base = ObservatorioActividad::soloVisitas(clone $baseTodos);

        $totalEntradas = (clone $base)->count();
        $totalRefrescos = (clone $baseTodos)->count() - $totalEntradas;
        $usuariosDistintos = (int) (clone $base)->selectRaw('COUNT(DISTINCT user_id) as c')->value('c');
        $modulosTocados = (int) (clone $base)->selectRaw('COUNT(DISTINCT modulo_clave) as c')->value('c');

        $recientesDesde = $ahora->copy()->subMinutes(30)->timezone($tzDb);
        $activosRecientes = (int) ObservatorioActividad::soloVisitas(
            $this->consultaPeriodo($recientesDesde, $ahora->copy()->timezone($tzDb), $filtroUsuario, $filtroRol)
        )
            ->selectRaw('COUNT(DISTINCT user_id) as c')
            ->value('c');

        $topModulo = (clone $base)
            ->select('modulo_clave', DB::raw('COUNT(*) as total'))
            ->groupBy('modulo_clave')
            ->orderByDesc('total')
            ->orderBy('modulo_clave')
            ->first();

        $heatmap = (clone $base)
            ->select('modulo_clave', DB::raw('COUNT(*) as total'))
            ->groupBy('modulo_clave')
            ->orderByDesc('total')
            ->orderBy('modulo_clave')
            ->get()
            ->map(function ($row) use ($nombresModulo): array {
                $clave = (string) $row->modulo_clave;

                return [
                    'clave' => $clave,
                    'nombre' => $nombresModulo[$clave] ?? $clave,
                    'total' => (int) $row->total,
                ];
            })
            ->values()
            ->all();

        $maxHeat = max(1, collect($heatmap)->max('total') ?: 1);

        $feedQuery = ($verRefrescos ? clone $baseTodos : clone $base)
            ->with('user:id,name,username,role')
            ->when($filtroModulo !== '', fn ($q) => $q->where('modulo_clave', $filtroModulo))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(40);

        $feed = $feedQuery->get()->map(function (ModuloAcceso $a) use ($nombresModulo, $tz): array {
            $clave = (string) $a->modulo_clave;
            $rol = $a->role ?: ($a->user?->role ?: '');

            return [
                'id' => $a->id,
                'user_id' => (int) $a->user_id,
                'usuario' => $a->user?->name ?: ($a->user?->username ?: 'Usuario #'.$a->user_id),
                'username' => $a->user?->username,
                'role' => $rol !== '' ? $rol : '—',
                'role_label' => ObservatorioActividad::etiquetaRol($rol),
                'modulo_clave' => $clave,
                'modulo' => $nombresModulo[$clave] ?? $clave,
                'ruta' => $a->ruta,
                'ip' => (string) ($a->ip ?? ''),
                'es_refresco' => ObservatorioActividad::esRefrescoAutomatico($a->ruta),
                'hora' => $a->created_at?->timezone($tz)->format('d/m H:i:s') ?? '—',
                'fecha_key' => $a->created_at?->timezone($tz)->format('Y-m-d') ?? '',
            ];
        });

        $topUsuarios = (clone $base)
            ->select('user_id', DB::raw('COUNT(*) as total'))
            ->groupBy('user_id')
            ->orderByDesc('total')
            ->limit(8)
            ->get();

        $userIds = $topUsuarios->pluck('user_id')->all();
        $users = User::query()
            ->whereIn('id', $userIds)
            ->get(['id', 'name', 'username', 'role'])
            ->keyBy('id');

        $ranking = $topUsuarios->map(function ($row) use ($users): array {
            $u = $users->get((int) $row->user_id);

            return [
                'user_id' => (int) $row->user_id,
                'nombre' => $u?->name ?: ($u?->username ?: 'Usuario #'.$row->user_id),
                'username' => $u?->username,
                'role_label' => ObservatorioActividad::etiquetaRol($u?->role ?: ''),
                'total' => (int) $row->total,
            ];
        })->values()->all();

        $maxRank = max(1, collect($ranking)->max('total') ?: 1);

        $serieTemporal = $this->serieTemporalUsabilidad(
            $periodo,
            $inicio,
            $fin,
            $tz,
            $filtroModulo !== '' ? $filtroModulo : null,
            $filtroUsuario,
            $filtroRol,
        );
        $maxSerieEntradas = max(1, collect($serieTemporal)->max('entradas') ?: 1);
        $maxSerieUsuarios = max(1, collect($serieTemporal)->max('usuarios') ?: 1);
        $pico = collect($serieTemporal)->sortByDesc('entradas')->first();

        $usuariosFiltro = $this->usuariosParaFiltro($inicio, $fin, $conectados, $filtroUsuario);
        $ficha = $filtroUsuario > 0
            ? ObservatorioActividad::fichaUsuario($filtroUsuario, $nombresModulo, $tz, $tzDb)
            : null;

        return view('observatorio', [
            'periodo' => $periodo,
            'periodoEtiqueta' => $periodoEtiqueta,
            'filtroModulo' => $filtroModulo,
            'filtroUsuario' => $filtroUsuario,
            'filtroRol' => $filtroRol,
            'verRefrescos' => $verRefrescos,
            'rolesAsignables' => $rolesAsignables,
            'usuariosFiltro' => $usuariosFiltro,
            'conectados' => $conectados,
            'enLineaAhora' => $enLineaAhora,
            'sesionesAbiertas' => $sesionesAbiertas,
            'activosRecientes' => $activosRecientes,
            'modulosTocados' => $modulosTocados,
            'usuariosDistintos' => $usuariosDistintos,
            'totalEntradas' => $totalEntradas,
            'totalRefrescos' => max(0, $totalRefrescos),
            'topModuloNombre' => $topModulo
                ? ($nombresModulo[(string) $topModulo->modulo_clave] ?? (string) $topModulo->modulo_clave)
                : '—',
            'topModuloTotal' => $topModulo ? (int) $topModulo->total : 0,
            'heatmap' => $heatmap,
            'maxHeat' => $maxHeat,
            'feed' => $feed,
            'ranking' => $ranking,
            'maxRank' => $maxRank,
            'nombresModulo' => $nombresModulo,
            'serieTemporal' => $serieTemporal,
            'maxSerieEntradas' => $maxSerieEntradas,
            'maxSerieUsuarios' => $maxSerieUsuarios,
            'serieGranularidad' => $periodo === 'hoy' ? 'hora' : 'dia',
            'picoEtiqueta' => is_array($pico) ? (string) ($pico['etiqueta'] ?? '—') : '—',
            'picoEntradas' => is_array($pico) ? (int) ($pico['entradas'] ?? 0) : 0,
            'ficha' => $ficha,
            'conectadosUrl' => route('observatorio.conectados'),
        ]);
    }

    public function conectados(): JsonResponse
    {
        $tz = FechaHoraLocalUi::timezoneOperacion();
        $filas = ObservatorioActividad::conectados($this->mapaNombresModulo(), $tz);

        return response()->json([
            'en_linea' => count(array_filter($filas, static fn (array $c): bool => $c['estado'] === 'en_linea')),
            'sesiones_abiertas' => count($filas),
            'actualizado' => Carbon::now($tz)->format('H:i:s'),
            'usuarios' => $filas,
        ]);
    }

    /**
     * @return Builder<ModuloAcceso>
     */
    private function consultaPeriodo(Carbon $inicio, Carbon $fin, int $filtroUsuario, string $filtroRol): Builder
    {
        return ModuloAcceso::query()
            ->where('created_at', '>=', $inicio)
            ->where('created_at', '<=', $fin)
            ->when($filtroUsuario > 0, fn ($q) => $q->where('user_id', $filtroUsuario))
            ->when($filtroRol !== '', function ($q) use ($filtroRol): void {
                $q->where(function ($w) use ($filtroRol): void {
                    $w->where('role', $filtroRol)
                        ->orWhereHas('user', fn ($u) => $u->where('role', $filtroRol));
                });
            });
    }

    /**
     * Serie de usabilidad en el tiempo: hoy = por hora; 7d/mes = por día.
     *
     * @return list<array{clave: string, etiqueta: string, entradas: int, usuarios: int}>
     */
    private function serieTemporalUsabilidad(
        string $periodo,
        Carbon $inicio,
        Carbon $fin,
        string $tz,
        ?string $filtroModulo,
        int $filtroUsuario,
        string $filtroRol,
    ): array {
        $accesos = ObservatorioActividad::soloVisitas(
            $this->consultaPeriodo($inicio, $fin, $filtroUsuario, $filtroRol)
        )
            ->when($filtroModulo !== null && $filtroModulo !== '', fn ($q) => $q->where('modulo_clave', $filtroModulo))
            ->get(['created_at', 'user_id']);

        if ($periodo === 'hoy') {
            /** @var array<string, array{clave: string, etiqueta: string, entradas: int, users: array<int, true>}> $buckets */
            $buckets = [];
            for ($h = 0; $h < 24; $h++) {
                $clave = sprintf('%02d', $h);
                $buckets[$clave] = [
                    'clave' => $clave,
                    'etiqueta' => $clave.'h',
                    'entradas' => 0,
                    'users' => [],
                ];
            }

            foreach ($accesos as $acceso) {
                if ($acceso->created_at === null) {
                    continue;
                }
                $clave = $acceso->created_at->timezone($tz)->format('H');
                if (! isset($buckets[$clave])) {
                    continue;
                }
                $buckets[$clave]['entradas']++;
                $buckets[$clave]['users'][(int) $acceso->user_id] = true;
            }

            return array_values(array_map(static function (array $b): array {
                return [
                    'clave' => $b['clave'],
                    'etiqueta' => $b['etiqueta'],
                    'entradas' => $b['entradas'],
                    'usuarios' => count($b['users']),
                ];
            }, $buckets));
        }

        /** @var array<string, array{clave: string, etiqueta: string, entradas: int, users: array<int, true>}> $buckets */
        $buckets = [];
        $cursor = $inicio->copy()->timezone($tz)->startOfDay();
        $finDia = $fin->copy()->timezone($tz)->startOfDay();
        while ($cursor->lte($finDia)) {
            $clave = $cursor->format('Y-m-d');
            $buckets[$clave] = [
                'clave' => $clave,
                'etiqueta' => $cursor->copy()->locale('es')->translatedFormat('D d'),
                'entradas' => 0,
                'users' => [],
            ];
            $cursor->addDay();
        }

        foreach ($accesos as $acceso) {
            if ($acceso->created_at === null) {
                continue;
            }
            $clave = $acceso->created_at->timezone($tz)->format('Y-m-d');
            if (! isset($buckets[$clave])) {
                continue;
            }
            $buckets[$clave]['entradas']++;
            $buckets[$clave]['users'][(int) $acceso->user_id] = true;
        }

        return array_values(array_map(static function (array $b): array {
            return [
                'clave' => $b['clave'],
                'etiqueta' => $b['etiqueta'],
                'entradas' => $b['entradas'],
                'usuarios' => count($b['users']),
            ];
        }, $buckets));
    }

    /**
     * @return array{0: Carbon, 1: Carbon, 2: string}
     */
    private function rangoPeriodo(string $periodo, Carbon $ahora): array
    {
        return match ($periodo) {
            '7d' => [
                $ahora->copy()->subDays(6)->startOfDay(),
                $ahora->copy()->endOfDay(),
                'Últimos 7 días',
            ],
            'mes' => [
                $ahora->copy()->startOfMonth()->startOfDay(),
                $ahora->copy()->endOfMonth()->endOfDay(),
                $ahora->copy()->locale('es')->translatedFormat('F Y'),
            ],
            default => [
                $ahora->copy()->startOfDay(),
                $ahora->copy()->endOfDay(),
                'Hoy · '.$ahora->format('d/m/Y'),
            ],
        };
    }

    /**
     * @return array<string, string>
     */
    private function mapaNombresModulo(): array
    {
        $fromDb = Modulo::query()->pluck('nombre', 'clave')->all();
        if ($fromDb !== []) {
            return array_map(static fn ($n): string => (string) $n, $fromDb);
        }

        $map = [];
        foreach (ModulosMatrizSynchronizer::definitions() as $def) {
            $map[$def['clave']] = $def['nombre'];
        }

        return $map;
    }

    /**
     * @return array<string, string>
     */
    private function rolesAsignables(): array
    {
        $asignables = config('modulos_por_rol.asignables');

        return is_array($asignables) ? $asignables : [];
    }

    /**
     * @param  list<array<string, mixed>>  $conectados
     * @return list<array{id: int, nombre: string}>
     */
    private function usuariosParaFiltro(Carbon $inicio, Carbon $fin, array $conectados, int $filtroUsuario): array
    {
        $ids = ModuloAcceso::query()
            ->where('created_at', '>=', $inicio)
            ->where('created_at', '<=', $fin)
            ->distinct()
            ->pluck('user_id')
            ->map(static fn ($id): int => (int) $id)
            ->all();

        foreach ($conectados as $fila) {
            $ids[] = (int) $fila['user_id'];
        }
        if ($filtroUsuario > 0) {
            $ids[] = $filtroUsuario;
        }
        $ids = array_values(array_unique(array_filter($ids)));
        if ($ids === []) {
            return [];
        }

        return User::query()
            ->whereIn('id', $ids)
            ->orderBy('name')
            ->get(['id', 'name', 'username'])
            ->map(static function (User $u): array {
                return [
                    'id' => (int) $u->id,
                    'nombre' => $u->name ?: ($u->username ?: 'Usuario #'.$u->id),
                ];
            })
            ->values()
            ->all();
    }
}
