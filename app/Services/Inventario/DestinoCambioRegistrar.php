<?php

namespace App\Services\Inventario;

use App\Models\DestinoCambio;
use App\Models\IngresoLenguaLocal;
use Illuminate\Support\Facades\Auth;

/**
 * Registra cambios de destino logístico para la línea de tiempo del producto.
 */
final class DestinoCambioRegistrar
{
    public const ORIGEN_SIRT_ALTA = 'sirt_alta';

    public const ORIGEN_SIRT = 'sirt';

    public const ORIGEN_MANUAL = 'manual';

    public const ORIGEN_DEVOLUCION = 'devolucion';

    public function registrar(
        IngresoLenguaLocal $ingreso,
        ?string $anterior,
        ?string $nuevo,
        string $origen,
        ?int $userId = null,
    ): ?DestinoCambio {
        $anterior = $this->normalizar($anterior);
        $nuevo = $this->normalizar($nuevo);

        if ($anterior === $nuevo) {
            return null;
        }

        return DestinoCambio::query()->create([
            'ingreso_lengua_local_id' => $ingreso->id,
            'id_producto' => (string) $ingreso->id_producto,
            'destino_anterior' => $anterior,
            'destino_nuevo' => $nuevo,
            'origen' => $origen,
            'user_id' => $userId ?? Auth::id(),
            'changed_at' => now(),
        ]);
    }

    private function normalizar(?string $valor): ?string
    {
        if ($valor === null) {
            return null;
        }

        $trim = trim($valor);

        return $trim === '' ? null : $trim;
    }
}
