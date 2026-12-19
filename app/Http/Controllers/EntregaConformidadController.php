<?php

namespace App\Http\Controllers;

use App\Models\Despacho;
use App\Models\DespachoImportacion;
use App\Models\DespachoOperadorPlaca;
use App\Models\IngresoLenguaLocal;
use App\Support\DespachoAlistamientoEstado;
use App\Support\DespachoInventarioMatch;
use App\Support\DestinoEntregaParser;
use App\Support\FechaHoraLocalUi;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class EntregaConformidadController extends Controller
{
    public function index(Request $request): View
    {
        $viendoTodos = $request->boolean('todos');
        $busqueda = $this->busquedaDesdeRequest($request);
        $tz = FechaHoraLocalUi::timezoneOperacion();
        $inicioMes = Carbon::now($tz)->startOfMonth();
        $despachos = $this->despachosBaseQuery($viendoTodos, $busqueda)->paginate(25)->withQueryString();
        $alistamientos = $this->filtrarAlistamientos(DespachoAlistamientoEstado::active(), $busqueda);
        $importaciones = $this->filtrarImportaciones($this->importacionesPendientesVivas(), $busqueda);

        $abrirImportacionId = (int) $request->query('importacion', 0);
        $abrirImportacion = null;
        if ($abrirImportacionId > 0) {
            $abrirImportacion = DespachoImportacion::query()
                ->with(['codigos', 'user', 'despacho'])
                ->find($abrirImportacionId);
        }

        return view('entrega-conformidad.index', [
            'despachos' => $despachos,
            'alistamientos' => $alistamientos,
            'importaciones' => $importaciones,
            'abrirImportacion' => $abrirImportacion,
            'viendoTodos' => $viendoTodos,
            'busqueda' => $busqueda,
            'mesEtiqueta' => $inicioMes->copy()->locale('es')->translatedFormat('F Y'),
        ]);
    }

    public function despachosEstado(Request $request): JsonResponse
    {
        $viendoTodos = $request->boolean('todos');
        $busqueda = $this->busquedaDesdeRequest($request);
        $page = max(1, (int) $request->query('page', 1));
        $tz = FechaHoraLocalUi::timezoneOperacion();

        $despachos = $this->despachosBaseQuery($viendoTodos, $busqueda)
            ->paginate(25, ['*'], 'page', $page)
            ->withQueryString();

        $rows = $despachos->map(static function (Despacho $d) use ($tz): array {
            return [
                'id' => (int) $d->id,
                'numero' => $d->numeroOperativo(),
                'realizado_at_text' => $d->realizado_at?->timezone($tz)->format('d/m/Y H:i') ?? '—',
                'realizado_at_ts' => $d->realizado_at?->getTimestamp() ?? 0,
                'empresa' => (string) ($d->empresa ?? ''),
                'conductor' => (string) ($d->conductor ?? ''),
                'placa' => (string) ($d->placa ?? ''),
                'lenguas_count' => (int) ($d->lenguas_count ?? 0),
                'user_name' => (string) ($d->user?->name ?? ''),
                'pdf_url' => route('entrega.conformidad.pdf', $d),
                'destinos_json_url' => route('entrega.conformidad.destinos_manifest_json', $d),
            ];
        })->values()->all();

        return response()->json([
            'ok' => true,
            'rows' => $rows,
            'meta' => [
                'current_page' => $despachos->currentPage(),
                'last_page' => $despachos->lastPage(),
                'total' => $despachos->total(),
            ],
        ]);
    }

    /** JSON para refrescar en vivo las filas de importación Excel (evita fantasmas Pendiente). */
    public function importacionesEstado(Request $request): JsonResponse
    {
        $tz = FechaHoraLocalUi::timezoneOperacion();
        $busqueda = $this->busquedaDesdeRequest($request);
        $rows = $this->filtrarImportaciones($this->importacionesPendientesVivas(), $busqueda)->map(static function (DespachoImportacion $imp) use ($tz): array {
            $operador = DespachoOperadorPlaca::operadorPorPlaca((string) ($imp->placa ?? ''));

            return [
                'id' => (int) $imp->id,
                'numero' => $imp->numeroConsecutivo(),
                'created_at_text' => $imp->created_at?->timezone($tz)->format('d/m/Y H:i') ?? '—',
                'empresa' => $operador,
                'conductor' => (string) ($imp->conductor ?? ''),
                'placa' => (string) ($imp->placa ?? ''),
                'destino' => (string) ($imp->destino_general ?? ''),
                'archivo' => (string) ($imp->archivo_original ?? ''),
                'lenguas' => (int) $imp->total_en_inventario,
                'estado' => (string) $imp->estado,
                'estado_label' => $imp->estado === DespachoImportacion::ESTADO_EN_ALISTAMIENTO
                    ? 'En alistamiento'
                    : 'Pendiente',
                'user_name' => (string) ($imp->user?->name ?? ''),
                'pdf_url' => route('entrega.conformidad.importacion.pdf', $imp),
                'json_url' => route('entrega.conformidad.importacion.destinos_manifest_json', $imp),
            ];
        })->values()->all();

        return response()->json([
            'ok' => true,
            'count' => count($rows),
            'rows' => $rows,
        ]);
    }

    public function alistamientosEstado(Request $request): JsonResponse
    {
        $tz = FechaHoraLocalUi::timezoneOperacion();
        $busqueda = $this->busquedaDesdeRequest($request);
        $rows = array_map(static function (array $a) use ($tz): array {
            $openedAt = (string) ($a['opened_at'] ?? '');
            $sinAvance = empty($a['activity_at']) || ((int) ($a['activity_count'] ?? 0) <= 0);

            $total = (int) ($a['lenguas_total'] ?? 0);
            $alistadas = (int) ($a['lenguas_alistadas'] ?? 0);
            if ($alistadas > 0) {
                $sinAvance = false;
            }

            return [
                'vehiculo_id' => (int) ($a['vehiculo_id'] ?? 0),
                'empresa' => (string) ($a['empresa'] ?? ''),
                'conductor' => (string) ($a['conductor'] ?? ''),
                'placa' => (string) ($a['placa'] ?? ''),
                'user_name' => (string) ($a['user_name'] ?? ''),
                'opened_at_text' => $openedAt !== ''
                    ? Carbon::parse($openedAt)->timezone($tz)->format('d/m/Y H:i')
                    : '—',
                'sin_avance' => $sinAvance,
                'lenguas_total' => $total,
                'lenguas_alistadas' => $alistadas,
                'lenguas_text' => $alistadas.'/'.$total,
            ];
        }, $this->filtrarAlistamientos(DespachoAlistamientoEstado::active(), $busqueda));

        return response()->json([
            'ok' => true,
            'count' => count($rows),
            'rows' => array_values($rows),
        ]);
    }

    public function pdf(Despacho $despacho): Response
    {
        $despacho->load('user');

        $lineas = IngresoLenguaLocal::query()
            ->where('despacho_id', $despacho->id)
            ->orderBy('id_producto')
            ->orderBy('id')
            ->get(['id_producto', 'destino', 'fecha_registro', 'hora_registro']);

        $expedicionAt = now()->timezone(FechaHoraLocalUi::timezoneOperacion());

        $numero = $despacho->numeroOperativo();

        $pdf = Pdf::loadView('entrega-conformidad.pdf-documento', [
            'despacho' => $despacho,
            'numero' => $numero,
            'lineas' => $lineas,
            'expedicionAt' => $expedicionAt,
            'logoDataUri' => $this->logoInstitucionalDataUri(),
        ]);

        $pdf->setPaper('a4', 'portrait');

        $nombre = 'documento-conformidad-despacho-'.$numero.'.pdf';

        return $pdf->stream($nombre);
    }

    /**
     * PDF de conformidad desde importación Excel (antes de que logística cierre el despacho).
     * Usa lenguas del Excel que aún tienen stock en inventario local.
     * El N° sigue la misma cola que los despachos ya realizados (`numero_previsto`).
     */
    public function pdfImportacion(DespachoImportacion $importacion): Response
    {
        $lineas = $this->lineasInventarioDesdeImportacion($importacion);
        $expedicionAt = ($importacion->fecha_expedicion ?? now())->timezone(FechaHoraLocalUi::timezoneOperacion());
        $numero = $importacion->numeroConsecutivo();

        $despachoLike = (object) [
            'id' => $numero,
            'conductor' => $importacion->conductor,
            'placa' => $importacion->placa,
        ];

        $pdf = Pdf::loadView('entrega-conformidad.pdf-documento', [
            'despacho' => $despachoLike,
            'numero' => $numero,
            'lineas' => $lineas,
            'expedicionAt' => $expedicionAt,
            'logoDataUri' => $this->logoInstitucionalDataUri(),
        ]);

        $pdf->setPaper('a4', 'portrait');

        return $pdf->stream('documento-conformidad-despacho-'.$numero.'.pdf');
    }

    public function destinosManifestJsonImportacion(DespachoImportacion $importacion): JsonResponse
    {
        $lineas = $this->lineasInventarioDesdeImportacion($importacion);
        $vistos = [];
        $filas = [];
        foreach ($lineas as $linea) {
            $parsed = DestinoEntregaParser::destinoYDireccion($linea->destino ?? null);
            $clave = Str::lower($parsed['codigo'].'|'.$parsed['direccion']);
            if (isset($vistos[$clave])) {
                continue;
            }
            $vistos[$clave] = true;
            $filas[] = $parsed;
        }

        $numero = $importacion->numeroConsecutivo();

        return response()->json([
            'despacho' => [
                'id' => $numero,
                'numero' => $numero,
                'conductor' => (string) ($importacion->conductor ?? ''),
                'placa' => (string) ($importacion->placa ?? ''),
            ],
            'num_destinos' => count($filas),
            'filas' => $filas,
        ]);
    }

    /**
     * Manifiesto de destinos (HTML imprimible) a partir del campo destino de cada lengua despachada.
     */
    public function destinosManifest(Despacho $despacho): Response
    {
        $despacho->load('user');
        $payload = $this->manifiestoDestinosPayload($despacho);

        $html = view('entrega-conformidad.destinos-manifest', [
            'despacho' => $despacho,
            'numero' => $despacho->numeroOperativo(),
            'filas' => $payload['filas'],
            'numDestinos' => $payload['num_destinos'],
        ])->render();

        return response($html, 200, [
            'Content-Type' => 'text/html; charset=UTF-8',
        ]);
    }

    /**
     * Datos del manifiesto para generar PNG en la misma página (sin abrir pestaña nueva).
     */
    public function destinosManifestJson(Despacho $despacho): JsonResponse
    {
        $payload = $this->manifiestoDestinosPayload($despacho);

        $numero = $despacho->numeroOperativo();

        return response()->json([
            'despacho' => [
                'id' => $numero,
                'numero' => $numero,
                'conductor' => $despacho->conductor ?? '',
                'placa' => $despacho->placa ?? '',
            ],
            'num_destinos' => $payload['num_destinos'],
            'filas' => $payload['filas'],
        ]);
    }

    /**
     * Avisos de despachos nuevos para el rol Auxiliar (sonido + sacar conformidad).
     * Otros roles reciben lista vacía.
     */
    public function avisosNuevos(Request $request): JsonResponse
    {
        $role = (string) ($request->user()?->role ?? '');
        if (! in_array($role, ['auxiliar', 'user', 'super_admin'], true)) {
            return response()->json([
                'enabled' => false,
                'avisos' => [],
                'latest_id' => 0,
            ]);
        }

        $afterId = max(0, (int) $request->query('after_id', 0));
        $latestId = (int) (Despacho::query()->max('id') ?? 0);
        $cacheAviso = Cache::get('despacho.conformidad.aviso');
        if (is_array($cacheAviso) && (int) ($cacheAviso['id'] ?? 0) > $latestId) {
            $latestId = (int) $cacheAviso['id'];
        }

        // Primera carga: si hay aviso reciente en caché (< 3 min), devolverlo para no perderlo.
        if ($afterId <= 0) {
            $avisosInicial = [];
            if (is_array($cacheAviso)) {
                $cacheId = (int) ($cacheAviso['id'] ?? 0);
                $ts = (int) ($cacheAviso['ts'] ?? 0);
                if ($cacheId > 0 && $ts > 0 && (now()->getTimestamp() - $ts) <= 180) {
                    $avisosInicial[] = $this->formatearAvisoDespacho(
                        $cacheId,
                        (string) ($cacheAviso['placa'] ?? ''),
                        (string) ($cacheAviso['conductor'] ?? ''),
                        (string) ($cacheAviso['pdf_url'] ?? ''),
                        (string) ($cacheAviso['realizado_at'] ?? ''),
                        isset($cacheAviso['numero']) ? (int) $cacheAviso['numero'] : null,
                    );
                }
            }

            return response()->json([
                'enabled' => true,
                'avisos' => $avisosInicial,
                'latest_id' => $latestId,
            ]);
        }

        $rows = Despacho::query()
            ->where('id', '>', $afterId)
            ->orderBy('id')
            ->limit(15)
            ->get(['id', 'placa', 'conductor', 'realizado_at']);

        $avisos = $rows->map(function (Despacho $d): array {
            return $this->formatearAvisoDespacho(
                (int) $d->id,
                (string) ($d->placa ?? ''),
                (string) ($d->conductor ?? ''),
                route('entrega.conformidad.pdf', $d),
                $d->realizado_at ? FechaHoraLocalUi::fechaHora($d->realizado_at, 'H:i:s') : '',
                null,
            );
        })->values()->all();

        // Refuerzo: aviso en caché del último despacho (por si el poll coincide justo al cerrar).
        if (is_array($cacheAviso)) {
            $cacheId = (int) ($cacheAviso['id'] ?? 0);
            if ($cacheId > $afterId) {
                $ya = false;
                foreach ($avisos as $a) {
                    if ((int) ($a['id'] ?? 0) === $cacheId) {
                        $ya = true;
                        break;
                    }
                }
                if (! $ya) {
                    $avisos[] = $this->formatearAvisoDespacho(
                        $cacheId,
                        (string) ($cacheAviso['placa'] ?? ''),
                        (string) ($cacheAviso['conductor'] ?? ''),
                        (string) ($cacheAviso['pdf_url'] ?? ''),
                        (string) ($cacheAviso['realizado_at'] ?? ''),
                        isset($cacheAviso['numero']) ? (int) $cacheAviso['numero'] : null,
                    );
                }
            }
        }

        return response()->json([
            'enabled' => true,
            'avisos' => $avisos,
            'latest_id' => max($latestId, $afterId),
        ]);
    }

    /**
     * @return array{id: int, numero: int, placa: string, conductor: string, pdf_url: string, realizado_at: string}
     */
    private function formatearAvisoDespacho(
        int $id,
        string $placa,
        string $conductor,
        string $pdfUrl,
        string $realizadoAt,
        ?int $numero = null,
    ): array {
        if ($numero === null || $numero <= 0) {
            $numero = (int) Despacho::query()->where('id', '<=', $id)->count();
            if ($numero <= 0) {
                $numero = (int) Despacho::query()->count();
            }
        }

        return [
            'id' => $id,
            'numero' => $numero,
            'placa' => $placa,
            'conductor' => $conductor,
            'pdf_url' => $pdfUrl !== '' ? $pdfUrl : route('entrega.conformidad.pdf', $id),
            'realizado_at' => $realizadoAt,
        ];
    }

    /**
     * @return array{filas: list<array{codigo: string, direccion: string}>, num_destinos: int}
     */
    private function manifiestoDestinosPayload(Despacho $despacho): array
    {
        $lineas = IngresoLenguaLocal::query()
            ->where('despacho_id', $despacho->id)
            ->orderBy('id')
            ->get(['destino']);

        $vistos = [];
        $filas = [];
        foreach ($lineas as $linea) {
            $parsed = DestinoEntregaParser::destinoYDireccion($linea->destino);
            $clave = Str::lower($parsed['codigo'].'|'.$parsed['direccion']);
            if (isset($vistos[$clave])) {
                continue;
            }
            $vistos[$clave] = true;
            $filas[] = $parsed;
        }

        return [
            'filas' => $filas,
            'num_destinos' => count($filas),
        ];
    }

    /** @return Collection<int, DespachoImportacion> */
    private function importacionesPendientesVivas(): Collection
    {
        DespachoImportacion::cerrarPendientesSinInventario();

        return DespachoImportacion::query()
            ->pendientes()
            ->with(['user', 'codigos'])
            ->orderByDesc('id')
            ->limit(40)
            ->get()
            ->filter(static fn (DespachoImportacion $imp): bool => $imp->tieneLenguasPendientesEnInventario())
            ->values();
    }

    /**
     * Lenguas del Excel (solo -1001/-6000) con fila disponible en inventario local.
     *
     * @return Collection<int, IngresoLenguaLocal>
     */
    private function lineasInventarioDesdeImportacion(DespachoImportacion $importacion): Collection
    {
        $importacion->loadMissing('codigos');
        $usados = [];
        $lineas = collect();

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

            $row = null;
            if ($codigoRow->ingreso_lengua_local_id) {
                $linked = IngresoLenguaLocal::query()
                    ->sinDespachar()
                    ->whereKey($codigoRow->ingreso_lengua_local_id)
                    ->first();
                if ($linked !== null && ! isset($usados[(int) $linked->id])) {
                    $row = $linked;
                }
            }
            if ($row === null) {
                $row = DespachoInventarioMatch::findAvailableRow($codigo);
                if ($row !== null && isset($usados[(int) $row->id])) {
                    $row = null;
                }
            }
            if ($row === null) {
                continue;
            }

            $usados[(int) $row->id] = true;
            $lineas->push($row);
        }

        return $lineas
            ->sortBy(static fn (IngresoLenguaLocal $r): string => (string) $r->id_producto, SORT_NATURAL | SORT_FLAG_CASE)
            ->values();
    }

    private function logoInstitucionalDataUri(): ?string
    {
        foreach (['images/fond.png', 'images/lengua.png'] as $rel) {
            $path = public_path($rel);
            if (! is_readable($path)) {
                continue;
            }
            $raw = @file_get_contents($path);
            if ($raw === false || $raw === '') {
                continue;
            }

            return 'data:image/png;base64,'.base64_encode($raw);
        }

        return null;
    }

    private function despachosBaseQuery(bool $viendoTodos, string $busqueda = '')
    {
        $tz = FechaHoraLocalUi::timezoneOperacion();
        $inicioMes = Carbon::now($tz)->startOfMonth();
        $finMes = Carbon::now($tz)->endOfMonth();

        $query = Despacho::query()
            ->with('user')
            ->withCount('ingresos as lenguas_count')
            ->orderByDesc('realizado_at')
            ->orderByDesc('id');

        if (! $viendoTodos) {
            $query->whereBetween('realizado_at', [$inicioMes, $finMes]);
        }

        $this->aplicarBusquedaDespachos($query, $busqueda);

        return $query;
    }

    private function busquedaDesdeRequest(Request $request): string
    {
        return mb_substr(trim((string) $request->query('q', '')), 0, 80);
    }

    private function likeContains(string $q): string
    {
        return '%'.addcslashes($q, '%_\\').'%';
    }

    private function likeOperator(): string
    {
        return DB::getDriverName() === 'pgsql' ? 'ilike' : 'like';
    }

    private function placaNormalizada(string $valor): string
    {
        return strtoupper(preg_replace('/[\s\-]+/', '', trim($valor)) ?? '');
    }

    /** @param  \Illuminate\Database\Eloquent\Builder<\App\Models\Despacho>  $query */
    private function aplicarBusquedaDespachos($query, string $busqueda): void
    {
        if ($busqueda === '') {
            return;
        }

        $op = $this->likeOperator();
        $like = $this->likeContains($busqueda);
        $placaNeedle = $this->placaNormalizada($busqueda);
        $placasOperador = $this->placasDeOperadorQueCoincide($busqueda);

        $query->where(function ($w) use ($op, $like, $busqueda, $placaNeedle, $placasOperador): void {
            $w->where('placa', $op, $like)
                ->orWhere('conductor', $op, $like)
                ->orWhere('empresa', $op, $like)
                ->orWhereHas('user', static function ($u) use ($op, $like): void {
                    $u->where('name', $op, $like);
                })
                ->orWhereHas('ingresos', static function ($ing) use ($op, $like): void {
                    $ing->where('id_producto', $op, $like);
                });

            if ($placaNeedle !== '') {
                $w->orWhereRaw(
                    "UPPER(REPLACE(REPLACE(COALESCE(placa, ''), ' ', ''), '-', '')) LIKE ?",
                    ['%'.$placaNeedle.'%']
                );
            }

            if (DB::getDriverName() === 'pgsql') {
                // realizado_at se guarda sin zona en la zona de la app (UTC en el 205); se busca
                // contra la misma hora local de operación que ve el usuario en pantalla.
                $w->orWhereRaw(
                    "to_char((realizado_at AT TIME ZONE ?) AT TIME ZONE ?, 'DD/MM/YYYY HH24:MI') ILIKE ?",
                    [(string) config('app.timezone', 'UTC'), FechaHoraLocalUi::timezoneOperacion(), $like]
                );
            } else {
                $w->orWhere('realizado_at', 'like', $like);
            }

            if ($placasOperador !== []) {
                $placeholders = implode(',', array_fill(0, count($placasOperador), '?'));
                $w->orWhereRaw(
                    "UPPER(REPLACE(REPLACE(COALESCE(placa, ''), ' ', ''), '-', '')) IN ({$placeholders})",
                    $placasOperador
                );
            }

            if (preg_match('/^\d{1,6}$/', $busqueda) === 1) {
                $numero = (int) $busqueda;
                if ($numero > 0) {
                    $id = (int) Despacho::query()->orderBy('id')->offset($numero - 1)->limit(1)->value('id');
                    if ($id > 0) {
                        $w->orWhere('id', $id);
                    }
                }
            }
        });
    }

    /** @return list<string> */
    private function placasDeOperadorQueCoincide(string $busqueda): array
    {
        $placas = [];
        foreach (DespachoOperadorPlaca::filasParaDespacho() as $fila) {
            $operador = (string) ($fila['operador'] ?? '');
            if ($operador === '' || mb_stripos($operador, $busqueda) === false) {
                continue;
            }
            $placa = $this->placaNormalizada((string) ($fila['placa'] ?? ''));
            if ($placa !== '') {
                $placas[$placa] = $placa;
            }
        }

        return array_values($placas);
    }

    /**
     * @param  Collection<int, DespachoImportacion>  $importaciones
     * @return Collection<int, DespachoImportacion>
     */
    private function filtrarImportaciones(Collection $importaciones, string $busqueda): Collection
    {
        if ($busqueda === '') {
            return $importaciones;
        }

        return $importaciones
            ->filter(fn (DespachoImportacion $imp): bool => $this->importacionCoincide($imp, $busqueda))
            ->values();
    }

    private function importacionCoincide(DespachoImportacion $imp, string $busqueda): bool
    {
        $operador = DespachoOperadorPlaca::operadorPorPlaca((string) ($imp->placa ?? ''));
        $textos = [
            (string) $imp->numeroConsecutivo(),
            (string) ($imp->placa ?? ''),
            $this->placaNormalizada((string) ($imp->placa ?? '')),
            (string) ($imp->conductor ?? ''),
            $operador,
            (string) ($imp->destino_general ?? ''),
            (string) ($imp->archivo_original ?? ''),
            (string) ($imp->user?->name ?? ''),
            FechaHoraLocalUi::fechaHora($imp->created_at, 'd/m/Y H:i'),
        ];

        foreach ($imp->codigos as $codigoRow) {
            $textos[] = (string) ($codigoRow->codigo_excel ?? '');
            $textos[] = (string) ($codigoRow->codigo_original ?? '');
        }

        return $this->algunTextoCoincide($textos, $busqueda);
    }

    /**
     * @param  list<array<string, mixed>>  $alistamientos
     * @return list<array<string, mixed>>
     */
    private function filtrarAlistamientos(array $alistamientos, string $busqueda): array
    {
        if ($busqueda === '') {
            return $alistamientos;
        }

        return array_values(array_filter(
            $alistamientos,
            function (array $a) use ($busqueda): bool {
                return $this->algunTextoCoincide([
                    (string) ($a['placa'] ?? ''),
                    $this->placaNormalizada((string) ($a['placa'] ?? '')),
                    (string) ($a['conductor'] ?? ''),
                    (string) ($a['empresa'] ?? ''),
                    (string) ($a['user_name'] ?? ''),
                    (string) ($a['opened_at'] ?? ''),
                ], $busqueda);
            }
        ));
    }

    /** @param  list<string>  $textos */
    private function algunTextoCoincide(array $textos, string $busqueda): bool
    {
        $needle = mb_strtolower($busqueda);
        $placaNeedle = $this->placaNormalizada($busqueda);

        foreach ($textos as $texto) {
            $valor = (string) $texto;
            if ($valor !== '' && mb_stripos($valor, $busqueda) !== false) {
                return true;
            }
            if ($placaNeedle !== '' && str_contains($this->placaNormalizada($valor), $placaNeedle)) {
                return true;
            }
            if ($needle !== '' && str_contains(mb_strtolower($valor), $needle)) {
                return true;
            }
        }

        return false;
    }
}
