<?php

namespace App\Http\Controllers\Despacho;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Despacho\Concerns\ResuelveUsuarioVehiculoDespacho;
use App\Models\Despacho;
use App\Models\DespachoImportacion;
use App\Services\Despacho\DespachoParteProductoVehiculoConsulta;
use App\Support\DespachoAlistamientoEstado;
use App\Support\DespachoInventarioMatch;
use App\Support\FechaHoraLocalUi;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Throwable;

class DespachoFinalizarInventarioController extends Controller
{
    use ResuelveUsuarioVehiculoDespacho;

    /**
     * Da de baja en inventario local una fila por cada código despachado (id_producto más reciente)
     * y registra cabecera en historial de despachos.
     */
    public function __invoke(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'codigos' => ['required', 'array', 'min:1', 'max:500'],
            'codigos.*' => ['required', 'string', 'max:80'],
            'empresa' => ['nullable', 'string', 'max:512'],
            'conductor' => ['nullable', 'string', 'max:255'],
            'placa' => ['nullable', 'string', 'max:64'],
            'id_vehiculo_asignado' => ['nullable', 'integer', 'min:1'],
            'despacho_importacion_id' => ['nullable', 'integer', 'min:1'],
        ]);

        $codigosParaBaja = array_values(array_filter(array_map(
            static fn ($c): string => trim((string) $c),
            $validated['codigos']
        ), static fn (string $s): bool => $s !== ''));

        if ($codigosParaBaja === []) {
            return response()->json([
                'ok' => false,
                'message' => 'No se enviaron códigos válidos.',
            ], 422);
        }

        $idImportacion = isset($validated['despacho_importacion_id'])
            ? (int) $validated['despacho_importacion_id']
            : 0;

        $importacion = null;
        if ($idImportacion > 0) {
            $importacion = DespachoImportacion::query()->with('codigos')->find($idImportacion);
            if ($importacion === null) {
                return response()->json([
                    'ok' => false,
                    'message' => 'No se encontró la importación Excel indicada.',
                ], 422);
            }
            if ($importacion->estado === DespachoImportacion::ESTADO_CERRADO) {
                return response()->json([
                    'ok' => false,
                    'message' => 'Esa importación ya fue despachada.',
                ], 422);
            }

            $expectedRaw = [];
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
                if (DespachoInventarioMatch::findAvailableRow($codigo) !== null) {
                    $expectedRaw[] = $codigo;
                }
            }

            if ($expectedRaw === []) {
                return response()->json([
                    'ok' => false,
                    'message' => 'Ningún código de la importación tiene stock disponible en inventario local.',
                ], 422);
            }

            $validacion = $this->validarMultisetChecklist($expectedRaw, $codigosParaBaja, 'importación Excel');
            if ($validacion !== null) {
                return $validacion;
            }
        }

        $idVa = isset($validated['id_vehiculo_asignado'])
            ? (int) $validated['id_vehiculo_asignado']
            : 0;

        // Si viene el id sintético de alistamiento por Excel, recuperar la importación.
        if ($importacion === null && $idVa > 0) {
            $impIdDesdeVa = DespachoImportacion::idDesdeAlistamientoVehiculoId($idVa);
            if ($impIdDesdeVa !== null) {
                $importacion = DespachoImportacion::query()->with('codigos')->find($impIdDesdeVa);
                $idVa = 0;
            }
        } elseif ($idVa > 0 && DespachoImportacion::idDesdeAlistamientoVehiculoId($idVa) !== null) {
            // No tratar ids sintéticos de importación como vehículos Colbeef.
            $idVa = 0;
        }

        if ($importacion === null && $idVa > 0) {
            $consulta = app(DespachoParteProductoVehiculoConsulta::class);
            $username = $this->usernameVehiculoEfectivo($request);
            $expectedRaw = $consulta->idsProductoPendientes($idVa, $username, true);

            if ($expectedRaw === []) {
                return response()->json([
                    'ok' => false,
                    'message' => 'No hay pendientes Colbeef para ese vehículo o no coincide el filtro de usuario.',
                ], 422);
            }

            $validacion = $this->validarMultisetChecklist($expectedRaw, $codigosParaBaja, 'checklist Colbeef');
            if ($validacion !== null) {
                return $validacion;
            }
        }

        $notFound = [];
        $removed = 0;
        $despachoId = null;

        try {
            DB::transaction(function () use (
                $validated,
                $codigosParaBaja,
                $request,
                &$notFound,
                &$removed,
                &$despachoId,
                $idVa,
                $importacion
            ): void {
                $realizadoAt = now();
                $despacho = Despacho::query()->create([
                    'user_id' => $request->user()?->id,
                    'id_vehiculo_asignado' => $idVa > 0 ? $idVa : null,
                    'empresa' => $this->nullIfBlank($validated['empresa'] ?? null),
                    'conductor' => $this->nullIfBlank($validated['conductor'] ?? null),
                    'placa' => $this->nullIfBlank($validated['placa'] ?? null),
                    'realizado_at' => $realizadoAt,
                ]);

                foreach ($codigosParaBaja as $codigo) {
                    $row = DespachoInventarioMatch::findAvailableRow($codigo);

                    if ($row === null) {
                        $notFound[] = $codigo;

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

                    if ($importacion !== null) {
                        $importacion->estado = DespachoImportacion::ESTADO_CERRADO;
                        $importacion->despacho_id = $despachoId;
                        $importacion->save();
                    } else {
                        // Si despacharon las mismas lenguas por otro camino, cerrar el lote Excel.
                        DespachoImportacion::cerrarPendientesSinInventario(
                            $despachoId,
                            $this->nullIfBlank($validated['placa'] ?? null),
                        );
                    }
                }
            });
        } catch (Throwable $e) {
            report($e);

            return response()->json([
                'ok' => false,
                'message' => 'No se pudo actualizar el inventario local. Intente nuevamente.',
            ], 500);
        }

        if ($removed === 0) {
            return response()->json([
                'ok' => false,
                'removed' => 0,
                'not_found' => $notFound,
                'message' => 'Ningún código coincidía con el inventario local; no se aplicaron bajas.',
            ], 422);
        }

        $message = $removed === 1
            ? 'Se marcó como despachado 1 registro en el inventario local (no volverá a mostrarse ni al sincronizar con SIRT).'
            : "Se marcaron como despachados {$removed} registros en el inventario local (no volverán a mostrarse ni al sincronizar con SIRT).";

        if ($notFound !== []) {
            $slice = array_slice($notFound, 0, 15);
            $message .= ' Sin fila en inventario (no descontados): '.implode(', ', $slice);
            if (count($notFound) > 15) {
                $message .= '…';
            }
        }

        if ($despachoId) {
            $despachoAvisado = Despacho::query()->find($despachoId);
            // Misma cola que el Excel: si el lote tenía N° reservado, el aviso usa ese consecutivo.
            $numeroPrevisto = $importacion !== null ? (int) ($importacion->numero_previsto ?? 0) : 0;
            $numero = $numeroPrevisto > 0
                ? $numeroPrevisto
                : (int) Despacho::query()->where('id', '<=', $despachoId)->count();
            Cache::put('despacho.conformidad.aviso', [
                'id' => $despachoId,
                'numero' => $numero,
                'placa' => (string) ($despachoAvisado?->placa ?? ''),
                'conductor' => (string) ($despachoAvisado?->conductor ?? ''),
                'pdf_url' => route('entrega.conformidad.pdf', $despachoId),
                'realizado_at' => FechaHoraLocalUi::fechaHora(now(), 'H:i:s'),
                'ts' => now()->getTimestamp(),
            ], now()->addHours(6));

            if ($importacion !== null) {
                DespachoAlistamientoEstado::close($importacion->alistamientoVehiculoId());
            } elseif ($idVa > 0) {
                DespachoAlistamientoEstado::close($idVa);
            }
        }

        return response()->json([
            'ok' => true,
            'removed' => $removed,
            'not_found' => $notFound,
            'message' => $message,
            'despacho_id' => $despachoId,
            'conformidad_pdf_url' => $despachoId
                ? route('entrega.conformidad.pdf', $despachoId)
                : null,
            'conformidad_url' => route('entrega.conformidad'),
            'redirect_url' => ($importacion !== null || $idVa > 0) ? route('despacho.lenguas') : null,
        ]);
    }

    /**
     * @param  list<string>  $expectedRaw
     * @param  list<string>  $enviados
     */
    private function validarMultisetChecklist(array $expectedRaw, array $enviados, string $origenLabel): ?JsonResponse
    {
        $esp = DespachoInventarioMatch::multisetCanonicoGreedy($expectedRaw);
        $env = DespachoInventarioMatch::multisetCanonicoGreedy($enviados);

        if ($esp === false) {
            return response()->json([
                'ok' => false,
                'message' => 'Hay códigos del checklist sin stock disponible en inventario local (multiset esperado inválido).',
            ], 422);
        }

        if ($env === false) {
            return response()->json([
                'ok' => false,
                'message' => 'Algún código enviado no tiene coincidencia disponible en inventario local.',
            ], 422);
        }

        $freqEsp = array_count_values($esp);
        $freqEnv = array_count_values($env);
        foreach ($freqEsp as $codigo => $necesario) {
            if (($freqEnv[$codigo] ?? 0) < $necesario) {
                return response()->json([
                    'ok' => false,
                    'message' => "La lista debe incluir al menos todos los códigos del {$origenLabel} (mismas unidades e id de producto en inventario). Puede añadir códigos adicionales, pero no faltan del listado base.",
                ], 422);
            }
        }

        return null;
    }

    private function nullIfBlank(?string $value): ?string
    {
        $t = $value !== null ? trim($value) : '';

        return $t === '' ? null : $t;
    }
}
