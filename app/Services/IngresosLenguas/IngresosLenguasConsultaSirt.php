<?php

namespace App\Services\IngresosLenguas;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

/**
 * Consulta a SIRT/Colbeef equivalente a la vista de Ingresos de Lenguas.
 */
class IngresosLenguasConsultaSirt
{
    /** @var list<string> */
    protected const ALLOWED_FECHA_COLUMNS = [
        'fecha',
        'fecha_plan',
        'fecha_registro',
        'fecha_inicio_vigencia',
        'fecha_fin_vigencia',
        'fecha_turno',
        'fecha_inicio',
        'fecha_fin',
        'dia',
    ];

    public function fechaHoyOperacion(): string
    {
        $tz = trim((string) config('ingresos_lenguas.fecha_operacion_timezone', ''));
        if ($tz === '') {
            return now()->toDateString();
        }

        try {
            return Carbon::now($tz)->toDateString();
        } catch (Throwable $e) {
            report($e);

            return now()->toDateString();
        }
    }

    public function externalPostgresEnabled(): bool
    {
        if (filter_var(env('COLBEEF_DB_ENABLED', false), FILTER_VALIDATE_BOOLEAN)) {
            return true;
        }

        if (filter_var(env('POSTGRES_ENABLED', false), FILTER_VALIDATE_BOOLEAN)) {
            return true;
        }

        return Str::of((string) env('POSTGRES_HOST', ''))->trim()->isNotEmpty();
    }

    protected function resolveFechaColumn(string $configKey, string $default = 'fecha'): string
    {
        $c = (string) config($configKey, $default);

        return in_array($c, self::ALLOWED_FECHA_COLUMNS, true) ? $c : 'fecha';
    }

    public function buildTurnoFechaExistsPredicate(bool $conRangoFecha): string
    {
        $bind = strtolower(trim((string) config('ingresos_lenguas.turno_fecha_bind', 'plan_faena')));

        if ($bind === 'plan_faena_turno') {
            $col = $this->resolveFechaColumn('ingresos_lenguas.plan_faena_turno_fecha_column', 'fecha_registro');
            $fechaSql = $conRangoFecha
                ? "\n      AND (pft_f.{$col})::date >= CAST(? AS date)\n      AND (pft_f.{$col})::date <= CAST(? AS date)"
                : '';

            return <<<SQL
EXISTS (
    SELECT 1
    FROM trazabilidad_proceso.plan_faena_producto pfp_f
    INNER JOIN trazabilidad_proceso.plan_faena_turno pft_f
        ON pfp_f.id_plan_faena = pft_f.id_plan_faena
    WHERE pfp_f.id_producto = ins.id_producto{$fechaSql}
)
SQL;
        }

        if ($bind === 'turno') {
            $col = $this->resolveFechaColumn('ingresos_lenguas.turno_tabla_fecha_column', 'fecha');
            $fechaSql = $conRangoFecha
                ? "\n      AND (tur_f.{$col})::date >= CAST(? AS date)\n      AND (tur_f.{$col})::date <= CAST(? AS date)"
                : '';

            return <<<SQL
EXISTS (
    SELECT 1
    FROM trazabilidad_proceso.plan_faena_producto pfp_f
    INNER JOIN trazabilidad_proceso.plan_faena_turno pft_f
        ON pfp_f.id_plan_faena = pft_f.id_plan_faena
    INNER JOIN trazabilidad_proceso.plan_faena pf_f
        ON pf_f.id = pfp_f.id_plan_faena
    INNER JOIN trazabilidad_proceso.turno tur_f
        ON tur_f.id = pf_f.id_turno
    WHERE pfp_f.id_producto = ins.id_producto{$fechaSql}
)
SQL;
        }

        $col = $this->resolveFechaColumn('ingresos_lenguas.plan_faena_fecha_column', 'fecha_plan');
        $fechaSql = $conRangoFecha
            ? "\n      AND (pf_f.{$col})::date >= CAST(? AS date)\n      AND (pf_f.{$col})::date <= CAST(? AS date)"
            : '';

        return <<<SQL
EXISTS (
    SELECT 1
    FROM trazabilidad_proceso.plan_faena_producto pfp_f
    INNER JOIN trazabilidad_proceso.plan_faena_turno pft_f
        ON pfp_f.id_plan_faena = pft_f.id_plan_faena
    INNER JOIN trazabilidad_proceso.plan_faena pf_f
        ON pf_f.id = pfp_f.id_plan_faena
    WHERE pfp_f.id_producto = ins.id_producto{$fechaSql}
)
SQL;
    }

    /**
     * Predicado OR para sacrificio de emergencia (sin plan de faena).
     * Validado en SIRT: id_proceso=40 y/o id_puesto_trabajo=7.
     *
     * @return array{sql: string, bindings: list<int|string>}
     */
    public function buildSacrificioEmergenciaPredicate(bool $conRangoFecha): array
    {
        if (! filter_var(config('ingresos_lenguas.incluir_sacrificio_emergencia', true), FILTER_VALIDATE_BOOLEAN)) {
            return ['sql' => '', 'bindings' => []];
        }

        $idProceso = (int) config('ingresos_lenguas.emergencia_id_proceso', 40);
        $idPuesto = (int) config('ingresos_lenguas.emergencia_id_puesto_trabajo', 7);
        if ($idProceso <= 0 && $idPuesto <= 0) {
            return ['sql' => '', 'bindings' => []];
        }

        $parts = [];
        $bindings = [];
        if ($idProceso > 0) {
            $parts[] = 'ins.id_proceso = ?';
            $bindings[] = $idProceso;
        }
        if ($idPuesto > 0) {
            $parts[] = 'ins.id_puesto_trabajo = ?';
            $bindings[] = $idPuesto;
        }

        $sql = '('.implode(' OR ', $parts).')';
        if ($conRangoFecha) {
            $sql .= "\n      AND (ins.fecha_registro)::date >= CAST(? AS date)\n      AND (ins.fecha_registro)::date <= CAST(? AS date)";
        }

        return ['sql' => $sql, 'bindings' => $bindings];
    }

    /**
     * Fecha de turno usada en trazabilidad (mismo origen que el EXISTS de {@see buildTurnoFechaExistsPredicate}),
     * como subconsulta escalar para enlazar cada fila a una fecha Y-m-d coherente con Ingresos.
     *
     * @param  string  $idProductoExpr  expresión SQL del id_producto (p. ej. i.id_producto)
     */
    public function buildTurnoFechaReferenciaScalarSubquery(string $idProductoExpr): string
    {
        $bind = strtolower(trim((string) config('ingresos_lenguas.turno_fecha_bind', 'plan_faena')));

        if ($bind === 'plan_faena_turno') {
            $col = $this->resolveFechaColumn('ingresos_lenguas.plan_faena_turno_fecha_column', 'fecha_registro');

            return <<<SQL
(
    SELECT (pft_ref.{$col})::date
    FROM trazabilidad_proceso.plan_faena_producto pfp_ref
    INNER JOIN trazabilidad_proceso.plan_faena_turno pft_ref
        ON pfp_ref.id_plan_faena = pft_ref.id_plan_faena
    WHERE pfp_ref.id_producto = {$idProductoExpr}
    ORDER BY pfp_ref.id_plan_faena DESC NULLS LAST, (pft_ref.{$col})::date DESC NULLS LAST
    LIMIT 1
)
SQL;
        }

        if ($bind === 'turno') {
            $col = $this->resolveFechaColumn('ingresos_lenguas.turno_tabla_fecha_column', 'fecha');

            return <<<SQL
(
    SELECT (tur_ref.{$col})::date
    FROM trazabilidad_proceso.plan_faena_producto pfp_ref
    INNER JOIN trazabilidad_proceso.plan_faena_turno pft_ref
        ON pfp_ref.id_plan_faena = pft_ref.id_plan_faena
    INNER JOIN trazabilidad_proceso.plan_faena pf_ref_tur
        ON pf_ref_tur.id = pfp_ref.id_plan_faena
    INNER JOIN trazabilidad_proceso.turno tur_ref
        ON tur_ref.id = pf_ref_tur.id_turno
    WHERE pfp_ref.id_producto = {$idProductoExpr}
    ORDER BY pfp_ref.id_plan_faena DESC NULLS LAST, pf_ref_tur.id_turno DESC NULLS LAST
    LIMIT 1
)
SQL;
        }

        $col = $this->resolveFechaColumn('ingresos_lenguas.plan_faena_fecha_column', 'fecha_plan');

        return <<<SQL
(
    SELECT (pf_ref.{$col})::date
    FROM trazabilidad_proceso.plan_faena_producto pfp_ref
    INNER JOIN trazabilidad_proceso.plan_faena_turno pft_ref
        ON pfp_ref.id_plan_faena = pft_ref.id_plan_faena
    INNER JOIN trazabilidad_proceso.plan_faena pf_ref
        ON pf_ref.id = pfp_ref.id_plan_faena
    WHERE pfp_ref.id_producto = {$idProductoExpr}
    ORDER BY pfp_ref.id_plan_faena DESC NULLS LAST, pf_ref.id_turno DESC NULLS LAST
    LIMIT 1
)
SQL;
    }

    /**
     * id_plan_faena más reciente del producto (misma resolución que la fecha de turno).
     *
     * @param  string  $idProductoExpr  expresión SQL del id_producto (p. ej. i.id_producto)
     */
    public function buildPlanFaenaIdScalarSubquery(string $idProductoExpr): string
    {
        return <<<SQL
(
    SELECT pfp_id.id_plan_faena
    FROM trazabilidad_proceso.plan_faena_producto pfp_id
    WHERE pfp_id.id_producto = {$idProductoExpr}
    ORDER BY pfp_id.id_plan_faena DESC NULLS LAST
    LIMIT 1
)
SQL;
    }

    /**
     * @param  array{id_producto: string, propietario: string}  $filters
     * @return array{rows: array<int, object>, exception: Throwable|null, total_coincidentes: int}
     */
    public function consultar(
        string $connection,
        string $hoy,
        bool $primeraCarga,
        string $fechaDesdeTrim,
        string $fechaHastaTrim,
        array $filters,
        bool $incluirIdInsensibilizacion = false,
        ?int $despuesDeInsensibilizacionId = null,
        ?int $antesDeInsensibilizacionId = null,
        bool $ordenAscendente = false,
    ): array {
        $idParteProducto = (int) config('ingresos_lenguas.id_parte_producto', 4);
        $insLimit = max(100, min(10000, (int) config('ingresos_lenguas.consulta_insensibilizacion_limit', 2000)));

        $conRangoFechaEnExists = $primeraCarga
            || ($fechaDesdeTrim !== '' && $fechaHastaTrim !== '');
        $fechaSqlDesde = $primeraCarga ? $hoy : $fechaDesdeTrim;
        $fechaSqlHasta = $primeraCarga ? $hoy : $fechaHastaTrim;

        $existBindings = [];
        if ($conRangoFechaEnExists) {
            $existBindings[] = $fechaSqlDesde;
            $existBindings[] = $fechaSqlHasta;
        }

        $turnoExists = $this->buildTurnoFechaExistsPredicate($conRangoFechaEnExists);

        $emergencia = $this->buildSacrificioEmergenciaPredicate($conRangoFechaEnExists);
        if ($emergencia['sql'] !== '' && $conRangoFechaEnExists) {
            // Fechas del OR emergencia (ins.fecha_registro); mismos valores que el EXISTS de turno.
            $emergencia['bindings'][] = $fechaSqlDesde;
            $emergencia['bindings'][] = $fechaSqlHasta;
        }
        $whereIns = $emergencia['sql'] !== ''
            ? "({$turnoExists}\n    OR {$emergencia['sql']})"
            : $turnoExists;
        $whereBindings = array_merge($existBindings, $emergencia['bindings']);

        $cteExtraWhere = '';
        $cteExtraBindings = [];

        $idProductoBusqueda = trim((string) ($filters['id_producto'] ?? ''));
        if ($idProductoBusqueda !== '') {
            $cteExtraWhere .= ' AND ins.id_producto::text ILIKE ?';
            $cteExtraBindings[] = '%'.$idProductoBusqueda.'%';
        }

        $propietarioBusqueda = trim((string) ($filters['propietario'] ?? ''));
        if ($propietarioBusqueda !== '') {
            $cteExtraWhere .= <<<'SQL'

    AND EXISTS (
        SELECT 1
        FROM trazabilidad_proceso.producto_empresa pe_pf
        INNER JOIN organizaciones.empresa e_pf ON e_pf.id = pe_pf.id_empresa
        WHERE pe_pf.id_producto = ins.id_producto
          AND COALESCE(e_pf.nombre, '') ILIKE ?
    )
SQL;
            $cteExtraBindings[] = '%'.$propietarioBusqueda.'%';
        }

        if ($despuesDeInsensibilizacionId !== null && $despuesDeInsensibilizacionId > 0) {
            $cteExtraWhere .= ' AND ins.id > ?';
            $cteExtraBindings[] = $despuesDeInsensibilizacionId;
        }

        if ($antesDeInsensibilizacionId !== null && $antesDeInsensibilizacionId > 0) {
            $cteExtraWhere .= ' AND ins.id < ?';
            $cteExtraBindings[] = $antesDeInsensibilizacionId;
        }

        $orderDir = $ordenAscendente ? 'ASC' : 'DESC';

        $colIdIns = $incluirIdInsensibilizacion ? "    i.id AS insensibilizacion_id,\n" : '';
        $colFechaTurnoRef = '';
        $colPlanFaenaId = '';
        if ($incluirIdInsensibilizacion) {
            // Sin plan de faena (emergencia): usar fecha_registro como ref. de turno.
            $fechaTurnoSql = $this->buildTurnoFechaReferenciaScalarSubquery('i.id_producto');
            $planFaenaIdSql = $this->buildPlanFaenaIdScalarSubquery('i.id_producto');
            $colFechaTurnoRef = "    COALESCE({$fechaTurnoSql}, (i.fecha_registro)::date) AS fecha_turno_referencia,\n";
            $colPlanFaenaId = "    {$planFaenaIdSql} AS id_plan_faena,\n";
        }

        $sql = <<<SQL
WITH ins_filtrada AS (
    SELECT ins.id, ins.id_producto, ins.fecha_registro, ins.hora_registro
    FROM trazabilidad_proceso.insensibilizacion ins
    WHERE {$whereIns}{$cteExtraWhere}
    ORDER BY ins.id {$orderDir}
    LIMIT {$insLimit}
)
SELECT
{$colIdIns}{$colFechaTurnoRef}{$colPlanFaenaId}    i.id_producto,
    i.fecha_registro,
    i.hora_registro,
    prop.nombre AS propietario,
    concat_ws(
        ' / ',
        dest.nombre_destino,
        dest.nombre_empresa,
        dest.nombre_sucursal,
        dest.direccion_sucursal
    ) AS destino,
    pp_peso.peso AS peso
FROM ins_filtrada i
LEFT JOIN LATERAL (
    SELECT e.nombre
    FROM trazabilidad_proceso.producto_empresa pe
    INNER JOIN organizaciones.empresa e ON pe.id_empresa = e.id
    WHERE pe.id_producto = i.id_producto
    ORDER BY pe.fecha_registro DESC NULLS LAST, pe.hora_registro DESC NULLS LAST
    LIMIT 1
) prop ON true
LEFT JOIN LATERAL (
    SELECT
        t5.nombre AS nombre_destino,
        t3.nombre AS nombre_empresa,
        t4.nombre AS nombre_sucursal,
        t4.direccion AS direccion_sucursal
    FROM trazabilidad_proceso.parte_producto_empresa t1
    INNER JOIN trazabilidad_proceso.parte_producto_empresa_local t2
        ON t1.id = t2.id_parte_producto_empresa
    INNER JOIN organizaciones.empresa t3
        ON t1.id_empresa = t3.id
    INNER JOIN organizaciones.sucursal t4
        ON t2.id_local = t4.id
    INNER JOIN trazabilidad_proceso.destino t5
        ON t4.id_destino = t5.id
    WHERE t1.id_parte_producto = ?
        AND t1.id_producto = i.id_producto
    ORDER BY t1.id DESC
    LIMIT 1
) dest ON true
LEFT JOIN LATERAL (
    SELECT ppp.peso
    FROM trazabilidad_proceso.proceso_parte_producto_peso ppp
    WHERE ppp.id_parte_producto = ?
        AND ppp.id_producto = i.id_producto
    ORDER BY ppp.id_proceso DESC, ppp.id_parte_producto DESC, ppp.id_producto DESC
    LIMIT 1
) pp_peso ON true
ORDER BY i.id {$orderDir}
SQL;

        $countSql = <<<SQL
SELECT COUNT(*)::bigint AS c
FROM trazabilidad_proceso.insensibilizacion ins
WHERE {$whereIns}{$cteExtraWhere}
SQL;

        $countBindings = array_merge($whereBindings, $cteExtraBindings);

        try {
            $countRow = DB::connection($connection)->selectOne($countSql, $countBindings);
            $totalCoincidentes = (int) ($countRow->c ?? 0);

            $rows = DB::connection($connection)->select($sql, array_merge(
                $whereBindings,
                $cteExtraBindings,
                [
                    $idParteProducto,
                    $idParteProducto,
                ],
            ));

            return [
                'rows' => $rows,
                'exception' => null,
                'total_coincidentes' => $totalCoincidentes,
            ];
        } catch (Throwable $e) {
            report($e);

            return ['rows' => [], 'exception' => $e, 'total_coincidentes' => 0];
        }
    }

    /**
     * Destino vigente en SIRT para un lote de id_producto (última asignación
     * parte_producto_empresa, p. ej. tras programación MxM u otras siglas).
     *
     * @param  list<string>  $idProductos
     * @return array{
     *     destinos: array<string, string|null>,
     *     exception: ?Throwable
     * }
     */
    public function consultarDestinosPorIdProductos(string $connection, array $idProductos): array
    {
        $ids = [];
        foreach ($idProductos as $id) {
            $id = trim((string) $id);
            if ($id !== '') {
                $ids[$id] = true;
            }
        }
        $ids = array_keys($ids);
        if ($ids === []) {
            return ['destinos' => [], 'exception' => null];
        }

        $idParteProducto = (int) config('ingresos_lenguas.id_parte_producto', 4);
        $placeholders = implode(', ', array_fill(0, count($ids), '?'));

        // Misma fórmula concat_ws que consultar(); ORDER BY t1.id DESC = asignación más reciente
        // (incluye cambios de programación: / MxM, / CxC, etc.).
        $sql = <<<SQL
SELECT
    p.id_producto::text AS id_producto,
    concat_ws(
        ' / ',
        dest.nombre_destino,
        dest.nombre_empresa,
        dest.nombre_sucursal,
        dest.direccion_sucursal
    ) AS destino
FROM (SELECT UNNEST(ARRAY[{$placeholders}]::text[]) AS id_producto) p
LEFT JOIN LATERAL (
    SELECT
        t5.nombre AS nombre_destino,
        t3.nombre AS nombre_empresa,
        t4.nombre AS nombre_sucursal,
        t4.direccion AS direccion_sucursal
    FROM trazabilidad_proceso.parte_producto_empresa t1
    INNER JOIN trazabilidad_proceso.parte_producto_empresa_local t2
        ON t1.id = t2.id_parte_producto_empresa
    INNER JOIN organizaciones.empresa t3
        ON t1.id_empresa = t3.id
    INNER JOIN organizaciones.sucursal t4
        ON t2.id_local = t4.id
    INNER JOIN trazabilidad_proceso.destino t5
        ON t4.id_destino = t5.id
    WHERE t1.id_parte_producto = ?
        AND t1.id_producto::text = p.id_producto
    ORDER BY t1.id DESC
    LIMIT 1
) dest ON true
SQL;

        try {
            $rows = DB::connection($connection)->select($sql, array_merge($ids, [$idParteProducto]));
            $map = [];
            foreach ($rows as $row) {
                $a = (array) $row;
                $pid = trim((string) ($a['id_producto'] ?? ''));
                if ($pid === '') {
                    continue;
                }
                $destino = isset($a['destino']) ? trim((string) $a['destino']) : '';
                $map[$pid] = $destino !== '' ? $destino : null;
            }

            return ['destinos' => $map, 'exception' => null];
        } catch (Throwable $e) {
            report($e);

            return ['destinos' => [], 'exception' => $e];
        }
    }

    /**
     * Plan de faena al que pertenece un id_producto en SIRT (el más reciente).
     *
     * @return array{
     *     id_plan_faena: int|null,
     *     id_turno: int|null,
     *     fecha_plan: string|null,
     *     exception: ?Throwable
     * }
     */
    public function consultarPlanFaenaPorIdProducto(string $idProducto): array
    {
        $vacio = [
            'id_plan_faena' => null,
            'id_turno' => null,
            'fecha_plan' => null,
            'exception' => null,
        ];

        $idProducto = trim($idProducto);
        if ($idProducto === '' || ! $this->externalPostgresEnabled()) {
            return $vacio;
        }

        $connection = trim((string) config('ingresos_lenguas.connection'));
        if ($connection === '') {
            return $vacio;
        }

        $bind = strtolower(trim((string) config('ingresos_lenguas.turno_fecha_bind', 'plan_faena')));
        if ($bind === 'plan_faena_turno') {
            $colFecha = $this->resolveFechaColumn('ingresos_lenguas.plan_faena_turno_fecha_column', 'fecha_registro');
            $fechaExpr = "(pft.{$colFecha})::date";
        } elseif ($bind === 'turno') {
            $colFecha = $this->resolveFechaColumn('ingresos_lenguas.turno_tabla_fecha_column', 'fecha');
            $fechaExpr = "(tur.{$colFecha})::date";
        } else {
            $colFecha = $this->resolveFechaColumn('ingresos_lenguas.plan_faena_fecha_column', 'fecha_plan');
            $fechaExpr = "(pf.{$colFecha})::date";
        }

        $joinTurno = $bind === 'turno'
            ? "\nLEFT JOIN trazabilidad_proceso.turno tur ON tur.id = pf.id_turno"
            : '';

        $sql = <<<SQL
SELECT
    pfp.id_plan_faena,
    pf.id_turno,
    {$fechaExpr} AS fecha_plan
FROM trazabilidad_proceso.plan_faena_producto pfp
INNER JOIN trazabilidad_proceso.plan_faena pf
    ON pf.id = pfp.id_plan_faena
INNER JOIN trazabilidad_proceso.plan_faena_turno pft
    ON pft.id_plan_faena = pfp.id_plan_faena{$joinTurno}
WHERE pfp.id_producto::text = ?
ORDER BY pfp.id_plan_faena DESC NULLS LAST
LIMIT 1
SQL;

        try {
            $row = DB::connection($connection)->selectOne($sql, [$idProducto]);
            if ($row === null) {
                return $vacio;
            }
            $a = (array) $row;
            $fecha = $a['fecha_plan'] ?? null;
            if ($fecha instanceof \DateTimeInterface) {
                $fecha = $fecha->format('Y-m-d');
            } elseif (is_string($fecha)) {
                $fecha = substr(trim($fecha), 0, 10);
                $fecha = $fecha !== '' ? $fecha : null;
            } else {
                $fecha = null;
            }

            return [
                'id_plan_faena' => isset($a['id_plan_faena']) ? (int) $a['id_plan_faena'] : null,
                'id_turno' => isset($a['id_turno']) && $a['id_turno'] !== null ? (int) $a['id_turno'] : null,
                'fecha_plan' => $fecha,
                'exception' => null,
            ];
        } catch (Throwable $e) {
            report($e);

            return [
                'id_plan_faena' => null,
                'id_turno' => null,
                'fecha_plan' => null,
                'exception' => $e,
            ];
        }
    }

    /**
     * Sigla de programación según el día de la semana de la fecha de despacho programada
     * (día y siguiente): lun=LxM, mar=MxM, mié=MxJ, jue=JxV, vie=VxS, sáb=SxD, dom=DxL.
     */
    public static function siglaProgramacionDesdeFecha(string $fechaYmd): ?string
    {
        try {
            $dow = (int) \Carbon\Carbon::parse($fechaYmd)->dayOfWeek; // 0 = domingo
        } catch (Throwable) {
            return null;
        }

        return [
            0 => 'DxL',
            1 => 'LxM',
            2 => 'MxM',
            3 => 'MxJ',
            4 => 'JxV',
            5 => 'VxS',
            6 => 'SxD',
        ][$dow] ?? null;
    }

    /**
     * Programación SIRT por id_producto:
     * - sigla (MxM, MxJ, JxV…) del nombre de la sucursal en la asignación más reciente
     *   (cualquier parte del producto, p. ej. media canal 1) que la tenga, p. ej. «E115 /MxM/».
     * - fecha_programacion_despacho de la última asignación de la parte configurada (lengua).
     *
     * @param  list<string>  $idProductos
     * @return array{programaciones: array<string, array{programacion: ?string, fecha_programacion_despacho: ?string}>, exception: ?Throwable}
     */
    public function consultarProgramacionPorIdProductos(string $connection, array $idProductos): array
    {
        $ids = [];
        foreach ($idProductos as $id) {
            $id = trim((string) $id);
            if ($id !== '') {
                $ids[$id] = true;
            }
        }
        $ids = array_keys($ids);
        if ($ids === []) {
            return ['programaciones' => [], 'exception' => null];
        }

        $idParteProducto = (int) config('ingresos_lenguas.id_parte_producto', 4);
        $placeholders = implode(', ', array_fill(0, count($ids), '?'));

        $sql = <<<SQL
SELECT
    p.id_producto::text AS id_producto,
    sig.sigla AS programacion,
    fec.fecha_programacion_despacho::date AS fecha_programacion_despacho
FROM (SELECT UNNEST(ARRAY[{$placeholders}]::text[]) AS id_producto) p
LEFT JOIN LATERAL (
    SELECT substring(s.nombre FROM '/\s*([A-Za-z]x[A-Za-z])\s*/') AS sigla
    FROM trazabilidad_proceso.parte_producto_empresa e
    INNER JOIN trazabilidad_proceso.parte_producto_empresa_local l
        ON l.id_parte_producto_empresa = e.id
    INNER JOIN organizaciones.sucursal s
        ON s.id = l.id_local
    WHERE e.id_producto::text = p.id_producto
        AND s.nombre ~ '/\s*[A-Za-z]x[A-Za-z]\s*/'
    ORDER BY e.id DESC
    LIMIT 1
) sig ON true
LEFT JOIN LATERAL (
    SELECT l2.fecha_programacion_despacho
    FROM trazabilidad_proceso.parte_producto_empresa e2
    INNER JOIN trazabilidad_proceso.parte_producto_empresa_local l2
        ON l2.id_parte_producto_empresa = e2.id
    WHERE e2.id_producto::text = p.id_producto
        AND e2.id_parte_producto = ?
    ORDER BY e2.id DESC
    LIMIT 1
) fec ON true
SQL;

        try {
            $rows = DB::connection($connection)->select($sql, array_merge($ids, [$idParteProducto]));
            $map = [];
            foreach ($rows as $row) {
                $a = (array) $row;
                $pid = trim((string) ($a['id_producto'] ?? ''));
                if ($pid === '') {
                    continue;
                }
                $sigla = isset($a['programacion']) ? trim((string) $a['programacion']) : '';
                if ($sigla !== '' && strlen($sigla) === 3) {
                    $sigla = strtoupper($sigla[0]).'x'.strtoupper($sigla[2]);
                } else {
                    $sigla = '';
                }
                $fecha = isset($a['fecha_programacion_despacho']) ? trim((string) $a['fecha_programacion_despacho']) : '';
                // SIRT no guarda la sigla: la pantalla la calcula con el día de la fecha de
                // programación de despacho y el siguiente (mar+mié = MxM, mié+jue = MxJ, …).
                if ($fecha !== '') {
                    $derivada = self::siglaProgramacionDesdeFecha(substr($fecha, 0, 10));
                    if ($derivada !== null) {
                        $sigla = $derivada;
                    }
                }
                $map[$pid] = [
                    'programacion' => $sigla !== '' ? $sigla : null,
                    'fecha_programacion_despacho' => $fecha !== '' ? substr($fecha, 0, 10) : null,
                ];
            }

            return ['programaciones' => $map, 'exception' => null];
        } catch (Throwable $e) {
            report($e);

            return ['programaciones' => [], 'exception' => $e];
        }
    }

    /**
     * id_plan_faena vigente por lote de id_producto (último plan_faena_producto).
     *
     * @param  list<string>  $idProductos
     * @return array{planes: array<string, int|null>, exception: ?Throwable}
     */
    public function consultarPlanesFaenaPorIdProductos(string $connection, array $idProductos): array
    {
        $ids = [];
        foreach ($idProductos as $id) {
            $id = trim((string) $id);
            if ($id !== '') {
                $ids[$id] = true;
            }
        }
        $ids = array_keys($ids);
        if ($ids === []) {
            return ['planes' => [], 'exception' => null];
        }

        $placeholders = implode(', ', array_fill(0, count($ids), '?'));
        $sql = <<<SQL
SELECT
    p.id_producto::text AS id_producto,
    plan.id_plan_faena
FROM (SELECT UNNEST(ARRAY[{$placeholders}]::text[]) AS id_producto) p
LEFT JOIN LATERAL (
    SELECT pfp.id_plan_faena
    FROM trazabilidad_proceso.plan_faena_producto pfp
    WHERE pfp.id_producto::text = p.id_producto
    ORDER BY pfp.id_plan_faena DESC NULLS LAST
    LIMIT 1
) plan ON true
SQL;

        try {
            $rows = DB::connection($connection)->select($sql, $ids);
            $map = [];
            foreach ($rows as $row) {
                $a = (array) $row;
                $pid = trim((string) ($a['id_producto'] ?? ''));
                if ($pid === '') {
                    continue;
                }
                $map[$pid] = isset($a['id_plan_faena']) && $a['id_plan_faena'] !== null
                    ? (int) $a['id_plan_faena']
                    : null;
            }

            return ['planes' => $map, 'exception' => null];
        } catch (Throwable $e) {
            report($e);

            return ['planes' => [], 'exception' => $e];
        }
    }
}
