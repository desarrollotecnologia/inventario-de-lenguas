<?php

namespace App\Services\Inventario;

use App\Models\DecomisoManual;
use App\Models\Despacho;
use App\Models\Desposte;
use App\Models\DestinoCambio;
use App\Models\IngresoLenguaLocal;
use App\Services\IngresosLenguas\IngresosLenguasConsultaSirt;
use App\Support\DespachoInventarioMatch;
use App\Support\PesoFormatter;
use App\Support\VencimientoLengua;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Reconstruye ficha + timeline + serie de días en cava de un código
 * a partir del estado actual en réplica local y la bitácora de destinos.
 */
final class HistorialLenguaConsulta
{
    public function __construct(
        protected IngresosLenguasConsultaSirt $consultaSirt,
    ) {}

    /**
     * @return array{
     *     encontrado: bool,
     *     query: string,
     *     resumen: ?array<string, mixed>,
     *     eventos: list<array<string, mixed>>,
     *     serie_cava: list<array{fecha: string, dia_nombre: string, dia_corto: string, etiqueta: string, dias_en_cava: int}>,
     *     sugerencias: list<array{id_producto: string, estado: string}>
     * }
     */
    public function consultar(string $rawQuery): array
    {
        $query = trim($rawQuery);
        if ($query === '') {
            return [
                'encontrado' => false,
                'query' => '',
                'resumen' => null,
                'eventos' => [],
                'serie_cava' => [],
                'sugerencias' => [],
            ];
        }

        $keys = $this->clavesBusqueda($query);
        $rows = IngresoLenguaLocal::query()
            ->whereIn('id_producto', $keys)
            ->with(['despacho.user', 'desposte.user', 'user'])
            ->orderByDesc('id')
            ->get();

        if ($rows->isEmpty()) {
            // Ampliar: LIKE por cola del código si parece parcial.
            $like = '%'.str_replace(['%', '_'], '', $query).'%';
            $rows = $this->aplicarLikeProducto(IngresoLenguaLocal::query(), $like)
                ->with(['despacho.user', 'desposte.user', 'user'])
                ->orderByDesc('id')
                ->limit(25)
                ->get();
        }

        if ($rows->isEmpty()) {
            return [
                'encontrado' => false,
                'query' => $query,
                'resumen' => null,
                'eventos' => [],
                'serie_cava' => [],
                'sugerencias' => [],
            ];
        }

        // Si el LIKE trajo varios códigos distintos y la query no matcheó exacto, devolver sugerencias.
        $porCodigo = $rows->groupBy(static fn (IngresoLenguaLocal $r): string => (string) $r->id_producto);
        $exacto = null;
        foreach ($porCodigo as $codigo => $group) {
            if (in_array((string) $codigo, $keys, true)) {
                $exacto = $group;
                break;
            }
        }

        if ($exacto === null && $porCodigo->count() > 1) {
            $sugerencias = [];
            foreach ($porCodigo as $codigo => $group) {
                /** @var IngresoLenguaLocal $pick */
                $pick = $this->elegirFila($group);
                $sugerencias[] = [
                    'id_producto' => (string) $codigo,
                    'estado' => $this->estadoLabel($pick, $this->decomisoDe($pick, (string) $codigo)),
                ];
            }

            return [
                'encontrado' => false,
                'query' => $query,
                'resumen' => null,
                'eventos' => [],
                'serie_cava' => [],
                'sugerencias' => array_slice($sugerencias, 0, 15),
            ];
        }

        /** @var Collection<int, IngresoLenguaLocal> $grupo */
        $grupo = $exacto ?? $porCodigo->first();
        $ingreso = $this->elegirFila($grupo);
        $codigo = (string) $ingreso->id_producto;
        $decomiso = $this->decomisoDe($ingreso, $codigo);

        $resumen = $this->armarResumen($ingreso, $decomiso);
        $eventos = $this->armarEventos($ingreso, $decomiso);
        $serie = $this->serieDiasEnCava($ingreso);

        return [
            'encontrado' => true,
            'query' => $codigo,
            'resumen' => $resumen,
            'eventos' => $eventos,
            'serie_cava' => $serie,
            'sugerencias' => [],
        ];
    }

    /**
     * @return list<array{id_producto: string, estado: string}>
     */
    public function sugerir(string $rawQuery, int $limit = 12): array
    {
        $q = trim($rawQuery);
        if (strlen($q) < 2) {
            return [];
        }

        $like = '%'.str_replace(['%', '_'], '', $q).'%';
        $rows = $this->aplicarLikeProducto(IngresoLenguaLocal::query(), $like)
            ->orderByDesc('id')
            ->limit(80)
            ->get();

        $out = [];
        $vistos = [];
        foreach ($rows as $row) {
            $codigo = (string) $row->id_producto;
            if (isset($vistos[$codigo])) {
                continue;
            }
            $vistos[$codigo] = true;
            $out[] = [
                'id_producto' => $codigo,
                'estado' => $this->estadoLabel($row, $this->decomisoDe($row, $codigo)),
            ];
            if (count($out) >= $limit) {
                break;
            }
        }

        return $out;
    }

    /**
     * @return list<string>
     */
    private function clavesBusqueda(string $query): array
    {
        $keys = DespachoInventarioMatch::matchKeysForProductId($query);
        $norm = DespachoInventarioMatch::normalizarGuionesIdProducto($query);
        if ($norm !== '' && ! in_array($norm, $keys, true)) {
            $keys[] = $norm;
        }
        // Variante lengua típica ####-#####-6000
        if ($norm !== '' && ! str_ends_with($norm, '-6000') && preg_match('/^\d{4}-\d{5}$/', $norm) === 1) {
            $keys[] = $norm.'-6000';
        }
        if ($norm !== '' && str_ends_with($norm, '-1001')) {
            $keys[] = substr($norm, 0, -5).'-6000';
        }

        return array_values(array_unique(array_filter($keys)));
    }

    /**
     * @param  Collection<int, IngresoLenguaLocal>  $rows
     */
    private function elegirFila(Collection $rows): IngresoLenguaLocal
    {
        $disponible = $rows->first(static fn (IngresoLenguaLocal $r): bool => $r->despachado_at === null);
        if ($disponible !== null) {
            return $disponible;
        }

        return $rows->sortByDesc(static function (IngresoLenguaLocal $r): string {
            return ($r->despachado_at?->format('Y-m-d H:i:s') ?? '').'-'.$r->id;
        })->first();
    }

    private function decomisoDe(IngresoLenguaLocal $ingreso, string $codigo): ?DecomisoManual
    {
        $q = DecomisoManual::query()->orderByDesc('id');
        if ($ingreso->id) {
            $manual = (clone $q)->where('ingreso_lengua_local_id', $ingreso->id)->first();
            if ($manual !== null) {
                return $manual;
            }
        }

        $keys = DespachoInventarioMatch::matchKeysForProductId($codigo);

        return DecomisoManual::query()
            ->whereIn('id_producto', $keys)
            ->orderByDesc('id')
            ->first();
    }

    /**
     * @return array<string, mixed>
     */
    private function armarResumen(IngresoLenguaLocal $ingreso, ?DecomisoManual $decomiso): array
    {
        $estado = $this->estadoClave($ingreso, $decomiso);
        $diasCava = VencimientoLengua::diasEnCava($ingreso->fecha_registro);
        $salidaAt = $ingreso->despachado_at;
        $plan = $this->planFaenaDe((string) $ingreso->id_producto, $ingreso);

        return [
            'id' => (int) $ingreso->id,
            'id_producto' => (string) $ingreso->id_producto,
            'estado' => $estado,
            'estado_label' => $this->estadoLabel($ingreso, $decomiso),
            'propietario' => (string) ($ingreso->propietario ?? ''),
            'destino' => (string) ($ingreso->destino ?? ''),
            'peso' => $ingreso->peso,
            'peso_texto' => PesoFormatter::mostrar($ingreso->peso),
            'fecha_registro' => $ingreso->fecha_registro?->format('Y-m-d'),
            'hora_registro' => $ingreso->hora_registro !== null ? (string) $ingreso->hora_registro : null,
            'fecha_turno_referencia' => $ingreso->fecha_turno_referencia?->format('Y-m-d'),
            'programacion' => $ingreso->programacion !== null && $ingreso->programacion !== ''
                ? (string) $ingreso->programacion
                : null,
            'id_plan_faena' => $plan['id_plan_faena'],
            'id_turno_plan' => $plan['id_turno'],
            'fecha_plan_faena' => $plan['fecha_plan'],
            'plan_faena_texto' => $plan['texto'],
            'imported_at' => $ingreso->imported_at?->timezone(VencimientoLengua::zona())->format('d/m/Y H:i'),
            'dias_en_cava' => $diasCava,
            'dias_en_cava_texto' => VencimientoLengua::diasEnCavaTexto($ingreso->fecha_registro),
            'vida_util_texto' => VencimientoLengua::diasHastaVencimientoTexto($ingreso->fecha_registro),
            'fecha_vencimiento' => VencimientoLengua::fechaVencimientoTexto($ingreso->fecha_registro),
            'es_adicional' => (bool) $ingreso->es_adicional,
            'es_salida' => (bool) $ingreso->es_salida,
            'es_devolucion' => (bool) $ingreso->es_devolucion,
            'despachado_at' => $salidaAt?->timezone(VencimientoLengua::zona())->format('d/m/Y H:i'),
            'despacho_id' => $ingreso->despacho_id ? (int) $ingreso->despacho_id : null,
            'desposte_id' => $ingreso->desposte_id ? (int) $ingreso->desposte_id : null,
            'pdf_url' => $ingreso->despacho_id
                ? route('entrega.conformidad.pdf', $ingreso->despacho_id, false)
                : null,
            'llave_url' => $ingreso->despacho_id
                ? route('entrega.conformidad.destinos_manifest', $ingreso->despacho_id, false)
                : null,
            'historial_despacho_url' => ($ingreso->despacho_id || $ingreso->desposte_id)
                ? route('historia.despacho.lenguas', ['codigo' => (string) $ingreso->id_producto], false)
                : null,
        ];
    }

    /**
     * @return array{id_plan_faena: int|null, id_turno: int|null, fecha_plan: string|null, texto: string}
     */
    private function planFaenaDe(string $codigo, IngresoLenguaLocal $ingreso): array
    {
        $localFecha = $ingreso->fecha_turno_referencia?->format('Y-m-d');
        $sirt = $this->consultaSirt->consultarPlanFaenaPorIdProducto($codigo);

        $idPlan = $sirt['id_plan_faena'];
        $idTurno = $sirt['id_turno'];
        $fechaPlan = $sirt['fecha_plan'] ?? $localFecha;

        $partes = [];
        if ($idPlan !== null) {
            $partes[] = 'N° '.$idPlan;
        }
        if ($fechaPlan !== null && $fechaPlan !== '') {
            $partes[] = 'fecha '.$fechaPlan;
        }
        if ($idTurno !== null) {
            $partes[] = 'turno '.$idTurno;
        }

        if ($partes === [] && $localFecha !== null) {
            $partes[] = 'ref. turno '.$localFecha;
        }

        return [
            'id_plan_faena' => $idPlan,
            'id_turno' => $idTurno,
            'fecha_plan' => $fechaPlan,
            'texto' => $partes !== [] ? implode(' · ', $partes) : '—',
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function armarEventos(IngresoLenguaLocal $ingreso, ?DecomisoManual $decomiso): array
    {
        $tz = VencimientoLengua::zona();
        $eventos = [];

        $ingresoAt = null;
        if ($ingreso->fecha_registro !== null) {
            $hora = trim((string) ($ingreso->hora_registro ?? ''));
            try {
                $ingresoAt = $hora !== ''
                    ? Carbon::parse($ingreso->fecha_registro->format('Y-m-d').' '.$hora, $tz)
                    : Carbon::parse($ingreso->fecha_registro->format('Y-m-d'), $tz)->startOfDay();
            } catch (\Throwable) {
                $ingresoAt = Carbon::parse($ingreso->fecha_registro->format('Y-m-d'), $tz)->startOfDay();
            }
        } elseif ($ingreso->imported_at !== null) {
            $ingresoAt = $ingreso->imported_at->copy()->timezone($tz);
        }

        if ($ingresoAt !== null) {
            $eventos[] = [
                'tipo' => 'ingreso',
                'titulo' => 'Ingreso a inventario / cava',
                'detalle' => 'Fecha de registro del producto en la operación.',
                'at' => $ingresoAt->format('d/m/Y H:i'),
                'sort' => $ingresoAt->getTimestamp(),
            ];
        }

        if ($ingreso->imported_at !== null) {
            $imp = $ingreso->imported_at->copy()->timezone($tz);
            // Evitar duplicar si es el mismo día/hora que ingreso.
            if ($ingresoAt === null || abs($imp->getTimestamp() - $ingresoAt->getTimestamp()) > 120) {
                $eventos[] = [
                    'tipo' => 'sync',
                    'titulo' => 'Registro en réplica local',
                    'detalle' => 'Sincronización / alta en la base del aplicativo.',
                    'at' => $imp->format('d/m/Y H:i'),
                    'sort' => $imp->getTimestamp(),
                ];
            }
        }

        if ($ingreso->es_devolucion) {
            $devAt = $ingreso->devolucion_ingresado_at?->copy()->timezone($tz)
                ?? $ingreso->imported_at?->copy()->timezone($tz)
                ?? $ingresoAt;
            $bits = [];
            if ($ingreso->devolucion_motivo) {
                $bits[] = 'Motivo: '.$ingreso->devolucion_motivo;
            }
            if ($ingreso->devolucion_placa) {
                $bits[] = 'Placa: '.$ingreso->devolucion_placa;
            }
            if ($ingreso->devolucion_conductor) {
                $bits[] = 'Conductor: '.$ingreso->devolucion_conductor;
            }
            if ($ingreso->devolucion_operador) {
                $bits[] = 'Operador: '.$ingreso->devolucion_operador;
            }
            $eventos[] = [
                'tipo' => 'devolucion',
                'titulo' => 'Ingreso por devolución',
                'detalle' => $bits !== [] ? implode(' · ', $bits) : 'Marcada como devolución en inventario local.',
                'at' => $devAt?->format('d/m/Y H:i') ?? '—',
                'sort' => $devAt?->getTimestamp() ?? ($ingresoAt?->getTimestamp() ?? 0) + 1,
            ];
        }

        $cambiosBitacora = $this->cambiosBitacoraDe($ingreso, (string) $ingreso->id_producto);
        $tieneCambioDestino = false;
        $tieneCambioAdi = false;
        $tieneCambioSal = false;
        foreach ($cambiosBitacora as $cambio) {
            $eventos[] = $this->eventoBitacoraCambio($cambio, $tz);
            $tipoCambio = (string) ($cambio->tipo ?? DestinoCambioRegistrar::TIPO_DESTINO);
            if ($tipoCambio === DestinoCambioRegistrar::TIPO_ADICIONAL) {
                $tieneCambioAdi = true;
            } elseif ($tipoCambio === DestinoCambioRegistrar::TIPO_SALIDA) {
                $tieneCambioSal = true;
            } else {
                $tieneCambioDestino = true;
            }
        }

        // Fallback solo si no hay bitácora aún (cambios previos al despliegue).
        $estadoBits = [];
        if (! $tieneCambioDestino && trim((string) ($ingreso->destino ?? '')) !== '') {
            $estadoBits[] = 'Destino: '.$ingreso->destino
                .((bool) $ingreso->destino_local ? ' (ajuste local)' : ' (SIRT)');
        }
        if (! $tieneCambioAdi && $ingreso->es_adicional) {
            $estadoBits[] = 'Etiqueta ADI. (sin fecha de marcado; anterior a la bitácora)';
        }
        if (! $tieneCambioSal && $ingreso->es_salida) {
            $estadoBits[] = 'Etiqueta SAL. (sin fecha de marcado; anterior a la bitácora)';
        }
        if ($estadoBits !== [] && $ingreso->despachado_at === null && $decomiso === null) {
            $eventos[] = [
                'tipo' => 'estado',
                'titulo' => 'Estado actual en stock',
                'detalle' => implode(' · ', $estadoBits),
                'at' => 'Actual',
                'sort' => time(),
            ];
        }

        if ($decomiso !== null) {
            $decAt = $decomiso->fecha_registro
                ? Carbon::parse($decomiso->fecha_registro->format('Y-m-d').' '.trim((string) ($decomiso->hora_registro ?? '00:00:00')), $tz)
                : ($ingreso->despachado_at?->copy()->timezone($tz) ?? now($tz));
            $det = [];
            if ($decomiso->nombre_dictamen) {
                $det[] = 'Dictamen: '.$decomiso->nombre_dictamen;
            }
            if ($decomiso->nombre_enfermedad) {
                $det[] = 'Enfermedad: '.$decomiso->nombre_enfermedad;
            }
            $eventos[] = [
                'tipo' => 'decomiso',
                'titulo' => 'Decomiso / retiro',
                'detalle' => $det !== [] ? implode(' · ', $det) : 'Retirada del inventario por decomiso.',
                'at' => $decAt->format('d/m/Y H:i'),
                'sort' => $decAt->getTimestamp(),
            ];
        } elseif ($ingreso->desposte_id) {
            $desposte = $ingreso->desposte ?? Desposte::query()->find($ingreso->desposte_id);
            $at = $ingreso->despachado_at?->copy()->timezone($tz)
                ?? $desposte?->realizado_at?->copy()->timezone($tz)
                ?? now($tz);
            $eventos[] = [
                'tipo' => 'desposte',
                'titulo' => 'Movimiento a desposte',
                'detalle' => 'Salida hacia planta de desposte'
                    .($desposte?->user?->name ? ' · Usuario: '.$desposte->user->name : ''),
                'at' => $at->format('d/m/Y H:i'),
                'sort' => $at->getTimestamp(),
                'url' => route('historia.despacho.lenguas', [
                    'codigo' => (string) $ingreso->id_producto,
                    'abrir' => 'desposte:'.$ingreso->desposte_id,
                ], false),
                'detalle_json_url' => route('historia.desposte.lenguas.detalle', $ingreso->desposte_id, false),
                'detalle_titulo' => 'Detalle — Planta de Desposte',
            ];
        } elseif ($ingreso->despacho_id) {
            $despacho = $ingreso->despacho ?? Despacho::query()->find($ingreso->despacho_id);
            $at = $ingreso->despachado_at?->copy()->timezone($tz)
                ?? $despacho?->realizado_at?->copy()->timezone($tz)
                ?? now($tz);
            $bits = [];
            if ($despacho?->placa) {
                $bits[] = 'Placa: '.$despacho->placa;
            }
            if ($despacho?->conductor) {
                $bits[] = 'Conductor: '.$despacho->conductor;
            }
            if ($despacho?->empresa) {
                $bits[] = 'Operador: '.$despacho->empresa;
            }
            $numero = $despacho ? $despacho->numeroOperativo() : null;
            $eventos[] = [
                'tipo' => 'despacho',
                'titulo' => $numero ? 'Despacho N° '.$numero : 'Despacho',
                'detalle' => $bits !== [] ? implode(' · ', $bits) : 'Salida por despacho a conformidad.',
                'at' => $at->format('d/m/Y H:i'),
                'sort' => $at->getTimestamp(),
                'url' => route('historia.despacho.lenguas', [
                    'codigo' => (string) $ingreso->id_producto,
                    'abrir' => 'despacho:'.$ingreso->despacho_id,
                ], false),
                'detalle_json_url' => route('historia.despacho.lenguas.detalle', $ingreso->despacho_id, false),
                'detalle_titulo' => $numero ? 'Detalle del despacho N° '.$numero : 'Detalle del despacho',
                'pdf_url' => route('entrega.conformidad.pdf', $ingreso->despacho_id, false),
                'llave_url' => route('entrega.conformidad.destinos_manifest', $ingreso->despacho_id, false),
            ];
        } elseif ($ingreso->despachado_at !== null) {
            $at = $ingreso->despachado_at->copy()->timezone($tz);
            $eventos[] = [
                'tipo' => 'salida',
                'titulo' => 'Salida de inventario',
                'detalle' => 'Marcada como no disponible (sin cabecera de despacho/desposte vinculada).',
                'at' => $at->format('d/m/Y H:i'),
                'sort' => $at->getTimestamp(),
            ];
        }

        usort($eventos, static fn (array $a, array $b): int => ($a['sort'] <=> $b['sort']) ?: strcmp((string) $a['tipo'], (string) $b['tipo']));

        return array_map(static function (array $e): array {
            unset($e['sort']);

            return $e;
        }, $eventos);
    }

    /**
     * Un punto por cada día calendario desde el ingreso hasta la salida (o hoy).
     *
     * @return list<array{fecha: string, dia_nombre: string, dia_corto: string, etiqueta: string, dias_en_cava: int}>
     */
    private function serieDiasEnCava(IngresoLenguaLocal $ingreso): array
    {
        if ($ingreso->fecha_registro === null) {
            return [];
        }

        $tz = VencimientoLengua::zona();
        $inicio = Carbon::parse($ingreso->fecha_registro->format('Y-m-d'), $tz)->startOfDay();
        $fin = $ingreso->despachado_at !== null
            ? $ingreso->despachado_at->copy()->timezone($tz)->startOfDay()
            : Carbon::now($tz)->startOfDay();

        if ($fin->lt($inicio)) {
            $fin = $inicio->copy();
        }

        // Lenguas suelen estar pocos días; tope de seguridad para no saturar el SVG.
        $maxPuntos = 120;
        $diasTotales = (int) $inicio->diffInDays($fin, false);
        $step = $diasTotales + 1 > $maxPuntos ? (int) ceil(($diasTotales + 1) / $maxPuntos) : 1;

        $nombres = [
            0 => ['domingo', 'dom'],
            1 => ['lunes', 'lun'],
            2 => ['martes', 'mar'],
            3 => ['miércoles', 'mié'],
            4 => ['jueves', 'jue'],
            5 => ['viernes', 'vie'],
            6 => ['sábado', 'sáb'],
        ];

        $serie = [];
        $cursor = $inicio->copy();
        $i = 0;
        while ($cursor->lte($fin)) {
            if ($i % $step === 0 || $cursor->equalTo($fin)) {
                $dow = (int) $cursor->dayOfWeek;
                $nom = $nombres[$dow] ?? ['día', 'día'];
                $serie[] = [
                    'fecha' => $cursor->format('Y-m-d'),
                    'dia_nombre' => $nom[0],
                    'dia_corto' => $nom[1],
                    'etiqueta' => $nom[1].' '.$cursor->format('d/m'),
                    'dias_en_cava' => (int) $inicio->diffInDays($cursor, false),
                ];
            }
            $cursor->addDay();
            $i++;
            if ($i > 4000) {
                break;
            }
        }

        return $serie;
    }

    private function estadoClave(IngresoLenguaLocal $ingreso, ?DecomisoManual $decomiso): string
    {
        if ($decomiso !== null) {
            return 'decomisado';
        }
        if ($ingreso->desposte_id) {
            return 'desposte';
        }
        if ($ingreso->despacho_id) {
            return 'despachado';
        }
        if ($ingreso->despachado_at !== null) {
            return 'salida';
        }
        if ($ingreso->es_devolucion) {
            return 'devolucion_stock';
        }

        return 'en_stock';
    }

    private function estadoLabel(IngresoLenguaLocal $ingreso, ?DecomisoManual $decomiso): string
    {
        return match ($this->estadoClave($ingreso, $decomiso)) {
            'decomisado' => 'Decomisado',
            'desposte' => 'Desposte',
            'despachado' => 'Despachado',
            'salida' => 'Fuera de stock',
            'devolucion_stock' => 'En stock (devolución)',
            default => 'En stock',
        };
    }

    private function aplicarLikeProducto(Builder $query, string $like): Builder
    {
        if (DB::connection()->getDriverName() === 'pgsql') {
            return $query->where('id_producto', 'ilike', $like);
        }

        return $query->whereRaw('LOWER(id_producto) LIKE ?', [mb_strtolower($like)]);
    }

    /**
     * @return Collection<int, DestinoCambio>
     */
    private function cambiosBitacoraDe(IngresoLenguaLocal $ingreso, string $codigo): Collection
    {
        $keys = DespachoInventarioMatch::matchKeysForProductId($codigo);

        return DestinoCambio::query()
            ->with('user')
            ->where(function ($q) use ($ingreso, $keys): void {
                if ($ingreso->id) {
                    $q->where('ingreso_lengua_local_id', $ingreso->id);
                }
                if ($keys !== []) {
                    $q->orWhereIn('id_producto', $keys);
                }
            })
            ->orderBy('changed_at')
            ->orderBy('id')
            ->get()
            ->unique('id')
            ->values();
    }

    /**
     * @return array<string, mixed>
     */
    private function eventoBitacoraCambio(DestinoCambio $cambio, string $tz): array
    {
        $at = ($cambio->changed_at ?? $cambio->created_at)?->copy()->timezone($tz);
        $tipo = (string) ($cambio->tipo ?: DestinoCambioRegistrar::TIPO_DESTINO);

        $origenLabel = match ((string) $cambio->origen) {
            DestinoCambioRegistrar::ORIGEN_MANUAL => 'Destinos y etiquetas',
            DestinoCambioRegistrar::ORIGEN_SIRT => 'SIRT (sincronización)',
            DestinoCambioRegistrar::ORIGEN_SIRT_ALTA => 'SIRT (alta en inventario)',
            DestinoCambioRegistrar::ORIGEN_DEVOLUCION => 'Ingreso por devolución',
            default => (string) $cambio->origen,
        };

        if ($tipo === DestinoCambioRegistrar::TIPO_ADICIONAL || $tipo === DestinoCambioRegistrar::TIPO_SALIDA) {
            $etiqueta = $tipo === DestinoCambioRegistrar::TIPO_ADICIONAL ? 'ADI.' : 'SAL.';
            $activado = $this->etiquetaActivada($cambio->destino_nuevo);
            $titulo = $activado
                ? "Etiqueta {$etiqueta} marcada"
                : "Etiqueta {$etiqueta} quitada";
            $detalle = $activado
                ? "Se activó la marca {$etiqueta} · Origen: {$origenLabel}"
                : "Se quitó la marca {$etiqueta} · Origen: {$origenLabel}";
            if ($cambio->user?->name) {
                $detalle .= ' · Usuario: '.$cambio->user->name;
            }

            return [
                'tipo' => $tipo,
                'titulo' => $titulo,
                'detalle' => $detalle,
                'at' => $at?->format('d/m/Y H:i:s') ?? '—',
                'sort' => $at?->getTimestamp() ?? 0,
                'origen' => (string) $cambio->origen,
            ];
        }

        $de = $this->textoDestino($cambio->destino_anterior);
        $a = $this->textoDestino($cambio->destino_nuevo);

        $esAlta = (string) $cambio->origen === DestinoCambioRegistrar::ORIGEN_SIRT_ALTA
            || $cambio->destino_anterior === null;

        $titulo = $esAlta ? 'Destino asignado' : 'Cambio de destino';
        $detalle = $esAlta
            ? "Destino: {$a} · Origen: {$origenLabel}"
            : "De «{$de}» a «{$a}» · Origen: {$origenLabel}";

        if ($cambio->user?->name) {
            $detalle .= ' · Usuario: '.$cambio->user->name;
        }

        return [
            'tipo' => 'destino',
            'titulo' => $titulo,
            'detalle' => $detalle,
            'at' => $at?->format('d/m/Y H:i:s') ?? '—',
            'sort' => $at?->getTimestamp() ?? 0,
            'destino_anterior' => $cambio->destino_anterior,
            'destino_nuevo' => $cambio->destino_nuevo,
            'origen' => (string) $cambio->origen,
        ];
    }

    private function etiquetaActivada(?string $valor): bool
    {
        $v = mb_strtolower(trim((string) ($valor ?? '')));

        return in_array($v, ['sí', 'si', '1', 'true', 'yes'], true);
    }

    private function textoDestino(?string $valor): string
    {
        $trim = trim((string) ($valor ?? ''));

        return $trim !== '' ? $trim : '(sin destino)';
    }
}
