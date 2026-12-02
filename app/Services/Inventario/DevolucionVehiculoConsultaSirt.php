<?php

namespace App\Services\Inventario;

use App\Models\DespachoOperadorPlaca;
use App\Services\Despacho\DespachoParteProductoVehiculoConsulta;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Soporte SIRT para devoluciones: datos de producto (preview/alta) y, si aplica,
 * listados de vehículo/códigos en tablas vehiculo_asignado_devolucion.
 *
 * El UI actual de ingreso es manual; este servicio se usa sobre todo para
 * `datosProductoParaInventario` al validar o crear códigos.
 *
 * @see docs/inventario/ingreso-devoluciones.md
 */
final class DevolucionVehiculoConsultaSirt
{
    public function connectionName(): ?string
    {
        $name = trim((string) config('ingresos_lenguas.connection', 'colbeef'));

        return $name !== '' ? $name : null;
    }

    public function colbeefEnabled(): bool
    {
        if (filter_var(env('COLBEEF_DB_ENABLED', false), FILTER_VALIDATE_BOOLEAN)) {
            return true;
        }
        if (filter_var(env('POSTGRES_ENABLED', false), FILTER_VALIDATE_BOOLEAN)) {
            return true;
        }

        return trim((string) env('POSTGRES_HOST', '')) !== '';
    }

    /**
     * @return list<object{
     *     id: int,
     *     placa_vehiculo: ?string,
     *     conductor: ?string,
     *     operador: ?string,
     *     fecha_ingreso: ?string,
     *     fecha_salida: ?string,
     *     user_name: ?string,
     *     lineas_lengua: int
     * }>
     */
    public function listarVehiculos(?string $buscar = null, int $limit = 60): array
    {
        $conn = $this->connectionName();
        if (! $this->colbeefEnabled() || $conn === null) {
            return [];
        }

        $idParte = (int) config('ingresos_lenguas.id_parte_producto', 4);
        $limit = max(1, min(200, $limit));
        $buscar = trim((string) $buscar);

        // Solo vehículos con al menos una línea de lengua (id_parte_producto = 4).
        // Siguen listados aunque ya tengan fecha_salida en SIRT, hasta el ingreso local.
        $sql = <<<SQL
SELECT DISTINCT ON (vad.id)
    vad.id,
    vad.placa_vehiculo,
    vad.fecha_ingreso,
    vad.fecha_salida,
    vad.user_name,
    TRIM(BOTH FROM CONCAT_WS(
        ' ',
        NULLIF(TRIM(COALESCE(p.nombres, '')), ''),
        NULLIF(TRIM(COALESCE(p.apellidos, '')), '')
    )) AS conductor,
    e.nombre AS empresa,
    (
        SELECT COUNT(*)::int
        FROM trazabilidad_proceso.parte_producto_vehiculo_asignado_devolucion pp
        WHERE pp.id_vehiculo_asignado_devolucion = vad.id
          AND pp.id_parte_producto = ?
    ) AS lineas_lengua
FROM trazabilidad_proceso.vehiculo_asignado_devolucion vad
LEFT JOIN a_recursos_humanos.a_persona p ON vad.id_conductor = p.id
LEFT JOIN a_organizaciones.a_empresa_persona ep ON p.id = ep.id_persona
LEFT JOIN a_organizaciones.a_empresa e ON ep.id_empresa = e.id
WHERE vad.ingresado IS TRUE
  AND EXISTS (
        SELECT 1
        FROM trazabilidad_proceso.parte_producto_vehiculo_asignado_devolucion ppx
        WHERE ppx.id_vehiculo_asignado_devolucion = vad.id
          AND ppx.id_parte_producto = ?
    )
SQL;

        $bindings = [$idParte, $idParte];
        if ($buscar !== '') {
            $sql .= ' AND (vad.placa_vehiculo ILIKE ? OR COALESCE(e.nombre, \'\') ILIKE ? OR CONCAT_WS(\' \', p.nombres, p.apellidos) ILIKE ?)';
            $like = '%'.$buscar.'%';
            $bindings[] = $like;
            $bindings[] = $like;
            $bindings[] = $like;
        }

        $sql .= ' ORDER BY vad.id DESC, e.nombre ASC NULLS LAST LIMIT '.$limit;

        try {
            $rows = DB::connection($conn)->select($sql, $bindings);
        } catch (Throwable $e) {
            report($e);
            throw $e;
        }

        $out = [];
        foreach ($rows as $row) {
            $a = (array) $row;
            $placa = isset($a['placa_vehiculo']) ? trim((string) $a['placa_vehiculo']) : '';
            $empresa = isset($a['empresa']) ? trim((string) $a['empresa']) : '';
            $operador = $this->resolverOperador($placa, $empresa);

            $out[] = (object) [
                'id' => (int) ($a['id'] ?? 0),
                'placa_vehiculo' => $placa !== '' ? $placa : null,
                'conductor' => isset($a['conductor']) && trim((string) $a['conductor']) !== ''
                    ? trim((string) $a['conductor'])
                    : null,
                'operador' => $operador,
                'fecha_ingreso' => isset($a['fecha_ingreso']) ? (string) $a['fecha_ingreso'] : null,
                'fecha_salida' => isset($a['fecha_salida']) ? (string) $a['fecha_salida'] : null,
                'user_name' => isset($a['user_name']) ? (string) $a['user_name'] : null,
                'lineas_lengua' => (int) ($a['lineas_lengua'] ?? 0),
            ];
        }

        return $out;
    }

    /**
     * @return array{
     *     vehiculo: ?object,
     *     lineas: list<object{id: int, id_producto: string, producto_devuelto: ?bool, fecha_registro: ?string}>
     * }
     */
    public function detalleVehiculo(int $idVehiculoAsignadoDevolucion): array
    {
        $lista = $this->listarVehiculos(null, 200);
        $vehiculo = null;
        foreach ($lista as $v) {
            if ((int) $v->id === $idVehiculoAsignadoDevolucion) {
                $vehiculo = $v;
                break;
            }
        }

        if ($vehiculo === null) {
            // Fallback puntual si no estaba en el top del listado.
            $todos = $this->listarVehiculosPorId($idVehiculoAsignadoDevolucion);
            $vehiculo = $todos[0] ?? null;
        }

        if ($vehiculo === null) {
            return ['vehiculo' => null, 'lineas' => []];
        }

        return [
            'vehiculo' => $vehiculo,
            'lineas' => $this->lineasLenguaPorVehiculo($idVehiculoAsignadoDevolucion),
        ];
    }

    /**
     * Códigos de lengua (id_parte_producto configurado) que SIRT ya asoció a esa devolución.
     *
     * @return list<object{id: int, id_producto: string, producto_devuelto: ?bool, fecha_registro: ?string}>
     */
    public function lineasLenguaPorVehiculo(int $idVehiculoAsignadoDevolucion): array
    {
        $conn = $this->connectionName();
        if (! $this->colbeefEnabled() || $conn === null || $idVehiculoAsignadoDevolucion < 1) {
            return [];
        }

        $idParte = (int) config('ingresos_lenguas.id_parte_producto', 4);
        $sql = <<<'SQL'
SELECT
    pp.id,
    pp.id_producto,
    pp.producto_devuelto,
    pp.fecha_registro
FROM trazabilidad_proceso.parte_producto_vehiculo_asignado_devolucion pp
WHERE pp.id_vehiculo_asignado_devolucion = ?
  AND pp.id_parte_producto = ?
ORDER BY pp.id DESC
SQL;

        try {
            $rows = DB::connection($conn)->select($sql, [$idVehiculoAsignadoDevolucion, $idParte]);
        } catch (Throwable $e) {
            report($e);
            throw $e;
        }

        $lineas = [];
        foreach ($rows as $row) {
            $a = (array) $row;
            $pid = trim((string) ($a['id_producto'] ?? ''));
            if ($pid === '') {
                continue;
            }
            $lineas[] = (object) [
                'id' => (int) ($a['id'] ?? 0),
                'id_producto' => $pid,
                'producto_devuelto' => isset($a['producto_devuelto']) ? (bool) $a['producto_devuelto'] : null,
                'fecha_registro' => isset($a['fecha_registro']) ? (string) $a['fecha_registro'] : null,
            ];
        }

        return $lineas;
    }

    /**
     * @param  list<string>  $idProductos
     * @return array<string, true>  códigos ya ingresados localmente como devolución de ese vehículo
     */
    public function mapaCodigosYaIngresadosLocal(int $idVehiculoAsignadoDevolucion, array $idProductos): array
    {
        $ids = [];
        foreach ($idProductos as $id) {
            $id = trim((string) $id);
            if ($id !== '') {
                $ids[$id] = true;
            }
        }
        if ($ids === [] || $idVehiculoAsignadoDevolucion < 1) {
            return [];
        }

        $rows = \App\Models\IngresoLenguaLocal::query()
            ->where('es_devolucion', true)
            ->where('id_vehiculo_asignado_devolucion', $idVehiculoAsignadoDevolucion)
            ->whereIn('id_producto', array_keys($ids))
            ->pluck('id_producto');

        $map = [];
        foreach ($rows as $pid) {
            $pid = trim((string) $pid);
            if ($pid !== '') {
                $map[$pid] = true;
            }
        }

        return $map;
    }

    /**
     * True si SIRT tiene lenguas en esa devolución y todas ya están ingresadas en inventario local.
     */
    public function vehiculoDevolucionCompletadaLocal(int $idVehiculoAsignadoDevolucion): bool
    {
        $lineas = $this->lineasLenguaPorVehiculo($idVehiculoAsignadoDevolucion);
        if ($lineas === []) {
            return false;
        }

        $productos = array_map(static fn ($l): string => (string) $l->id_producto, $lineas);
        $ya = $this->mapaCodigosYaIngresadosLocal($idVehiculoAsignadoDevolucion, $productos);

        foreach ($productos as $pid) {
            if (! isset($ya[$pid])) {
                return false;
            }
        }

        return true;
    }

    /**
     * Datos de insensibilización / destino para dar de alta o reabrir en inventario local.
     *
     * @return array{insensibilizacion_id: int, id_producto: string, fecha_registro: ?string, hora_registro: ?string, propietario: ?string, destino: ?string, peso: mixed}|null
     */
    public function datosProductoParaInventario(string $idProducto): ?array
    {
        $conn = $this->connectionName();
        if (! $this->colbeefEnabled() || $conn === null) {
            return null;
        }

        $idProducto = trim($idProducto);
        if ($idProducto === '') {
            return null;
        }

        $idParte = (int) config('ingresos_lenguas.id_parte_producto', 4);

        $sql = <<<'SQL'
SELECT
    ins.id AS insensibilizacion_id,
    ins.id_producto,
    (ins.fecha_registro)::date AS fecha_registro,
    ins.hora_registro,
    prop.nombre AS propietario,
    concat_ws(
        ' / ',
        dest.nombre_destino,
        dest.nombre_empresa,
        dest.nombre_sucursal,
        dest.direccion_sucursal
    ) AS destino,
    pp_peso.peso AS peso
FROM trazabilidad_proceso.insensibilizacion ins
LEFT JOIN LATERAL (
    SELECT e.nombre
    FROM trazabilidad_proceso.producto_empresa pe
    INNER JOIN organizaciones.empresa e ON pe.id_empresa = e.id
    WHERE pe.id_producto = ins.id_producto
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
    INNER JOIN organizaciones.empresa t3 ON t1.id_empresa = t3.id
    INNER JOIN organizaciones.sucursal t4 ON t2.id_local = t4.id
    INNER JOIN trazabilidad_proceso.destino t5 ON t4.id_destino = t5.id
    WHERE t1.id_parte_producto = ?
      AND t1.id_producto = ins.id_producto
    ORDER BY t1.id DESC
    LIMIT 1
) dest ON true
LEFT JOIN LATERAL (
    SELECT ppp.peso
    FROM trazabilidad_proceso.proceso_parte_producto_peso ppp
    WHERE ppp.id_parte_producto = ?
      AND ppp.id_producto = ins.id_producto
    ORDER BY ppp.id_proceso DESC, ppp.id_parte_producto DESC, ppp.id_producto DESC
    LIMIT 1
) pp_peso ON true
WHERE ins.id_producto::text = ?
ORDER BY ins.id DESC
LIMIT 1
SQL;

        try {
            $row = DB::connection($conn)->selectOne($sql, [$idParte, $idParte, $idProducto]);
        } catch (Throwable $e) {
            report($e);

            return null;
        }

        if ($row === null) {
            return null;
        }

        $a = (array) $row;
        $insId = (int) ($a['insensibilizacion_id'] ?? 0);
        if ($insId <= 0) {
            return null;
        }

        $fecha = $a['fecha_registro'] ?? null;
        if ($fecha instanceof \DateTimeInterface) {
            $fecha = $fecha->format('Y-m-d');
        }

        $hora = $a['hora_registro'] ?? null;
        if ($hora instanceof \DateTimeInterface) {
            $hora = $hora->format('H:i:s');
        }

        return [
            'insensibilizacion_id' => $insId,
            'id_producto' => trim((string) ($a['id_producto'] ?? $idProducto)),
            'fecha_registro' => $fecha !== null && $fecha !== '' ? (string) $fecha : null,
            'hora_registro' => $hora !== null && $hora !== '' ? (string) $hora : null,
            'propietario' => isset($a['propietario']) ? (string) $a['propietario'] : null,
            'destino' => isset($a['destino']) && trim((string) $a['destino']) !== '' ? trim((string) $a['destino']) : null,
            'peso' => $a['peso'] ?? null,
        ];
    }

    /**
     * @return list<object>
     */
    private function listarVehiculosPorId(int $id): array
    {
        $conn = $this->connectionName();
        if (! $this->colbeefEnabled() || $conn === null || $id < 1) {
            return [];
        }

        $idParte = (int) config('ingresos_lenguas.id_parte_producto', 4);
        $sql = <<<'SQL'
SELECT DISTINCT ON (vad.id)
    vad.id,
    vad.placa_vehiculo,
    vad.fecha_ingreso,
    vad.fecha_salida,
    vad.user_name,
    TRIM(BOTH FROM CONCAT_WS(
        ' ',
        NULLIF(TRIM(COALESCE(p.nombres, '')), ''),
        NULLIF(TRIM(COALESCE(p.apellidos, '')), '')
    )) AS conductor,
    e.nombre AS empresa,
    (
        SELECT COUNT(*)::int
        FROM trazabilidad_proceso.parte_producto_vehiculo_asignado_devolucion pp
        WHERE pp.id_vehiculo_asignado_devolucion = vad.id
          AND pp.id_parte_producto = ?
    ) AS lineas_lengua
FROM trazabilidad_proceso.vehiculo_asignado_devolucion vad
LEFT JOIN a_recursos_humanos.a_persona p ON vad.id_conductor = p.id
LEFT JOIN a_organizaciones.a_empresa_persona ep ON p.id = ep.id_persona
LEFT JOIN a_organizaciones.a_empresa e ON ep.id_empresa = e.id
WHERE vad.id = ?
  AND EXISTS (
        SELECT 1
        FROM trazabilidad_proceso.parte_producto_vehiculo_asignado_devolucion ppx
        WHERE ppx.id_vehiculo_asignado_devolucion = vad.id
          AND ppx.id_parte_producto = ?
    )
ORDER BY vad.id DESC, e.nombre ASC NULLS LAST
LIMIT 1
SQL;

        try {
            $rows = DB::connection($conn)->select($sql, [$idParte, $id, $idParte]);
        } catch (Throwable $e) {
            report($e);

            return [];
        }

        $out = [];
        foreach ($rows as $row) {
            $a = (array) $row;
            $placa = isset($a['placa_vehiculo']) ? trim((string) $a['placa_vehiculo']) : '';
            $empresa = isset($a['empresa']) ? trim((string) $a['empresa']) : '';
            $out[] = (object) [
                'id' => (int) ($a['id'] ?? 0),
                'placa_vehiculo' => $placa !== '' ? $placa : null,
                'conductor' => isset($a['conductor']) && trim((string) $a['conductor']) !== ''
                    ? trim((string) $a['conductor'])
                    : null,
                'operador' => $this->resolverOperador($placa, $empresa),
                'fecha_ingreso' => isset($a['fecha_ingreso']) ? (string) $a['fecha_ingreso'] : null,
                'fecha_salida' => isset($a['fecha_salida']) ? (string) $a['fecha_salida'] : null,
                'user_name' => isset($a['user_name']) ? (string) $a['user_name'] : null,
                'lineas_lengua' => (int) ($a['lineas_lengua'] ?? 0),
            ];
        }

        return $out;
    }

    private function resolverOperador(string $placa, string $empresaSirt): ?string
    {
        $placaNorm = DespachoParteProductoVehiculoConsulta::normalizarPlacaVehiculo($placa);
        if ($placaNorm !== '') {
            foreach (DespachoOperadorPlaca::filasParaDespacho() as $fila) {
                $p = DespachoParteProductoVehiculoConsulta::normalizarPlacaVehiculo((string) ($fila['placa'] ?? ''));
                if ($p !== '' && $p === $placaNorm) {
                    $op = trim((string) ($fila['operador'] ?? ''));

                    return $op !== '' ? $op : null;
                }
            }
        }

        return $empresaSirt !== '' ? $empresaSirt : null;
    }
}
