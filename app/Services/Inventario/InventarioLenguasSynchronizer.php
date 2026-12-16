<?php

namespace App\Services\Inventario;

use App\Models\IngresoLenguaLocal;
use App\Services\IngresosLenguas\IngresosLenguasConsultaSirt;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Alimenta la réplica local (ingreso_lenguas_locales) desde SIRT/Colbeef.
 *
 * Usado por:
 * - POST inventario.lenguas.importar_hoy (polling de la vista)
 * - php artisan inventario:sync-lenguas (CLI / scheduler)
 *
 * Sin rango explícito importa desde (hoy − INVENTARIO_LENGUAS_SYNC_DIAS_ATRAS)
 * hasta el día de operación (default: desde ayer).
 *
 * Además, tras el pase por fechas, refresca el destino de TODO el stock local
 * disponible (sin despachar, destino_local=false) leyendo la última asignación
 * en SIRT (parte_producto_empresa → incluye programación / MxM, / CxC, etc.).
 *
 * Guarda meta de la última sync en caché (hit_limit, watermark de ids) para
 * alertas en UI y pases incrementales / catch-up cuando se alcanza el tope
 * INGRESOS_LENGUAS_CONSULTA_LIMIT.
 *
 * Relación con Ingresos: misma consulta SIRT; Ingresos no escribe en local.
 * Documentación operativa: docs/sincronizacion-inventario.md
 */
class InventarioLenguasSynchronizer
{
    /** Clave de caché con last_sync_at, hit_limit, max/min insensibilizacion_id, etc. */
    public const CACHE_META_KEY = 'inventario_lenguas.sync.meta';

    public function __construct(
        protected IngresosLenguasConsultaSirt $consultaSirt,
        protected InventarioBaseline $baseline,
        protected DestinoCambioRegistrar $destinoCambioRegistrar,
    ) {}

    /**
     * @param  array{id_producto?: string, propietario?: string}  $filters
     * @return array{
     *     success: bool,
     *     message: string,
     *     importados: int,
     *     hit_limit: bool,
     *     limite: int,
     *     max_insensibilizacion_id: int|null,
     *     min_insensibilizacion_id: int|null
     * }
     */
    public function sync(
        ?string $fechaDesde = null,
        ?string $fechaHasta = null,
        array $filters = [],
        ?int $userId = null,
        bool $incrementalCatchUp = true,
    ): array {
        if (! $this->consultaSirt->externalPostgresEnabled()) {
            return $this->fail('Configure la conexión SIRT/Colbeef en .env para importar.');
        }

        $connection = (string) config('ingresos_lenguas.connection');
        if ($connection === '') {
            return $this->fail('Conexión no configurada (ingresos_lenguas.connection).');
        }

        $hoy = $this->consultaSirt->fechaHoyOperacion();
        $fechaDesdeTrim = trim((string) ($fechaDesde ?? ''));
        $fechaHastaTrim = trim((string) ($fechaHasta ?? ''));

        // Sin rango explícito: ventana configurable (default desde ayer hasta hoy).
        if ($fechaDesdeTrim === '' && $fechaHastaTrim === '') {
            $diasAtras = max(0, (int) config('ingresos_lenguas.inventario_sync_dias_atras', 1));
            $fechaHastaTrim = $hoy;
            try {
                $tz = trim((string) config('ingresos_lenguas.fecha_operacion_timezone', '')) ?: null;
                $fechaDesdeTrim = Carbon::parse($hoy, $tz)->subDays($diasAtras)->toDateString();
            } catch (Throwable $e) {
                report($e);
                $fechaDesdeTrim = Carbon::parse($hoy)->subDays($diasAtras)->toDateString();
            }
        }

        if ($fechaDesdeTrim !== '' && $fechaHastaTrim === '') {
            $fechaHastaTrim = $fechaDesdeTrim;
        }
        if ($fechaHastaTrim !== '' && $fechaDesdeTrim === '') {
            $fechaDesdeTrim = $fechaHastaTrim;
        }

        $useRangoTurno = false;
        if ($fechaDesdeTrim !== '' && $fechaHastaTrim !== '') {
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaDesdeTrim) === 1
                && preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaHastaTrim) === 1
                && $fechaDesdeTrim <= $fechaHastaTrim) {
                $useRangoTurno = true;
            }
        }

        // Con ventana por defecto ya no usamos “solo hoy” (primeraCarga).
        $primeraCarga = false;
        $fechaSqlDesde = $useRangoTurno ? $fechaDesdeTrim : $hoy;
        $fechaSqlHasta = $useRangoTurno ? $fechaHastaTrim : $hoy;
        $fechaTurnoFallback = $useRangoTurno ? $fechaHastaTrim : $hoy;

        $filterPayload = [
            'id_producto' => substr(trim((string) ($filters['id_producto'] ?? '')), 0, 80),
            'propietario' => substr(trim((string) ($filters['propietario'] ?? '')), 0, 200),
        ];

        $limiteConsulta = max(100, min(10000, (int) config('ingresos_lenguas.consulta_insensibilizacion_limit', 2000)));

        $passPrincipal = $this->ejecutarPass(
            $connection,
            $hoy,
            $primeraCarga,
            $fechaSqlDesde,
            $fechaSqlHasta,
            $filterPayload,
            $userId,
            $fechaTurnoFallback,
        );

        if (! $passPrincipal['success']) {
            return $passPrincipal;
        }

        $importados = $passPrincipal['importados'];
        $maxId = $passPrincipal['max_insensibilizacion_id'];
        $minId = $passPrincipal['min_insensibilizacion_id'];
        $hitLimit = $importados >= $limiteConsulta;

        // Si se alcanzó el tope, un pase ASC bajo el mínimo ayuda a recuperar lotes más antiguos en corridas sucesivas.
        if ($incrementalCatchUp && $hitLimit && $minId !== null && $minId > 1) {
            $passCatchUp = $this->ejecutarPass(
                $connection,
                $hoy,
                $primeraCarga,
                $fechaSqlDesde,
                $fechaSqlHasta,
                $filterPayload,
                $userId,
                $fechaTurnoFallback,
                null,
                $minId,
                true,
            );

            if ($passCatchUp['success']) {
                $importados += $passCatchUp['importados'];
                if ($passCatchUp['max_insensibilizacion_id'] !== null) {
                    $maxId = max($maxId ?? 0, $passCatchUp['max_insensibilizacion_id']);
                }
                if ($passCatchUp['min_insensibilizacion_id'] !== null) {
                    $minId = min($minId ?? PHP_INT_MAX, $passCatchUp['min_insensibilizacion_id']);
                }
                if ($passCatchUp['importados'] >= $limiteConsulta) {
                    $hitLimit = true;
                }
            }
        }

        // Pase incremental: solo ids nuevos por encima del watermark del mismo rango.
        $metaPrevia = $this->meta();
        $rangoKey = $useRangoTurno ? "{$fechaDesdeTrim}|{$fechaHastaTrim}" : "hoy:{$hoy}";
        $watermark = (int) ($metaPrevia['max_insensibilizacion_id'] ?? 0);
        if ($incrementalCatchUp && ($metaPrevia['rango_key'] ?? null) === $rangoKey && $watermark > 0) {
            $passInc = $this->ejecutarPass(
                $connection,
                $hoy,
                $primeraCarga,
                $fechaSqlDesde,
                $fechaSqlHasta,
                $filterPayload,
                $userId,
                $fechaTurnoFallback,
                $watermark,
                null,
                true,
            );
            if ($passInc['success'] && $passInc['importados'] > 0) {
                $importados += $passInc['importados'];
                if ($passInc['max_insensibilizacion_id'] !== null) {
                    $maxId = max($maxId ?? 0, $passInc['max_insensibilizacion_id']);
                }
            }
        }

        $msg = $useRangoTurno
            ? "Réplica actualizada desde SIRT ({$fechaDesdeTrim} → {$fechaHastaTrim})."
            : "Réplica actualizada desde SIRT (día {$hoy}).";
        if ($hitLimit) {
            $msg .= " Tope de consulta SIRT ({$limiteConsulta}): pueden faltar filas; suba INGRESOS_LENGUAS_CONSULTA_LIMIT o acote filtros.";
        }

        $destinosActualizados = 0;
        try {
            $destinosActualizados = $this->refrescarDestinosStockDisponible($connection);
            if ($destinosActualizados > 0) {
                $msg .= " Destinos actualizados en stock: {$destinosActualizados}.";
            }
        } catch (Throwable $e) {
            report($e);
            $msg .= ' (No se pudo refrescar destinos del stock disponible.)';
        }

        $planesFaenaActualizados = 0;
        try {
            $planesFaenaActualizados = $this->refrescarPlanesFaenaStockDisponible($connection);
            if ($planesFaenaActualizados > 0) {
                $msg .= " Planes de faena actualizados en stock: {$planesFaenaActualizados}.";
            }
        } catch (Throwable $e) {
            report($e);
            $msg .= ' (No se pudo refrescar planes de faena del stock disponible.)';
        }

        $programacionesActualizadas = 0;
        try {
            $programacionesActualizadas = $this->refrescarProgramacionStockDisponible($connection);
        } catch (Throwable $e) {
            report($e);
            $msg .= ' (No se pudo refrescar la programación del stock disponible.)';
        }

        $this->guardarMeta([
            'last_sync_at' => now()->toIso8601String(),
            'last_message' => $msg,
            'importados' => $importados,
            'hit_limit' => $hitLimit,
            'limite' => $limiteConsulta,
            'max_insensibilizacion_id' => $maxId,
            'min_insensibilizacion_id' => $minId,
            'rango_key' => $rangoKey,
            'destinos_actualizados' => $destinosActualizados,
            'planes_faena_actualizados' => $planesFaenaActualizados,
            'success' => true,
        ]);

        return [
            'success' => true,
            'message' => $msg,
            'importados' => $importados,
            'hit_limit' => $hitLimit,
            'limite' => $limiteConsulta,
            'max_insensibilizacion_id' => $maxId,
            'min_insensibilizacion_id' => $minId,
            'destinos_actualizados' => $destinosActualizados,
            'planes_faena_actualizados' => $planesFaenaActualizados,
        ];
    }

    /**
     * Relee en SIRT el destino vigente de lenguas locales aún disponibles
     * (sin despachar) que no tengan override manual (destino_local).
     * Así una reprogramación (p. ej. … / MxM) se refleja aunque el turno
     * de faena ya esté fuera de la ventana de sync por fechas.
     */
    public function refrescarDestinosStockDisponible(?string $connection = null): int
    {
        if (! (bool) config('ingresos_lenguas.inventario_refrescar_destinos_stock', true)) {
            return 0;
        }

        if (! $this->consultaSirt->externalPostgresEnabled()) {
            return 0;
        }

        $connection = trim((string) ($connection ?: config('ingresos_lenguas.connection')));
        if ($connection === '') {
            return 0;
        }

        $chunk = max(20, min(500, (int) config('ingresos_lenguas.inventario_refrescar_destinos_chunk', 150)));
        $actualizados = 0;

        IngresoLenguaLocal::query()
            ->sinDespachar()
            ->where(function ($q): void {
                $q->where('destino_local', false)->orWhereNull('destino_local');
            })
            ->orderBy('id')
            ->select(['id', 'id_producto', 'destino'])
            ->chunkById($chunk, function ($rows) use ($connection, &$actualizados): void {
                $ids = $rows
                    ->pluck('id_producto')
                    ->map(static fn ($v): string => trim((string) $v))
                    ->filter(static fn (string $v): bool => $v !== '')
                    ->unique()
                    ->values()
                    ->all();

                if ($ids === []) {
                    return;
                }

                $result = $this->consultaSirt->consultarDestinosPorIdProductos($connection, $ids);
                if ($result['exception'] instanceof Throwable) {
                    throw $result['exception'];
                }

                $map = $result['destinos'];
                foreach ($rows as $row) {
                    $pid = trim((string) $row->id_producto);
                    if ($pid === '' || ! array_key_exists($pid, $map)) {
                        continue;
                    }
                    $nuevo = $map[$pid];
                    $nuevoNorm = $nuevo !== null ? trim((string) $nuevo) : '';
                    $nuevoNorm = $nuevoNorm !== '' ? $nuevoNorm : null;
                    $actual = $row->destino !== null ? trim((string) $row->destino) : null;
                    $actual = $actual !== '' ? $actual : null;

                    if ($actual === $nuevoNorm) {
                        continue;
                    }

                    $row->destino = $nuevoNorm;
                    $row->save();
                    $this->destinoCambioRegistrar->registrar(
                        $row,
                        $actual,
                        $nuevoNorm,
                        DestinoCambioRegistrar::ORIGEN_SIRT,
                    );
                    $actualizados++;
                }
            });

        return $actualizados;
    }

    /**
     * Relee en SIRT la programación (sigla MxM/MxJ/JxV… y fecha de programación de despacho)
     * de todo el stock sin despachar. Solo escribe si cambió.
     */
    public function refrescarProgramacionStockDisponible(?string $connection = null): int
    {
        if (! $this->consultaSirt->externalPostgresEnabled()) {
            return 0;
        }

        $connection = trim((string) ($connection ?: config('ingresos_lenguas.connection')));
        if ($connection === '') {
            return 0;
        }

        $chunk = max(20, min(500, (int) config('ingresos_lenguas.inventario_refrescar_destinos_chunk', 150)));
        $actualizados = 0;

        IngresoLenguaLocal::query()
            ->sinDespachar()
            ->orderBy('id')
            ->select(['id', 'id_producto', 'programacion', 'fecha_programacion_despacho'])
            ->chunkById($chunk, function ($rows) use ($connection, &$actualizados): void {
                $ids = $rows
                    ->pluck('id_producto')
                    ->map(static fn ($v): string => trim((string) $v))
                    ->filter(static fn (string $v): bool => $v !== '')
                    ->unique()
                    ->values()
                    ->all();

                if ($ids === []) {
                    return;
                }

                $result = $this->consultaSirt->consultarProgramacionPorIdProductos($connection, $ids);
                if ($result['exception'] instanceof Throwable) {
                    throw $result['exception'];
                }

                $map = $result['programaciones'];
                foreach ($rows as $row) {
                    $pid = trim((string) $row->id_producto);
                    if ($pid === '' || ! array_key_exists($pid, $map)) {
                        continue;
                    }
                    $nuevaProg = $map[$pid]['programacion'];
                    $nuevaFecha = $map[$pid]['fecha_programacion_despacho'];
                    $actualProg = $row->programacion !== null && $row->programacion !== '' ? (string) $row->programacion : null;
                    $actualFecha = $row->fecha_programacion_despacho?->format('Y-m-d');

                    if ($actualProg === $nuevaProg && $actualFecha === $nuevaFecha) {
                        continue;
                    }

                    $row->programacion = $nuevaProg;
                    $row->fecha_programacion_despacho = $nuevaFecha;
                    $row->save();
                    $actualizados++;
                }
            });

        return $actualizados;
    }

    /**
     * Completa id_plan_faena en stock sin despachar cuando aún está vacío.
     */
    public function refrescarPlanesFaenaStockDisponible(?string $connection = null): int
    {
        if (! $this->consultaSirt->externalPostgresEnabled()) {
            return 0;
        }

        $connection = trim((string) ($connection ?: config('ingresos_lenguas.connection')));
        if ($connection === '') {
            return 0;
        }

        $chunk = max(20, min(500, (int) config('ingresos_lenguas.inventario_refrescar_destinos_chunk', 150)));
        $actualizados = 0;

        IngresoLenguaLocal::query()
            ->sinDespachar()
            ->whereNull('id_plan_faena')
            ->orderBy('id')
            ->select(['id', 'id_producto', 'id_plan_faena'])
            ->chunkById($chunk, function ($rows) use ($connection, &$actualizados): void {
                $ids = $rows
                    ->pluck('id_producto')
                    ->map(static fn ($v): string => trim((string) $v))
                    ->filter(static fn (string $v): bool => $v !== '')
                    ->unique()
                    ->values()
                    ->all();

                if ($ids === []) {
                    return;
                }

                $result = $this->consultaSirt->consultarPlanesFaenaPorIdProductos($connection, $ids);
                if ($result['exception'] instanceof Throwable) {
                    throw $result['exception'];
                }

                $map = $result['planes'];
                foreach ($rows as $row) {
                    $pid = trim((string) $row->id_producto);
                    if ($pid === '' || ! array_key_exists($pid, $map)) {
                        continue;
                    }
                    $nuevo = $map[$pid];
                    if ($nuevo === null || (int) $nuevo <= 0) {
                        continue;
                    }
                    if ((int) ($row->id_plan_faena ?? 0) === (int) $nuevo) {
                        continue;
                    }

                    $row->id_plan_faena = (int) $nuevo;
                    $row->save();
                    $actualizados++;
                }
            });

        return $actualizados;
    }

    /**
     * @return array{
     *     last_sync_at: ?string,
     *     last_message: ?string,
     *     importados: int,
     *     hit_limit: bool,
     *     limite: int|null,
     *     max_insensibilizacion_id: int|null,
     *     min_insensibilizacion_id: int|null,
     *     rango_key: ?string,
     *     success: bool|null
     * }
     */
    public function meta(): array
    {
        $raw = Cache::get(self::CACHE_META_KEY, []);
        if (! is_array($raw)) {
            $raw = [];
        }

        return [
            'last_sync_at' => isset($raw['last_sync_at']) ? (string) $raw['last_sync_at'] : null,
            'last_message' => isset($raw['last_message']) ? (string) $raw['last_message'] : null,
            'importados' => (int) ($raw['importados'] ?? 0),
            'hit_limit' => (bool) ($raw['hit_limit'] ?? false),
            'limite' => isset($raw['limite']) ? (int) $raw['limite'] : null,
            'max_insensibilizacion_id' => isset($raw['max_insensibilizacion_id']) ? (int) $raw['max_insensibilizacion_id'] : null,
            'min_insensibilizacion_id' => isset($raw['min_insensibilizacion_id']) ? (int) $raw['min_insensibilizacion_id'] : null,
            'rango_key' => isset($raw['rango_key']) ? (string) $raw['rango_key'] : null,
            'success' => array_key_exists('success', $raw) ? (bool) $raw['success'] : null,
        ];
    }

    /**
     * Sincroniza desde SIRT solo si la última sync está más antigua que el intervalo
     * (INVENTARIO_LENGUAS_SYNC_INTERVAL). Pensado para pantallas que leen la réplica
     * local (p. ej. dashboard) sin depender de abrir Inventario.
     *
     * @return array{
     *     success: bool,
     *     message: string,
     *     importados: int,
     *     hit_limit: bool,
     *     limite: int,
     *     max_insensibilizacion_id: int|null,
     *     min_insensibilizacion_id: int|null,
     *     skipped?: bool
     * }
     */
    public function syncIfDue(?int $userId = null): array
    {
        $interval = (int) config('ingresos_lenguas.inventario_sync_interval_seconds', 120);
        if ($interval > 0) {
            $interval = max(30, $interval);
        } else {
            // Intervalo 0 = sin polling en Inventario; en dashboard usamos 2 min por defecto.
            $interval = 120;
        }

        $last = $this->meta()['last_sync_at'] ?? null;
        if (is_string($last) && $last !== '') {
            try {
                $age = Carbon::parse($last)->diffInSeconds(now());
                if ($age < $interval) {
                    return [
                        'success' => true,
                        'message' => 'Réplica aún fresca; sync omitida.',
                        'importados' => 0,
                        'hit_limit' => false,
                        'limite' => 0,
                        'max_insensibilizacion_id' => null,
                        'min_insensibilizacion_id' => null,
                        'skipped' => true,
                    ];
                }
            } catch (Throwable $e) {
                report($e);
            }
        }

        return $this->sync(null, null, [], $userId);
    }

    /**
     * @param  array{id_producto: string, propietario: string}  $filters
     * @return array{
     *     success: bool,
     *     message: string,
     *     importados: int,
     *     hit_limit: bool,
     *     limite: int,
     *     max_insensibilizacion_id: int|null,
     *     min_insensibilizacion_id: int|null
     * }
     */
    private function ejecutarPass(
        string $connection,
        string $hoy,
        bool $primeraCarga,
        string $fechaSqlDesde,
        string $fechaSqlHasta,
        array $filters,
        ?int $userId,
        string $fechaTurnoFallback,
        ?int $despuesDeInsensibilizacionId = null,
        ?int $antesDeInsensibilizacionId = null,
        bool $ordenAscendente = false,
    ): array {
        $result = $this->consultaSirt->consultar(
            $connection,
            $hoy,
            $primeraCarga,
            $fechaSqlDesde,
            $fechaSqlHasta,
            $filters,
            true,
            $despuesDeInsensibilizacionId,
            $antesDeInsensibilizacionId,
            $ordenAscendente,
        );

        if ($result['exception'] instanceof Throwable) {
            report($result['exception']);
            $message = 'No se pudo leer desde SIRT. Revise conexión y permisos.';
            if (config('app.debug')) {
                $message .= ' Detalle: '.$result['exception']->getMessage();
            }

            $this->guardarMeta([
                'last_sync_at' => now()->toIso8601String(),
                'last_message' => $message,
                'success' => false,
                'hit_limit' => false,
                'importados' => 0,
            ]);

            return $this->fail($message);
        }

        $importados = 0;
        $maxId = null;
        $minId = null;

        try {
            DB::transaction(function () use ($result, $userId, &$importados, &$maxId, &$minId, $fechaTurnoFallback): void {
                foreach ($result['rows'] as $row) {
                    $r = (array) $row;
                    $insId = (int) ($r['insensibilizacion_id'] ?? 0);
                    if ($insId <= 0) {
                        continue;
                    }

                    $fechaReg = $r['fecha_registro'] ?? null;
                    if ($fechaReg instanceof \DateTimeInterface) {
                        $fechaReg = $fechaReg->format('Y-m-d');
                    }

                    $hora = $r['hora_registro'] ?? null;
                    if ($hora instanceof \DateTimeInterface) {
                        $hora = $hora->format('H:i:s');
                    }

                    $fechaTurnoRef = $r['fecha_turno_referencia'] ?? null;
                    if ($fechaTurnoRef instanceof \DateTimeInterface) {
                        $fechaTurnoRef = $fechaTurnoRef->format('Y-m-d');
                    } elseif (is_string($fechaTurnoRef)) {
                        $fechaTurnoRef = trim($fechaTurnoRef);
                        $fechaTurnoRef = $fechaTurnoRef !== '' ? $fechaTurnoRef : null;
                    } else {
                        $fechaTurnoRef = null;
                    }

                    $idPlanFaena = $r['id_plan_faena'] ?? null;
                    if ($idPlanFaena !== null && $idPlanFaena !== '') {
                        $idPlanFaena = (int) $idPlanFaena;
                        if ($idPlanFaena <= 0) {
                            $idPlanFaena = null;
                        }
                    } else {
                        $idPlanFaena = null;
                    }

                    // destino: en altas viene de SIRT; si ya fue editado en «Destinos y etiquetas»
                    // (destino_local), no se sobrescribe. es_adicional / es_salida tampoco se tocan.
                    $destinoSirt = isset($r['destino']) ? (string) $r['destino'] : null;
                    $attrs = [
                        'id_producto' => (string) ($r['id_producto'] ?? ''),
                        'fecha_registro' => $fechaReg,
                        'hora_registro' => $hora !== null && $hora !== '' ? (string) $hora : null,
                        'propietario' => isset($r['propietario']) ? (string) $r['propietario'] : null,
                        'peso' => isset($r['peso']) && $r['peso'] !== '' ? $r['peso'] : null,
                        'fecha_turno_referencia' => $fechaTurnoRef ?? $fechaTurnoFallback,
                        'imported_at' => now(),
                        'user_id' => $userId,
                    ];
                    if ($idPlanFaena !== null) {
                        $attrs['id_plan_faena'] = $idPlanFaena;
                    }

                    $existente = IngresoLenguaLocal::query()
                        ->where('insensibilizacion_id', $insId)
                        ->first();

                    if ($existente === null) {
                        // Baseline Excel: no reabrir histórico excluido; solo lista + turnos posteriores.
                        $turnoParaBaseline = $fechaTurnoRef ?? $fechaTurnoFallback;
                        if (! $this->baseline->permiteAlta((string) ($attrs['id_producto'] ?? ''), $turnoParaBaseline)) {
                            continue;
                        }
                        $attrs['destino'] = $destinoSirt;
                        $attrs['destino_local'] = false;
                        $attrs['id_plan_faena'] = $idPlanFaena;
                        $creado = IngresoLenguaLocal::query()->create(array_merge(
                            ['insensibilizacion_id' => $insId],
                            $attrs,
                        ));
                        $this->destinoCambioRegistrar->registrar(
                            $creado,
                            null,
                            $destinoSirt,
                            DestinoCambioRegistrar::ORIGEN_SIRT_ALTA,
                        );
                    } else {
                        $destinoAnterior = $existente->destino;
                        if (! $existente->destino_local) {
                            $attrs['destino'] = $destinoSirt;
                        }
                        $existente->update($attrs);
                        if (! $existente->destino_local && array_key_exists('destino', $attrs)) {
                            $this->destinoCambioRegistrar->registrar(
                                $existente,
                                $destinoAnterior,
                                $attrs['destino'] ?? null,
                                DestinoCambioRegistrar::ORIGEN_SIRT,
                            );
                        }
                    }
                    $importados++;
                    $maxId = $maxId === null ? $insId : max($maxId, $insId);
                    $minId = $minId === null ? $insId : min($minId, $insId);
                }
            });
        } catch (Throwable $e) {
            report($e);

            return $this->fail('Error al guardar en la base local.');
        }

        $limite = max(100, min(10000, (int) config('ingresos_lenguas.consulta_insensibilizacion_limit', 2000)));

        return [
            'success' => true,
            'message' => '',
            'importados' => $importados,
            'hit_limit' => $importados >= $limite,
            'limite' => $limite,
            'max_insensibilizacion_id' => $maxId,
            'min_insensibilizacion_id' => $minId,
        ];
    }

    /**
     * @param  array<string, mixed>  $meta
     */
    private function guardarMeta(array $meta): void
    {
        $prev = $this->meta();
        Cache::forever(self::CACHE_META_KEY, array_merge($prev, $meta));
    }

    /**
     * @return array{
     *     success: bool,
     *     message: string,
     *     importados: int,
     *     hit_limit: bool,
     *     limite: int,
     *     max_insensibilizacion_id: int|null,
     *     min_insensibilizacion_id: int|null
     * }
     */
    private function fail(string $message): array
    {
        return [
            'success' => false,
            'message' => $message,
            'importados' => 0,
            'hit_limit' => false,
            'limite' => max(100, min(10000, (int) config('ingresos_lenguas.consulta_insensibilizacion_limit', 2000))),
            'max_insensibilizacion_id' => null,
            'min_insensibilizacion_id' => null,
        ];
    }
}
