<?php

namespace App\Services\Inventario;

use App\Models\DestinoCambio;
use App\Models\IngresoLenguaLocal;
use Illuminate\Support\Facades\Auth;

/**
 * Registra cambios de destino y etiquetas (ADI./SAL.) para la línea de tiempo del producto.
 */
final class DestinoCambioRegistrar
{
    public const ORIGEN_SIRT_ALTA = 'sirt_alta';

    public const ORIGEN_SIRT = 'sirt';

    public const ORIGEN_MANUAL = 'manual';

    public const ORIGEN_DEVOLUCION = 'devolucion';

    public const TIPO_DESTINO = 'destino';

    public const TIPO_ADICIONAL = 'adicional';

    public const TIPO_SALIDA = 'salida';

    public function registrar(
        IngresoLenguaLocal $ingreso,
        ?string $anterior,
        ?string $nuevo,
        string $origen,
        ?int $userId = null,
    ): ?DestinoCambio {
        return $this->crear(
            $ingreso,
            self::TIPO_DESTINO,
            $this->normalizar($anterior),
            $this->normalizar($nuevo),
            $origen,
            $userId,
        );
    }

    /**
     * Marca o desmarca ADI. / SAL. (valores «Sí» / «No» en la bitácora).
     */
    public function registrarEtiqueta(
        IngresoLenguaLocal $ingreso,
        string $tipo,
        bool $anterior,
        bool $nuevo,
        string $origen = self::ORIGEN_MANUAL,
        ?int $userId = null,
    ): ?DestinoCambio {
        if (! in_array($tipo, [self::TIPO_ADICIONAL, self::TIPO_SALIDA], true)) {
            return null;
        }

        return $this->crear(
            $ingreso,
            $tipo,
            $anterior ? 'Sí' : 'No',
            $nuevo ? 'Sí' : 'No',
            $origen,
            $userId,
        );
    }

    private function crear(
        IngresoLenguaLocal $ingreso,
        string $tipo,
        ?string $anterior,
        ?string $nuevo,
        string $origen,
        ?int $userId,
    ): ?DestinoCambio {
        if ($anterior === $nuevo) {
            return null;
        }

        return DestinoCambio::query()->create([
            'ingreso_lengua_local_id' => $ingreso->id,
            'id_producto' => (string) $ingreso->id_producto,
            'tipo' => $tipo,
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
