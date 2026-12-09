<?php

/**
 * Despacha en lotes los códigos pendientes (Colbeef hoy + Comprometidas)
 * que aún tienen stock en inventario local.
 *
 * Uso:
 *   php scripts/despachar-pendientes-placas.php
 *   php scripts/despachar-pendientes-placas.php --limit-placas=5
 *   php scripts/despachar-pendientes-placas.php --chunk=80
 */

use App\Models\Despacho;
use App\Models\DespachoAlistamientoCompromiso;
use App\Models\DespachoImportacion;
use App\Models\User;
use App\Services\Despacho\DespachoAlistamientoCompromisoRegistrar;
use App\Services\Despacho\DespachoParteProductoVehiculoConsulta;
use App\Support\DespachoAlistamientoEstado;
use App\Support\DespachoInventarioMatch;
use Carbon\Carbon;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$opts = getopt('', ['limit-placas::', 'chunk::', 'dry-run']);
$limitPlacas = isset($opts['limit-placas']) ? max(1, (int) $opts['limit-placas']) : 0;
$chunkSize = isset($opts['chunk']) ? max(10, min(400, (int) $opts['chunk'])) : 100;
$dryRun = array_key_exists('dry-run', $opts);

$userId = User::query()->where('role', 'super_admin')->where('is_active', true)->value('id')
    ?? User::query()->where('is_active', true)->value('id');

$consulta = app(DespachoParteProductoVehiculoConsulta::class);
$compromisoRegistrar = app(DespachoAlistamientoCompromisoRegistrar::class);
$dia = $consulta->fechaRegistroReferenciaHoy();

echo "Día operación: {$dia}\n";
echo "Chunk: {$chunkSize}".($dryRun ? ' (DRY-RUN)' : '')."\n\n";

$placasHoy = [];
$ventana = [];
try {
    $placasHoy = $consulta->placasConPendientes(null);
    $ventana = $consulta->placasConPendientesVentana(null, DespachoAlistamientoCompromisoRegistrar::VENTANA_DIAS);
    $compromisoRegistrar->registrarDesdePlacasVivas($dia, $ventana);
} catch (Throwable $e) {
    fwrite(STDERR, 'Colbeef: '.$e->getMessage()."\n");
}

$comprometidas = $compromisoRegistrar->backlogComprometidas($dia, $placasHoy);

/** @var array<int, object> $porVid */
$porVid = [];
foreach (array_merge($placasHoy, $ventana) as $p) {
    $vid = (int) ($p->id_vehiculo_asignado ?? 0);
    if ($vid < 1) {
        continue;
    }
    $porVid[$vid] = $p;
}
foreach ($comprometidas as $p) {
    $vid = (int) ($p->id_vehiculo_asignado ?? 0);
    if ($vid < 1) {
        continue;
    }
    if (! isset($porVid[$vid])) {
        $porVid[$vid] = $p;
    }
}

$vids = array_keys($porVid);
sort($vids);
if ($limitPlacas > 0) {
    $vids = array_slice($vids, 0, $limitPlacas);
}

echo 'Vehículos a procesar: '.count($vids)."\n\n";

$totalRemoved = 0;
$totalDespachos = 0;
$totalPlacasOk = 0;
$totalSinStock = 0;

foreach ($vids as $i => $vid) {
    $n = $i + 1;
    $meta = $porVid[$vid];
    $placaHint = trim((string) ($meta->placa_vehiculo ?? $meta->placa ?? ''));

    try {
        $detalle = $consulta->pendientesPorVehiculo($vid, null, true);
    } catch (Throwable $e) {
        echo "[{$n}/".count($vids)."] vid={$vid} placa={$placaHint} ERROR Colbeef: ".$e->getMessage()."\n";

        continue;
    }

    $vehiculo = $detalle['vehiculo'];
    $lineas = $detalle['lineas'];
    $codigos = [];
    foreach ($lineas as $line) {
        $c = trim((string) ($line->id_producto ?? ''));
        if ($c !== '') {
            $codigos[$c] = true;
        }
    }

    // Fallback: ítems de compromiso aún en inventario.
    if ($codigos === []) {
        $desde = Carbon::parse($dia)->subDays(DespachoAlistamientoCompromisoRegistrar::VENTANA_DIAS)->toDateString();
        $items = DespachoAlistamientoCompromiso::query()
            ->where('id_vehiculo_asignado', $vid)
            ->whereDate('dia_operacion', '>=', $desde)
            ->with('items')
            ->get()
            ->flatMap(static fn ($c) => $c->items)
            ->pluck('id_producto');
        foreach ($items as $idProducto) {
            $c = trim((string) $idProducto);
            if ($c !== '' && DespachoInventarioMatch::findAvailableRow($c) !== null) {
                $codigos[$c] = true;
            }
        }
    }

    $lista = array_keys($codigos);
    $placa = $vehiculo->placa_vehiculo ?? ($placaHint !== '' ? $placaHint : null);
    $conductor = $vehiculo->conductor ?? null;
    $empresa = $vehiculo->empresa ?? null;

    if ($lista === []) {
        $totalSinStock++;
        echo "[{$n}/".count($vids)."] {$placa} (vid {$vid}): sin códigos con stock — omitida\n";

        continue;
    }

    echo "[{$n}/".count($vids)."] {$placa} (vid {$vid}): ".count($lista)." código(s)\n";

    if ($dryRun) {
        continue;
    }

    $chunks = array_chunk($lista, $chunkSize);
    $removedPlaca = 0;

    foreach ($chunks as $ci => $chunk) {
        $despachoId = null;
        $removed = 0;
        $notFound = 0;

        DB::transaction(function () use (
            $chunk,
            $userId,
            $vid,
            $empresa,
            $conductor,
            $placa,
            &$despachoId,
            &$removed,
            &$notFound
        ): void {
            $realizadoAt = now();
            $despacho = Despacho::query()->create([
                'user_id' => $userId,
                'id_vehiculo_asignado' => $vid,
                'empresa' => $empresa,
                'conductor' => $conductor,
                'placa' => $placa,
                'realizado_at' => $realizadoAt,
            ]);

            foreach ($chunk as $codigo) {
                $row = DespachoInventarioMatch::findAvailableRow($codigo);
                if ($row === null) {
                    $notFound++;

                    continue;
                }
                $row->despachado_at = $realizadoAt;
                $row->despacho_id = $despacho->id;
                $row->save();
                $removed++;
            }

            if ($removed === 0) {
                $despacho->delete();
            } else {
                $despachoId = (int) $despacho->id;
                DespachoImportacion::cerrarPendientesSinInventario($despachoId, $placa);
            }
        });

        if ($despachoId) {
            $totalDespachos++;
            DespachoAlistamientoEstado::close($vid);
            echo "  lote ".($ci + 1).'/'.count($chunks).": despacho #{$despachoId}, bajas={$removed}, sin_stock={$notFound}\n";
        } else {
            echo "  lote ".($ci + 1).'/'.count($chunks).": sin bajas (ya no había stock)\n";
        }

        $removedPlaca += $removed;
        $totalRemoved += $removed;
    }

    if ($removedPlaca > 0) {
        $totalPlacasOk++;
    }
}

echo "\nResumen\n";
echo "--------\n";
echo "Placas con despacho: {$totalPlacasOk}\n";
echo "Placas sin stock: {$totalSinStock}\n";
echo "Despachos creados: {$totalDespachos}\n";
echo "Lenguas dadas de baja: {$totalRemoved}\n";
echo "Listo.\n";
