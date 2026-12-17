<?php

namespace App\Http\Controllers\Inventario;

use App\Http\Controllers\Controller;
use App\Models\IngresoLenguaLocal;
use App\Services\Inventario\DestinoCambioRegistrar;
use App\Support\DespachoCodigoBarras;
use App\Support\DespachoInventarioMatch;
use App\Support\VencimientoLengua;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class CambiosDestinosController extends Controller
{
    private const LISTADO_LIMIT = 500;

    public function __construct(
        protected DestinoCambioRegistrar $destinoCambioRegistrar,
    ) {}

    public function index(Request $request): View
    {
        $idProducto = substr($request->string('id_producto')->trim()->toString(), 0, 80);
        $idProducto = preg_replace('/[\x{200B}-\x{200D}\x{FEFF}]/u', '', $idProducto) ?? '';
        $idProducto = str_replace(['–', '—', '−'], '-', $idProducto);
        $propietario = substr($request->string('propietario')->trim()->toString(), 0, 200);
        $programacion = substr($request->string('programacion')->trim()->toString(), 0, 12);
        if ($programacion !== '' && $programacion !== 'sin' && ! in_array($programacion, InventarioLenguasController::PROGRAMACIONES, true)) {
            $programacion = '';
        }
        $soloAdicionales = $request->boolean('solo_adicionales');
        $soloSalidas = $request->boolean('solo_salidas');
        $porVencer = $request->boolean('por_vencer');
        $vencidas = $request->boolean('vencidas');
        if ($vencidas) {
            $porVencer = false;
        } elseif ($porVencer) {
            $vencidas = false;
        }

        $filtrosActivos = $idProducto !== ''
            || $propietario !== ''
            || $programacion !== ''
            || $soloAdicionales
            || $soloSalidas
            || $porVencer
            || $vencidas;

        $rows = collect();
        $totalCoincidencias = 0;
        $listadoLimitado = false;

        if ($filtrosActivos) {
            $op = $this->likeOperator();
            $rangoPorVencer = VencimientoLengua::rangoFechaRegistroPorVencer();
            $vencidasAntesDe = VencimientoLengua::fechaRegistroVencidasAntesDe();

            $patProp = '%'.$propietario.'%';

            $query = IngresoLenguaLocal::query()
                ->sinDespachar()
                ->when($idProducto !== '', fn ($q) => $this->applyIdProductoFlexibleFilter($q, $op, $idProducto))
                ->when($propietario !== '', fn ($q) => $q->where('propietario', $op, $patProp))
                ->when($programacion !== '', function ($q) use ($programacion): void {
                    if ($programacion === 'sin') {
                        $q->where(function ($w): void {
                            $w->whereNull('programacion')->orWhere('programacion', '');
                        });
                    } else {
                        $q->where('programacion', $programacion);
                    }
                })
                ->when($soloAdicionales, fn ($q) => $q->where('es_adicional', true))
                ->when($soloSalidas, fn ($q) => $q->where('es_salida', true))
                ->when($porVencer, function ($q) use ($rangoPorVencer): void {
                    // Vencen hoy/mañana ≡ fecha_registro entre hoy−4 y hoy−3 (zona operación).
                    // whereDate evita fallos de DATEDIFF/DATE_ADD por timezone de MySQL en el server.
                    $q->whereNotNull('fecha_registro')
                        ->whereDate('fecha_registro', '>=', $rangoPorVencer['desde'])
                        ->whereDate('fecha_registro', '<=', $rangoPorVencer['hasta']);
                })
                ->when($vencidas, function ($q) use ($vencidasAntesDe): void {
                    $q->whereNotNull('fecha_registro')
                        ->whereDate('fecha_registro', '<', $vencidasAntesDe);
                });

            $totalCoincidencias = (clone $query)->count();

            $query
                ->orderByDesc('es_adicional')
                ->orderByDesc('es_salida')
                ->orderByDesc('imported_at')
                ->orderByDesc('id');

            // Próximas a vencer / vencidas: listar todas. Otros filtros: tope de seguridad.
            if (! $porVencer && ! $vencidas) {
                $listadoLimitado = $totalCoincidencias > self::LISTADO_LIMIT;
                $query->limit(self::LISTADO_LIMIT);
            }

            $rows = $query->get();
        }

        // Con próximas a vencer / vencidas: solo dueños de ese listado. Sin eso: todos los disponibles.
        $propietariosOpciones = $this->propietariosDisponibles(
            $idProducto,
            $soloAdicionales,
            $soloSalidas,
            $porVencer,
            $vencidas,
        );
        if ($propietario !== '' && ! in_array($propietario, $propietariosOpciones, true)) {
            array_unshift($propietariosOpciones, $propietario);
        }

        return view('cambios-destinos', [
            'rows' => $rows,
            'filters' => [
                'id_producto' => $idProducto,
                'propietario' => $propietario,
                'programacion' => $programacion,
                'solo_adicionales' => $soloAdicionales,
                'solo_salidas' => $soloSalidas,
                'por_vencer' => $porVencer,
                'vencidas' => $vencidas,
            ],
            'propietariosOpciones' => $propietariosOpciones,
            'filtrosActivos' => $filtrosActivos,
            'listadoLimit' => self::LISTADO_LIMIT,
            'totalCoincidencias' => $totalCoincidencias,
            'listadoLimitado' => $listadoLimitado,
        ]);
    }

    public function update(Request $request, IngresoLenguaLocal $ingreso): RedirectResponse
    {
        if ($ingreso->despachado_at !== null) {
            return redirect()
                ->route('cambios.destinos', $this->redirectQuery($request))
                ->with('cambios_destinos_error', 'Esa lengua ya fue despachada; no puede modificarse el destino desde aquí.');
        }

        $validated = $request->validate([
            'destino' => ['nullable', 'string', 'max:60000'],
            'id_producto' => ['nullable', 'string', 'max:80'],
            'propietario' => ['nullable', 'string', 'max:200'],
            'programacion' => ['nullable', 'string', 'max:12'],
            'solo_adicionales' => ['nullable', 'boolean'],
            'solo_salidas' => ['nullable', 'boolean'],
            'por_vencer' => ['nullable', 'boolean'],
            'vencidas' => ['nullable', 'boolean'],
        ]);

        $destino = $validated['destino'] ?? null;
        if (is_string($destino)) {
            $destino = trim($destino);
            $destino = $destino === '' ? null : $destino;
        }

        $anterior = $ingreso->destino;
        $ingreso->update([
            'destino' => $destino,
            'destino_local' => true,
        ]);
        $this->destinoCambioRegistrar->registrar(
            $ingreso,
            $anterior !== null ? (string) $anterior : null,
            $destino,
            DestinoCambioRegistrar::ORIGEN_MANUAL,
            $request->user()?->id,
        );

        return redirect()
            ->route('cambios.destinos', $this->redirectQueryFromValidated($validated))
            ->with('cambios_destinos_ok', 'Destino actualizado correctamente.');
    }

    public function bulkUpdate(Request $request): RedirectResponse
    {
        return $this->guardarCambios($request);
    }

    /**
     * Guarda en un solo paso: destinos editados + cambios de ADI. + cambios de SAL.
     */
    public function guardarCambios(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'destinos' => ['nullable', 'array', 'max:10000'],
            'destinos.*' => ['nullable', 'string', 'max:60000'],
            'adicionales' => ['nullable', 'array', 'max:10000'],
            'adicionales.*' => ['nullable', 'in:0,1'],
            'salidas' => ['nullable', 'array', 'max:10000'],
            'salidas.*' => ['nullable', 'in:0,1'],
            'id_producto' => ['nullable', 'string', 'max:80'],
            'propietario' => ['nullable', 'string', 'max:200'],
            'programacion' => ['nullable', 'string', 'max:12'],
            'solo_adicionales' => ['nullable', 'boolean'],
            'solo_salidas' => ['nullable', 'boolean'],
            'por_vencer' => ['nullable', 'boolean'],
            'vencidas' => ['nullable', 'boolean'],
        ]);

        $destinos = is_array($validated['destinos'] ?? null) ? $validated['destinos'] : [];
        $adicionales = is_array($validated['adicionales'] ?? null) ? $validated['adicionales'] : [];
        $salidas = is_array($validated['salidas'] ?? null) ? $validated['salidas'] : [];

        if ($destinos === [] && $adicionales === [] && $salidas === []) {
            return redirect()
                ->route('cambios.destinos', $this->redirectQueryFromValidated($validated))
                ->with('cambios_destinos_error', 'No hay cambios para guardar.');
        }

        $destinosOk = 0;
        $adiMarcar = 0;
        $adiQuitar = 0;
        $salMarcar = 0;
        $salQuitar = 0;
        $omitidos = 0;

        DB::transaction(function () use (
            $destinos,
            $adicionales,
            $salidas,
            &$destinosOk,
            &$adiMarcar,
            &$adiQuitar,
            &$salMarcar,
            &$salQuitar,
            &$omitidos,
        ): void {
            foreach ($destinos as $id => $destinoRaw) {
                $id = (int) $id;
                if ($id <= 0) {
                    continue;
                }
                $destino = is_string($destinoRaw) ? trim($destinoRaw) : '';
                $destino = $destino === '' ? null : $destino;

                $ingreso = IngresoLenguaLocal::query()->sinDespachar()->whereKey($id)->first();
                if ($ingreso === null) {
                    $omitidos++;

                    continue;
                }

                $actual = $ingreso->destino !== null ? trim((string) $ingreso->destino) : null;
                $actual = $actual === '' ? null : $actual;
                if ($actual === $destino) {
                    continue;
                }

                $ingreso->update([
                    'destino' => $destino,
                    'destino_local' => true,
                ]);
                $this->destinoCambioRegistrar->registrar(
                    $ingreso,
                    $actual,
                    $destino,
                    DestinoCambioRegistrar::ORIGEN_MANUAL,
                );
                $destinosOk++;
            }

            foreach ($adicionales as $id => $valor) {
                $id = (int) $id;
                if ($id <= 0) {
                    continue;
                }
                $marcar = (string) $valor === '1';
                $ingreso = IngresoLenguaLocal::query()->sinDespachar()->whereKey($id)->first();
                if ($ingreso === null) {
                    $omitidos++;

                    continue;
                }
                if ((bool) $ingreso->es_adicional === $marcar) {
                    continue;
                }
                $antes = (bool) $ingreso->es_adicional;
                $ingreso->update(['es_adicional' => $marcar]);
                $this->destinoCambioRegistrar->registrarEtiqueta(
                    $ingreso,
                    DestinoCambioRegistrar::TIPO_ADICIONAL,
                    $antes,
                    $marcar,
                );
                if ($marcar) {
                    $adiMarcar++;
                } else {
                    $adiQuitar++;
                }
            }

            foreach ($salidas as $id => $valor) {
                $id = (int) $id;
                if ($id <= 0) {
                    continue;
                }
                $marcar = (string) $valor === '1';
                $ingreso = IngresoLenguaLocal::query()->sinDespachar()->whereKey($id)->first();
                if ($ingreso === null) {
                    $omitidos++;

                    continue;
                }
                if ((bool) $ingreso->es_salida === $marcar) {
                    continue;
                }
                $antes = (bool) $ingreso->es_salida;
                $ingreso->update(['es_salida' => $marcar]);
                $this->destinoCambioRegistrar->registrarEtiqueta(
                    $ingreso,
                    DestinoCambioRegistrar::TIPO_SALIDA,
                    $antes,
                    $marcar,
                );
                if ($marcar) {
                    $salMarcar++;
                } else {
                    $salQuitar++;
                }
            }
        });

        $query = $this->redirectQueryFromValidated($validated);
        $total = $destinosOk + $adiMarcar + $adiQuitar + $salMarcar + $salQuitar;

        if ($total === 0) {
            $msg = 'No había cambios distintos a los ya guardados.';
            if ($omitidos > 0) {
                $msg .= " ({$omitidos} fila(s) no disponibles o ya despachadas.)";
            }

            return redirect()
                ->route('cambios.destinos', $query)
                ->with('cambios_destinos_error', $msg);
        }

        $partes = [];
        if ($destinosOk > 0) {
            $partes[] = $destinosOk === 1 ? '1 destino' : "{$destinosOk} destinos";
        }
        if ($adiMarcar > 0) {
            $partes[] = $adiMarcar === 1 ? '1 ADI. marcada' : "{$adiMarcar} ADI. marcadas";
        }
        if ($adiQuitar > 0) {
            $partes[] = $adiQuitar === 1 ? '1 ADI. quitada' : "{$adiQuitar} ADI. quitadas";
        }
        if ($salMarcar > 0) {
            $partes[] = $salMarcar === 1 ? '1 SAL. marcada' : "{$salMarcar} SAL. marcadas";
        }
        if ($salQuitar > 0) {
            $partes[] = $salQuitar === 1 ? '1 SAL. quitada' : "{$salQuitar} SAL. quitadas";
        }

        $msg = 'Cambios aplicados: '.implode(', ', $partes).'.';
        if ($omitidos > 0) {
            $msg .= " Se omitieron {$omitidos} fila(s) no disponibles.";
        }

        return redirect()
            ->route('cambios.destinos', $query)
            ->with('cambios_destinos_ok', $msg);
    }

    /**
     * Escanea / escribe un código y lo marca (o desmarca) como adicional en inventario disponible.
     */
    public function marcarAdicional(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'codigo' => ['required', 'string', 'max:120'],
            'accion' => ['nullable', 'in:marcar,desmarcar'],
            'id_producto' => ['nullable', 'string', 'max:80'],
            'propietario' => ['nullable', 'string', 'max:200'],
            'programacion' => ['nullable', 'string', 'max:12'],
            'solo_adicionales' => ['nullable', 'boolean'],
            'solo_salidas' => ['nullable', 'boolean'],
            'por_vencer' => ['nullable', 'boolean'],
            'vencidas' => ['nullable', 'boolean'],
        ]);

        $accion = $validated['accion'] ?? 'marcar';
        $marcar = $accion !== 'desmarcar';
        $codigo = trim((string) $validated['codigo']);
        $codigo = preg_replace('/[\x{200B}-\x{200D}\x{FEFF}]/u', '', $codigo) ?? '';
        $codigo = DespachoInventarioMatch::normalizarGuionesIdProducto($codigo);

        $query = $this->redirectQueryFromValidated($validated);

        if ($codigo === '') {
            return redirect()
                ->route('cambios.destinos', $query)
                ->with('cambios_destinos_error', 'Indique un código de producto para marcar como adicional.');
        }

        $ingreso = DespachoInventarioMatch::findAvailableRow($codigo);

        if ($ingreso === null) {
            return redirect()
                ->route('cambios.destinos', $query + ['id_producto' => $codigo])
                ->with(
                    'cambios_destinos_error',
                    "No hay inventario disponible (sin despachar) para el código «{$codigo}»."
                );
        }

        if ((bool) $ingreso->es_adicional === $marcar) {
            $msg = $marcar
                ? "«{$ingreso->id_producto}» ya estaba marcado como adicional."
                : "«{$ingreso->id_producto}» no tenía marca de adicional.";

            return redirect()
                ->route('cambios.destinos', $query + ['id_producto' => (string) $ingreso->id_producto])
                ->with('cambios_destinos_ok', $msg);
        }

        $antes = (bool) $ingreso->es_adicional;
        $ingreso->update(['es_adicional' => $marcar]);
        $this->destinoCambioRegistrar->registrarEtiqueta(
            $ingreso,
            DestinoCambioRegistrar::TIPO_ADICIONAL,
            $antes,
            $marcar,
        );

        $msg = $marcar
            ? "Código «{$ingreso->id_producto}» marcado como adicional."
            : "Se quitó la marca de adicional a «{$ingreso->id_producto}».";

        return redirect()
            ->route('cambios.destinos', $query + ['id_producto' => (string) $ingreso->id_producto])
            ->with('cambios_destinos_ok', $msg);
    }

    /**
     * Marca o desmarca varios IDs del listado como adicionales.
     */
    public function bulkAdicionales(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1', 'max:500'],
            'ids.*' => ['integer', 'min:1'],
            'accion' => ['required', 'in:marcar,desmarcar'],
            'id_producto' => ['nullable', 'string', 'max:80'],
            'propietario' => ['nullable', 'string', 'max:200'],
            'programacion' => ['nullable', 'string', 'max:12'],
            'solo_adicionales' => ['nullable', 'boolean'],
            'solo_salidas' => ['nullable', 'boolean'],
            'por_vencer' => ['nullable', 'boolean'],
            'vencidas' => ['nullable', 'boolean'],
        ]);

        $marcar = $validated['accion'] === 'marcar';
        $ids = array_values(array_unique(array_map('intval', $validated['ids'])));
        $query = $this->redirectQueryFromValidated($validated);

        $filas = IngresoLenguaLocal::query()
            ->sinDespachar()
            ->whereIn('id', $ids)
            ->where('es_adicional', '!=', $marcar)
            ->get();

        $updated = 0;
        DB::transaction(function () use ($filas, $marcar, &$updated): void {
            foreach ($filas as $ingreso) {
                $antes = (bool) $ingreso->es_adicional;
                $ingreso->update(['es_adicional' => $marcar]);
                $this->destinoCambioRegistrar->registrarEtiqueta(
                    $ingreso,
                    DestinoCambioRegistrar::TIPO_ADICIONAL,
                    $antes,
                    $marcar,
                );
                $updated++;
            }
        });

        if ($updated === 0) {
            return redirect()
                ->route('cambios.destinos', $query)
                ->with(
                    'cambios_destinos_error',
                    $marcar
                        ? 'Ninguna fila seleccionada cambió (ya estaban como adicionales o no están disponibles).'
                        : 'Ninguna fila seleccionada tenía marca de adicional (o no están disponibles).'
                );
        }

        $msg = $marcar
            ? ($updated === 1
                ? 'Se marcó 1 código como adicional.'
                : "Se marcaron {$updated} códigos como adicionales.")
            : ($updated === 1
                ? 'Se quitó la marca de adicional a 1 código.'
                : "Se quitó la marca de adicional a {$updated} códigos.");

        return redirect()
            ->route('cambios.destinos', $query)
            ->with('cambios_destinos_ok', $msg);
    }

    /**
     * Marca o desmarca varios IDs del listado como salida.
     */
    public function bulkSalidas(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1', 'max:500'],
            'ids.*' => ['integer', 'min:1'],
            'accion' => ['required', 'in:marcar,desmarcar'],
            'id_producto' => ['nullable', 'string', 'max:80'],
            'propietario' => ['nullable', 'string', 'max:200'],
            'programacion' => ['nullable', 'string', 'max:12'],
            'solo_adicionales' => ['nullable', 'boolean'],
            'solo_salidas' => ['nullable', 'boolean'],
            'por_vencer' => ['nullable', 'boolean'],
            'vencidas' => ['nullable', 'boolean'],
        ]);

        $marcar = $validated['accion'] === 'marcar';
        $ids = array_values(array_unique(array_map('intval', $validated['ids'])));
        $query = $this->redirectQueryFromValidated($validated);

        $filas = IngresoLenguaLocal::query()
            ->sinDespachar()
            ->whereIn('id', $ids)
            ->where('es_salida', '!=', $marcar)
            ->get();

        $updated = 0;
        DB::transaction(function () use ($filas, $marcar, &$updated): void {
            foreach ($filas as $ingreso) {
                $antes = (bool) $ingreso->es_salida;
                $ingreso->update(['es_salida' => $marcar]);
                $this->destinoCambioRegistrar->registrarEtiqueta(
                    $ingreso,
                    DestinoCambioRegistrar::TIPO_SALIDA,
                    $antes,
                    $marcar,
                );
                $updated++;
            }
        });

        if ($updated === 0) {
            return redirect()
                ->route('cambios.destinos', $query)
                ->with(
                    'cambios_destinos_error',
                    $marcar
                        ? 'Ninguna fila seleccionada cambió (ya estaban como salida o no están disponibles).'
                        : 'Ninguna fila seleccionada tenía marca de salida (o no están disponibles).'
                );
        }

        $msg = $marcar
            ? ($updated === 1
                ? 'Se marcó 1 código como salida.'
                : "Se marcaron {$updated} códigos como salida.")
            : ($updated === 1
                ? 'Se quitó la marca de salida a 1 código.'
                : "Se quitó la marca de salida a {$updated} códigos.");

        return redirect()
            ->route('cambios.destinos', $query)
            ->with('cambios_destinos_ok', $msg);
    }

    /**
     * @param  Builder<IngresoLenguaLocal>  $query
     */
    private function applyIdProductoFlexibleFilter(Builder $query, string $op, string $idProducto): void
    {
        $patterns = [];

        $push = function (string $literal) use (&$patterns): void {
            $literal = trim($literal);
            if ($literal === '') {
                return;
            }
            $p = '%'.$literal.'%';
            if (! in_array($p, $patterns, true)) {
                $patterns[] = $p;
            }
        };

        $push($idProducto);

        foreach (['–', '—', '−'] as $dash) {
            if (str_contains($idProducto, '-')) {
                $push(str_replace('-', $dash, $idProducto));
            }
        }

        $compact = preg_replace('/[\s\-\/_.]+/', '', $idProducto) ?? '';
        if ($compact !== '' && $compact !== $idProducto) {
            $push($compact);
        }

        $digits = preg_replace('/\D/', '', $idProducto) ?? '';
        if ($digits !== '' && strlen($digits) >= 3) {
            $push($digits);
        }

        $norm = DespachoCodigoBarras::normalizarIdProducto($idProducto);
        if ($norm !== '' && $norm !== $idProducto) {
            $push($norm);
        }
        $normCompact = preg_replace('/[\s\-\/_.]+/', '', $norm) ?? '';
        if ($normCompact !== '' && $normCompact !== $norm) {
            $push($normCompact);
        }

        $query->where(function (Builder $w) use ($op, $patterns): void {
            foreach ($patterns as $i => $pat) {
                if ($i === 0) {
                    $w->where('id_producto', $op, $pat);
                } else {
                    $w->orWhere('id_producto', $op, $pat);
                }
            }
        });
    }

    private function likeOperator(): string
    {
        return DB::getDriverName() === 'pgsql' ? 'ilike' : 'like';
    }

    /**
     * @return array{id_producto?: string, propietario?: string, solo_adicionales?: int, solo_salidas?: int, por_vencer?: int, vencidas?: int}
     */
    private function redirectQuery(Request $request): array
    {
        return $this->redirectQueryFromValidated([
            'id_producto' => $request->input('id_producto'),
            'propietario' => $request->input('propietario'),
            'programacion' => $request->input('programacion'),
            'solo_adicionales' => $request->boolean('solo_adicionales'),
            'solo_salidas' => $request->boolean('solo_salidas'),
            'por_vencer' => $request->boolean('por_vencer'),
            'vencidas' => $request->boolean('vencidas'),
        ]);
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array{id_producto?: string, propietario?: string, solo_adicionales?: int, solo_salidas?: int, por_vencer?: int, vencidas?: int}
     */
    private function redirectQueryFromValidated(array $validated): array
    {
        $query = [
            'id_producto' => (string) ($validated['id_producto'] ?? ''),
            'propietario' => (string) ($validated['propietario'] ?? ''),
        ];

        $programacion = trim((string) ($validated['programacion'] ?? ''));
        if ($programacion !== '') {
            $query['programacion'] = $programacion;
        }

        if (! empty($validated['solo_adicionales'])) {
            $query['solo_adicionales'] = 1;
        }
        if (! empty($validated['solo_salidas'])) {
            $query['solo_salidas'] = 1;
        }
        if (! empty($validated['vencidas'])) {
            $query['vencidas'] = 1;
        } elseif (! empty($validated['por_vencer'])) {
            $query['por_vencer'] = 1;
        }

        return $query;
    }

    /**
     * Propietarios para el datalist. Si hay filtro de próximas a vencer o vencidas,
     * solo dueños con lenguas en ese subconjunto (sin aplicar el filtro de propietario).
     *
     * @return list<string>
     */
    private function propietariosDisponibles(
        string $idProducto = '',
        bool $soloAdicionales = false,
        bool $soloSalidas = false,
        bool $porVencer = false,
        bool $vencidas = false,
    ): array {
        $op = $this->likeOperator();
        $rangoPorVencer = VencimientoLengua::rangoFechaRegistroPorVencer();
        $vencidasAntesDe = VencimientoLengua::fechaRegistroVencidasAntesDe();

        $query = IngresoLenguaLocal::query()
            ->sinDespachar()
            ->whereNotNull('propietario')
            ->where('propietario', '!=', '');

        if ($porVencer || $vencidas) {
            $query
                ->when($idProducto !== '', fn ($q) => $this->applyIdProductoFlexibleFilter($q, $op, $idProducto))
                ->when($soloAdicionales, fn ($q) => $q->where('es_adicional', true))
                ->when($soloSalidas, fn ($q) => $q->where('es_salida', true))
                ->when($porVencer, function ($q) use ($rangoPorVencer): void {
                    $q->whereNotNull('fecha_registro')
                        ->whereDate('fecha_registro', '>=', $rangoPorVencer['desde'])
                        ->whereDate('fecha_registro', '<=', $rangoPorVencer['hasta']);
                })
                ->when($vencidas, function ($q) use ($vencidasAntesDe): void {
                    $q->whereNotNull('fecha_registro')
                        ->whereDate('fecha_registro', '<', $vencidasAntesDe);
                });
        }

        return $query
            ->distinct()
            ->orderBy('propietario')
            ->limit(2000)
            ->pluck('propietario')
            ->map(static fn ($v): string => trim((string) $v))
            ->filter(static fn (string $v): bool => $v !== '')
            ->unique()
            ->values()
            ->all();
    }
}
