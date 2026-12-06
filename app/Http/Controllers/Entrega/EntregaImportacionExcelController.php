<?php

namespace App\Http\Controllers\Entrega;

use App\Http\Controllers\Controller;
use App\Models\DespachoImportacion;
use App\Services\Despacho\DespachoImportacionRegistrar;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Throwable;

class EntregaImportacionExcelController extends Controller
{
    public function create(): View
    {
        $pendientes = DespachoImportacion::query()
            ->pendientes()
            ->with('user')
            ->orderByDesc('id')
            ->limit(30)
            ->get();

        return view('entrega-conformidad.importar-excel', [
            'pendientes' => $pendientes,
        ]);
    }

    public function store(Request $request, DespachoImportacionRegistrar $registrar): RedirectResponse
    {
        $validated = $request->validate([
            // SIRT descarga .xls; también se acepta .xlsx. `extensions` evita fallos de MIME raros.
            'excel_file' => ['required', 'file', 'extensions:xls,xlsx', 'max:5120'],
        ], [
            'excel_file.required' => 'Seleccione un archivo Excel (.xls o .xlsx).',
            'excel_file.extensions' => 'Solo se aceptan archivos .xls o .xlsx (el de SIRT suele ser .xls).',
            'excel_file.max' => 'El archivo no debe superar 5 MB.',
        ]);

        try {
            $importacion = $registrar->desdeUpload(
                $validated['excel_file'],
                $request->user()?->id,
            );
        } catch (Throwable $e) {
            report($e);

            return back()->with(
                'import_error',
                config('app.debug')
                    ? $e->getMessage()
                    : 'No se pudo procesar el Excel. Verifique el formato (mapa de despacho) y que sea .xls o .xlsx.'
            );
        }

        $stats = $importacion->resultadoImport ?? [
            'fusionado' => false,
            'agregados' => (int) $importacion->total_codigos,
            'omitidos' => 0,
            'agregados_en_inventario' => (int) $importacion->total_en_inventario,
        ];
        $agregados = (int) ($stats['agregados'] ?? 0);
        $omitidos = (int) ($stats['omitidos'] ?? 0);
        $conStock = (int) ($stats['agregados_en_inventario'] ?? 0);

        if (! empty($stats['fusionado'])) {
            $msg = $agregados > 0
                ? "Importación #{$importacion->id} actualizada (misma placa): +{$agregados} lengua(s) nuevas ({$conStock} con stock)."
                : "Importación #{$importacion->id}: no había códigos nuevos; se mantiene el lote abierto de esa placa.";
        } else {
            $msg = "Importación #{$importacion->id}: {$importacion->total_en_inventario} lengua(s) con stock de {$importacion->total_codigos}.";
        }
        if ($omitidos > 0) {
            $msg .= " Se omitieron {$omitidos} código(s) que ya estaban en un lote pendiente/alistamiento.";
        }

        return redirect()
            ->route('entrega.conformidad', ['importacion' => $importacion->id])
            ->with('import_ok', $msg);
    }

    public function show(DespachoImportacion $importacion): View
    {
        $importacion->load(['codigos', 'user', 'despacho']);

        // Solo lenguas en pantalla (importaciones viejas pudieron traer cola/producto).
        $lenguas = $importacion->codigos->filter(static function ($c): bool {
            $desc = strtoupper(trim((string) ($c->descripcion ?? '')));
            if ($desc === 'LENGUA') {
                return true;
            }

            return str_ends_with(trim((string) $c->codigo_excel), '-6000')
                || str_ends_with(trim((string) ($c->codigo_original ?? '')), '-1001');
        })->values();

        $enInventario = $lenguas->where('en_inventario', true)->values();
        $sinInventario = $lenguas->where('en_inventario', false)->values();

        return view('entrega-conformidad.importacion-detalle', [
            'importacion' => $importacion,
            'enInventario' => $enInventario,
            'sinInventario' => $sinInventario,
            'totalLenguas' => $lenguas->count(),
            'totalLenguasEnInventario' => $enInventario->count(),
        ]);
    }
}
