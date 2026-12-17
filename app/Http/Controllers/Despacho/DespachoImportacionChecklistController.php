<?php

namespace App\Http\Controllers\Despacho;

use App\Http\Controllers\Controller;
use App\Models\DespachoImportacion;
use App\Models\DespachoOperadorPlaca;
use App\Support\DespachoAlistamientoEstado;
use App\Support\DespachoInventarioMatch;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Checklist de alistamiento desde lote Excel (sin Colbeef/SIRT).
 * Solo códigos del import que siguen disponibles en inventario local.
 */
class DespachoImportacionChecklistController extends Controller
{
    public function __invoke(Request $request, DespachoImportacion $importacion): RedirectResponse|View
    {
        if ($importacion->estado === DespachoImportacion::ESTADO_CERRADO) {
            return redirect()
                ->route('despacho.lenguas')
                ->with('despacho_flash_error', 'Esa importación ya fue despachada.');
        }

        $importacion->load('codigos');

        $checklistLines = [];
        foreach ($importacion->codigos as $codigoRow) {
            $desc = strtoupper(trim((string) ($codigoRow->descripcion ?? '')));
            $codigo = trim((string) $codigoRow->codigo_excel);
            $original = trim((string) ($codigoRow->codigo_original ?? ''));
            $esLengua = $desc === 'LENGUA'
                || str_ends_with($codigo, '-6000')
                || str_ends_with($original, '-1001');
            if (! $esLengua || $codigo === '') {
                continue;
            }

            $resumen = DespachoInventarioMatch::resumenParaChecklist($codigo);
            if (! $resumen['en_inventario']) {
                continue;
            }

            $checklistLines[] = [
                'ppv_id' => null,
                'id_producto_colbeef' => $codigo,
                'match_keys' => $resumen['match_keys'],
                'canonical_id_producto' => $resumen['canonical_id_producto'],
                'en_inventario' => true,
                'propietario' => $resumen['propietario'],
                'destino' => $resumen['destino'],
                'programacion' => $resumen['programacion'],
                'es_adicional' => $resumen['es_adicional'],
            ];
        }

        usort($checklistLines, static function (array $a, array $b): int {
            $ka = (string) ($a['canonical_id_producto'] ?: $a['id_producto_colbeef']);
            $kb = (string) ($b['canonical_id_producto'] ?: $b['id_producto_colbeef']);

            return strnatcasecmp($ka, $kb);
        });

        if ($checklistLines === []) {
            return redirect()
                ->route('despacho.lenguas')
                ->with(
                    'despacho_flash_error',
                    'Ningún código de esa importación tiene fila disponible en inventario local ahora.'
                );
        }

        $filas = DespachoOperadorPlaca::filasParaDespacho();
        if ($filas === []) {
            $filas = config('despacho_operadores_placas.filas', []);
        }

        $placaPrefill = trim((string) ($importacion->placa ?? ''));
        $empresaPrefill = $this->resolverOperadorPorPlaca($placaPrefill, $filas);
        $conductorPrefill = preg_replace('/\s+/u', ' ', trim((string) ($importacion->conductor ?? ''))) ?? '';

        $alistamientoId = $importacion->alistamientoVehiculoId();

        $importacion->estado = DespachoImportacion::ESTADO_EN_ALISTAMIENTO;
        $importacion->save();

        DespachoAlistamientoEstado::start($alistamientoId, [
            'empresa' => $empresaPrefill,
            'placa' => $placaPrefill,
            'conductor' => $conductorPrefill,
            'user_name' => (string) ($request->user()?->name ?? ''),
            'lenguas_total' => count($checklistLines),
            'lenguas_alistadas' => 0,
        ]);

        return view('despacho-lenguas', [
            'operadorPlacaFilas' => $filas,
            'checklistMode' => true,
            'checklistVehicleId' => $alistamientoId,
            'checklistImportacionId' => (int) $importacion->id,
            'vehiculoEmpresaChecklist' => $empresaPrefill,
            'vehiculoPlacaChecklist' => $placaPrefill,
            'vehiculoConductorChecklist' => $conductorPrefill,
            'checklistLines' => $checklistLines,
            'checklistTotalConInventario' => count($checklistLines),
            'checklistSinInventarioCount' => 0,
        ]);
    }

    /**
     * @param  list<array{placa: string, operador: string}>  $filas
     */
    private function resolverOperadorPorPlaca(string $placa, array $filas): string
    {
        $placaNorm = strtoupper(preg_replace('/[\s\-]+/', '', $placa) ?? '');
        if ($placaNorm === '') {
            return '';
        }

        foreach ($filas as $fila) {
            $p = strtoupper(preg_replace('/[\s\-]+/', '', (string) ($fila['placa'] ?? '')) ?? '');
            if ($p !== '' && $p === $placaNorm) {
                return trim((string) ($fila['operador'] ?? ''));
            }
        }

        return '';
    }
}
