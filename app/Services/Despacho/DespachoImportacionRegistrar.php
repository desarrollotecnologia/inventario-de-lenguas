<?php

namespace App\Services\Despacho;

use App\Models\DespachoImportacion;
use App\Models\DespachoImportacionCodigo;
use App\Support\DespachoInventarioMatch;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use RuntimeException;

final class DespachoImportacionRegistrar
{
    public function __construct(
        protected DespachoExcelCodigosExtractor $extractor,
    ) {}

    public function desdeUpload(UploadedFile $file, ?int $userId): DespachoImportacion
    {
        $path = $file->getRealPath();
        if ($path === false || $path === '') {
            throw new RuntimeException('No se pudo leer el archivo subido.');
        }

        $parsed = $this->extractor->extract($path);
        if ($parsed['codigos'] === []) {
            throw new RuntimeException(
                'No se encontraron lenguas en el Excel (códigos ####-#####-1001 desde la fila 15; se normalizan a -6000).'
            );
        }

        return DB::transaction(function () use ($parsed, $file, $userId): DespachoImportacion {
            $placaNorm = DespachoImportacion::normalizarPlaca(
                isset($parsed['placa']) ? (string) $parsed['placa'] : null
            );

            $existente = null;
            if ($placaNorm !== '') {
                $existente = DespachoImportacion::query()
                    ->pendientes()
                    ->whereRaw(
                        "UPPER(REPLACE(REPLACE(COALESCE(placa, ''), ' ', ''), '-', '')) = ?",
                        [$placaNorm]
                    )
                    ->orderByDesc('id')
                    ->lockForUpdate()
                    ->first();
            }

            /** @var array<string, true> $codigosEnLotesAbiertos */
            $codigosEnLotesAbiertos = [];
            $codigosAbiertos = DespachoImportacionCodigo::query()
                ->whereHas('importacion', static function ($q): void {
                    $q->pendientes();
                })
                ->pluck('codigo_excel');
            foreach ($codigosAbiertos as $codigoAbierto) {
                $c = trim((string) $codigoAbierto);
                if ($c !== '') {
                    $codigosEnLotesAbiertos[$c] = true;
                }
            }

            /** @var list<int> $ingresosReservados */
            $ingresosReservados = DespachoImportacionCodigo::query()
                ->whereHas('importacion', static function ($q): void {
                    $q->pendientes();
                })
                ->whereNotNull('ingreso_lengua_local_id')
                ->pluck('ingreso_lengua_local_id')
                ->map(static fn ($id): int => (int) $id)
                ->filter(static fn (int $id): bool => $id > 0)
                ->unique()
                ->values()
                ->all();

            $itemsNuevos = [];
            $omitidos = 0;
            $vistosEnArchivo = [];
            foreach ($parsed['codigos'] as $item) {
                $codigo = trim((string) ($item['codigo_excel'] ?? ''));
                if ($codigo === '') {
                    continue;
                }
                if (isset($vistosEnArchivo[$codigo])) {
                    $omitidos++;

                    continue;
                }
                $vistosEnArchivo[$codigo] = true;

                if (isset($codigosEnLotesAbiertos[$codigo])) {
                    $omitidos++;

                    continue;
                }

                $itemsNuevos[] = $item;
            }

            if ($itemsNuevos === [] && $existente === null) {
                throw new RuntimeException(
                    'Todos los códigos del Excel ya están en una importación pendiente o en alistamiento. No se creó un lote nuevo.'
                );
            }

            $fusionado = $existente !== null;
            if ($existente !== null) {
                $importacion = $existente;
                $importacion->archivo_original = $file->getClientOriginalName();
                if ($userId !== null) {
                    $importacion->user_id = $userId;
                }
                if (! empty($parsed['conductor'])) {
                    $importacion->conductor = $parsed['conductor'];
                }
                if (! empty($parsed['destino_general'])) {
                    $importacion->destino_general = $parsed['destino_general'];
                }
                if (! empty($parsed['fecha_expedicion'])) {
                    $importacion->fecha_expedicion = $parsed['fecha_expedicion'];
                }
                if (! empty($parsed['placa'])) {
                    $importacion->placa = $parsed['placa'];
                }
                $importacion->save();
            } else {
                $importacion = DespachoImportacion::query()->create([
                    'user_id' => $userId,
                    'archivo_original' => $file->getClientOriginalName(),
                    'conductor' => $parsed['conductor'],
                    'placa' => $parsed['placa'],
                    'destino_general' => $parsed['destino_general'],
                    'fecha_expedicion' => $parsed['fecha_expedicion'],
                    'total_codigos' => 0,
                    'total_en_inventario' => 0,
                    'numero_previsto' => DespachoImportacion::asignarSiguienteNumeroPrevisto(),
                    'estado' => DespachoImportacion::ESTADO_PENDIENTE,
                ]);
            }

            // Lotes viejos o fusión sin número: reservar en la misma cola de despachos.
            if ((int) ($importacion->numero_previsto ?? 0) <= 0) {
                DespachoImportacion::asignarSiguienteNumeroPrevisto($importacion);
                $importacion->refresh();
            }

            $agregados = 0;
            $agregadosEnInventario = 0;
            $usadosIngresoIds = array_fill_keys($ingresosReservados, true);

            foreach ($itemsNuevos as $item) {
                $excluir = array_map('intval', array_keys($usadosIngresoIds));
                $ingreso = DespachoInventarioMatch::findAvailableRow($item['codigo_excel'], $excluir);

                $tieneInv = $ingreso !== null;
                if ($tieneInv) {
                    $usadosIngresoIds[(int) $ingreso->id] = true;
                    $agregadosEnInventario++;
                }

                DespachoImportacionCodigo::query()->create([
                    'despacho_importacion_id' => $importacion->id,
                    'codigo_excel' => $item['codigo_excel'],
                    'codigo_original' => $item['codigo_original'],
                    'descripcion' => $item['descripcion'],
                    'en_inventario' => $tieneInv,
                    'ingreso_lengua_local_id' => $tieneInv ? (int) $ingreso->id : null,
                ]);
                $agregados++;
            }

            $importacion->load('codigos');
            $importacion->total_codigos = $importacion->codigos->count();
            $importacion->total_en_inventario = $importacion->codigos->where('en_inventario', true)->count();
            $importacion->save();

            $fresh = $importacion->fresh(['codigos']);
            $fresh->resultadoImport = [
                'fusionado' => $fusionado,
                'agregados' => $agregados,
                'omitidos' => $omitidos,
                'agregados_en_inventario' => $agregadosEnInventario,
            ];

            return $fresh;
        });
    }
}
