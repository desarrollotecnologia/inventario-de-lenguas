<?php

namespace App\Http\Controllers\Inventario;

use App\Http\Controllers\Controller;
use App\Services\Inventario\HistorialLenguaConsulta;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HistorialLenguasController extends Controller
{
    public function __construct(
        protected HistorialLenguaConsulta $consulta,
    ) {}

    public function index(Request $request): View
    {
        $q = substr($request->string('q')->trim()->toString(), 0, 80);
        $resultado = $q !== ''
            ? $this->consulta->consultar($q)
            : [
                'encontrado' => false,
                'query' => '',
                'resumen' => null,
                'eventos' => [],
                'serie_cava' => [],
                'sugerencias' => [],
            ];

        $user = $request->user();

        return view('historial-lenguas.index', [
            'q' => $q,
            'resultado' => $resultado,
            'canEntrega' => (bool) $user?->canAccessModule('entrega'),
            'canHistorialDespacho' => (bool) $user?->canAccessModule('historial'),
            'sugerenciasUrl' => route('historial.lenguas.sugerencias', [], false),
        ]);
    }

    public function sugerencias(Request $request): JsonResponse
    {
        $q = substr($request->string('q')->trim()->toString(), 0, 80);

        return response()->json([
            'ok' => true,
            'rows' => $this->consulta->sugerir($q),
        ]);
    }
}
