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
            'lenguas_total' => ['nullable', 'integer', 'min:0', 'max:5000'],
            'lenguas_alistadas' => ['nullable', 'integer', 'min:0', 'max:5000'],
        ]);

        $id = (int) $validated['id_vehiculo_asignado'];
        $action = (string) $validated['action'];
        $progress = [];
        if (array_key_exists('lenguas_total', $validated) && $validated['lenguas_total'] !== null) {
            $progress['lenguas_total'] = (int) $validated['lenguas_total'];
        }
        if (array_key_exists('lenguas_alistadas', $validated) && $validated['lenguas_alistadas'] !== null) {
            $progress['lenguas_alistadas'] = (int) $validated['lenguas_alistadas'];
        }

        if ($action === 'close') {
            DespachoAlistamientoEstado::close($id);
        } elseif ($action === 'activity') {
            DespachoAlistamientoEstado::activity($id, $progress);
        } else {
            DespachoAlistamientoEstado::heartbeat($id, $progress);
        }

        return response()->json([
            'ok' => true,
            'action' => $action,
        ]);
    }
}
