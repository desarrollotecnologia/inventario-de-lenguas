<?php

namespace App\Http\Controllers\Despacho;

use App\Http\Controllers\Controller;
use App\Support\DespachoAlistamientoEstado;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DespachoAlistamientoEstadoController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'id_vehiculo_asignado' => ['required', 'integer', 'min:1'],
            'action' => ['required', 'string', 'in:heartbeat,activity,close'],
        ]);

        $id = (int) $validated['id_vehiculo_asignado'];
        $action = (string) $validated['action'];

        if ($action === 'close') {
            DespachoAlistamientoEstado::close($id);
        } elseif ($action === 'activity') {
            DespachoAlistamientoEstado::activity($id);
        } else {
            DespachoAlistamientoEstado::heartbeat($id);
        }

        return response()->json([
            'ok' => true,
            'action' => $action,
        ]);
    }
}

