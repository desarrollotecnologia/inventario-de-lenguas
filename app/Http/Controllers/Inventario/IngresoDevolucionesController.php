<?php

namespace App\Http\Controllers\Inventario;

use App\Http\Controllers\Controller;
use App\Models\DespachoOperadorPlaca;
use App\Models\IngresoLenguaLocal;
use App\Services\Inventario\DestinoCambioRegistrar;
use App\Services\Inventario\DevolucionVehiculoConsultaSirt;
use App\Support\DespachoInventarioMatch;
use App\Support\VencimientoLengua;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Ingreso manual de devoluciones al inventario local.
 *
 * Flujo: operador/placa (catálogo despacho), conductor (lookup SIRT), motivo obligatorio
 * y códigos con preview de vida útil. Marca es_devolucion + meta devolucion_*.
 *
 * @see docs/inventario/ingreso-devoluciones.md
 */
class IngresoDevolucionesController extends Controller
{
    public function __construct(
        protected DevolucionVehiculoConsultaSirt $consulta,
        protected DestinoCambioRegistrar $destinoCambioRegistrar,
    ) {}

    public function index(): View
    {
        $filas = DespachoOperadorPlaca::filasParaDespacho();
        if ($filas === []) {
            $filas = config('despacho_operadores_placas.filas', []);
        }

        return view('ingreso-devoluciones', [
            'operador' => old('operador', ''),
            'placa' => old('placa', ''),
            'conductor' => old('conductor', ''),
            'motivo' => old('motivo', ''),
            'operadorPlacaFilas' => $filas,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'operador' => ['nullable', 'string', 'max:255'],
            'placa' => ['nullable', 'string', 'max:64'],
            'conductor' => ['nullable', 'string', 'max:255'],
            'motivo' => ['required', 'string', 'max:500'],
            'codigos' => ['required', 'array', 'min:1', 'max:200'],
            'codigos.*' => ['required', 'string', 'max:120'],
        ], [
            'motivo.required' => 'Indique el motivo de la devolución.',
        ]);

        $operador = trim((string) ($validated['operador'] ?? ''));
        $placa = trim((string) ($validated['placa'] ?? ''));
        $conductor = trim((string) ($validated['conductor'] ?? ''));
        $motivo = trim((string) ($validated['motivo'] ?? ''));

        $codigos = [];
        foreach ($validated['codigos'] as $raw) {
            $c = trim((string) $raw);
            $c = preg_replace('/[\x{200B}-\x{200D}\x{FEFF}]/u', '', $c) ?? '';
            $c = DespachoInventarioMatch::normalizarGuionesIdProducto($c);
            if ($c !== '') {
                $codigos[$c] = true;
            }
        }
        $codigos = array_keys($codigos);

        if ($codigos === []) {
            return redirect()
                ->route('inventario.devoluciones')
                ->withInput()
                ->with('devoluciones_error', 'Indique al menos un código de producto.');
        }

        $ok = 0;
        $reabiertos = 0;
        $creados = 0;
        $fallidos = [];
        $ahora = now();

        $metaDevolucion = [
            'es_devolucion' => true,
            'id_vehiculo_asignado_devolucion' => null,
            'devolucion_ingresado_at' => $ahora,
            'devolucion_operador' => $operador !== '' ? $operador : null,
            'devolucion_placa' => $placa !== '' ? $placa : null,
            'devolucion_conductor' => $conductor !== '' ? $conductor : null,
            'devolucion_motivo' => $motivo !== '' ? $motivo : null,
        ];

        DB::transaction(function () use (
            $codigos,
            $metaDevolucion,
            $ahora,
            $request,
            &$ok,
            &$reabiertos,
            &$creados,
            &$fallidos,
        ): void {
            foreach ($codigos as $codigo) {
                $local = IngresoLenguaLocal::query()
                    ->where('id_producto', $codigo)
                    ->orderByRaw('CASE WHEN despachado_at IS NULL THEN 0 ELSE 1 END')
                    ->orderByDesc('id')
                    ->first();

                if ($local === null) {
                    $keys = DespachoInventarioMatch::matchKeysForProductId($codigo);
                    if ($keys !== []) {
                        $local = IngresoLenguaLocal::query()
                            ->whereIn('id_producto', $keys)
                            ->orderByRaw('CASE WHEN despachado_at IS NULL THEN 0 ELSE 1 END')
                            ->orderByDesc('id')
                            ->first();
                    }
                }

                if ($local !== null) {
                    $eraDespachado = $local->despachado_at !== null;
                    $local->update(array_merge($metaDevolucion, [
                        'despachado_at' => null,
                        'despacho_id' => null,
                        'desposte_id' => null,
                    ]));
                    $ok++;
                    if ($eraDespachado) {
                        $reabiertos++;
                    }

                    continue;
                }

                $sirt = $this->consulta->datosProductoParaInventario($codigo);
                if ($sirt === null) {
                    $fallidos[] = $codigo;

                    continue;
                }

                $existeIns = IngresoLenguaLocal::query()
                    ->where('insensibilizacion_id', $sirt['insensibilizacion_id'])
                    ->first();

                if ($existeIns !== null) {
                    $eraDespachado = $existeIns->despachado_at !== null;
                    $destinoAnterior = $existeIns->destino;
                    $destinoNuevo = $existeIns->destino_local ? $existeIns->destino : $sirt['destino'];
                    $existeIns->update(array_merge($metaDevolucion, [
                        'id_producto' => $sirt['id_producto'],
                        'fecha_registro' => $sirt['fecha_registro'],
                        'hora_registro' => $sirt['hora_registro'],
                        'propietario' => $sirt['propietario'],
                        'destino' => $destinoNuevo,
                        'peso' => $sirt['peso'],
                        'fecha_turno_referencia' => $sirt['fecha_registro'] ?? Carbon::now(VencimientoLengua::zona())->toDateString(),
                        'despachado_at' => null,
                        'despacho_id' => null,
                        'desposte_id' => null,
                        'imported_at' => $ahora,
                        'user_id' => $request->user()?->id,
                    ]));
                    if (! $existeIns->destino_local) {
                        $this->destinoCambioRegistrar->registrar(
                            $existeIns,
                            $destinoAnterior !== null ? (string) $destinoAnterior : null,
                            $destinoNuevo !== null ? (string) $destinoNuevo : null,
                            DestinoCambioRegistrar::ORIGEN_DEVOLUCION,
                            $request->user()?->id,
                        );
                    }
                    $ok++;
                    if ($eraDespachado) {
                        $reabiertos++;
                    }

                    continue;
                }

                $creado = IngresoLenguaLocal::query()->create(array_merge($metaDevolucion, [
                    'insensibilizacion_id' => $sirt['insensibilizacion_id'],
                    'id_producto' => $sirt['id_producto'],
                    'fecha_registro' => $sirt['fecha_registro'],
                    'hora_registro' => $sirt['hora_registro'],
                    'propietario' => $sirt['propietario'],
                    'destino' => $sirt['destino'],
                    'destino_local' => false,
                    'es_adicional' => false,
                    'es_salida' => false,
                    'peso' => $sirt['peso'],
                    'fecha_turno_referencia' => $sirt['fecha_registro'] ?? Carbon::now(VencimientoLengua::zona())->toDateString(),
                    'imported_at' => $ahora,
                    'user_id' => $request->user()?->id,
                ]));
                $this->destinoCambioRegistrar->registrar(
                    $creado,
                    null,
                    $sirt['destino'] !== null ? (string) $sirt['destino'] : null,
                    DestinoCambioRegistrar::ORIGEN_DEVOLUCION,
                    $request->user()?->id,
                );
                $ok++;
                $creados++;
            }
        });

        if ($ok === 0) {
            $msg = 'No se pudo ingresar ningún código.';
            if ($fallidos !== []) {
                $msg .= ' No encontrados en inventario ni SIRT: '.implode(', ', array_slice($fallidos, 0, 8));
                if (count($fallidos) > 8) {
                    $msg .= '…';
                }
            }

            return redirect()
                ->route('inventario.devoluciones')
                ->withInput()
                ->with('devoluciones_error', $msg);
        }

        $partes = ["{$ok} código(s) ingresado(s) como devolución"];
        if ($reabiertos > 0) {
            $partes[] = "{$reabiertos} reabierto(s) desde despachado";
        }
        if ($creados > 0) {
            $partes[] = "{$creados} nuevo(s) desde datos de producto";
        }
        if ($fallidos !== []) {
            $partes[] = count($fallidos).' omitido(s)';
        }

        return redirect()
            ->route('inventario.devoluciones')
            ->with('devoluciones_ok', implode(' · ', $partes).'.');
    }

    public function previewCodigo(Request $request): JsonResponse
    {
        $codigo = DespachoInventarioMatch::normalizarGuionesIdProducto(
            substr($request->string('codigo')->trim()->toString(), 0, 120),
        );
        if ($codigo === '') {
            return response()->json(['ok' => false, 'message' => 'Código vacío.']);
        }

        $local = IngresoLenguaLocal::query()
            ->where('id_producto', $codigo)
            ->orderByDesc('id')
            ->first();

        $fecha = $local?->fecha_registro;
        $destino = $local?->destino;
        $estadoLocal = $local === null
            ? 'nuevo'
            : ($local->despachado_at === null ? 'disponible' : 'despachado');

        if ($fecha === null) {
            $sirt = $this->consulta->datosProductoParaInventario($codigo);
            if ($sirt === null) {
                return response()->json([
                    'ok' => false,
                    'message' => 'Código no encontrado en inventario local ni en SIRT.',
                    'codigo' => $codigo,
                ]);
            }
            $fecha = $sirt['fecha_registro'] !== null
                ? Carbon::parse($sirt['fecha_registro'], VencimientoLengua::zona())
                : null;
            $destino = $sirt['destino'];
            $estadoLocal = $estadoLocal === 'nuevo' ? 'sirt' : $estadoLocal;
        }

        $dias = VencimientoLengua::diasHastaVencimiento($fecha);

        return response()->json([
            'ok' => true,
            'codigo' => $codigo,
            'estado_local' => $estadoLocal,
            'fecha_registro' => $fecha?->format('Y-m-d'),
            'fecha_vencimiento' => VencimientoLengua::fechaVencimientoTexto($fecha),
            'vida_util' => VencimientoLengua::diasHastaVencimientoTexto($fecha),
            'vencido' => $dias !== null && $dias < 0,
            'por_vencer' => $dias !== null && $dias >= 0 && $dias <= 1,
            'destino' => $destino,
        ]);
    }
}
