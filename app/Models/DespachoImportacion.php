<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DespachoImportacion extends Model
{
    public const ESTADO_PENDIENTE = 'pendiente';

    public const ESTADO_EN_ALISTAMIENTO = 'en_alistamiento';

    public const ESTADO_CERRADO = 'cerrado';

    /** Prefijo para id sintético de alistamiento (evita choque con id_vehiculo_asignado Colbeef). */
    public const ALISTAMIENTO_ID_BASE = 2_100_000_000;

    protected $table = 'despacho_importaciones';

    /**
     * Metadatos del último alta/fusión (no persistidos).
     *
     * @var array{fusionado: bool, agregados: int, omitidos: int, agregados_en_inventario: int}|null
     */
    public ?array $resultadoImport = null;

    protected $fillable = [
        'user_id',
        'archivo_original',
        'conductor',
        'placa',
        'destino_general',
        'fecha_expedicion',
        'total_codigos',
        'total_en_inventario',
        'numero_previsto',
        'estado',
        'despacho_id',
    ];

    protected function casts(): array
    {
        return [
            'fecha_expedicion' => 'datetime',
            'total_codigos' => 'integer',
            'total_en_inventario' => 'integer',
            'numero_previsto' => 'integer',
        ];
    }

    /**
     * N° de despacho en la misma cola operativa (reservado al importar).
     * Si aún no hay valor, calcula el siguiente libre.
     */
    public function numeroConsecutivo(): int
    {
        $n = (int) ($this->numero_previsto ?? 0);
        if ($n > 0) {
            return $n;
        }

        return self::asignarSiguienteNumeroPrevisto($this);
    }

    /**
     * Calcula (y opcionalmente persiste) el siguiente consecutivo tras despachos
     * realizados y lotes Excel ya numerados.
     */
    public static function asignarSiguienteNumeroPrevisto(?self $importacion = null): int
    {
        if ($importacion !== null && $importacion->exists && (int) ($importacion->numero_previsto ?? 0) > 0) {
            return (int) $importacion->numero_previsto;
        }

        $maxPrevisto = (int) static::query()
            ->whereNotNull('numero_previsto')
            ->max('numero_previsto');
        $siguiente = max(Despacho::query()->count(), $maxPrevisto) + 1;

        if ($importacion !== null && $importacion->exists) {
            $importacion->numero_previsto = $siguiente;
            $importacion->save();
        }

        return $siguiente;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function despacho(): BelongsTo
    {
        return $this->belongsTo(Despacho::class);
    }

    public function codigos(): HasMany
    {
        return $this->hasMany(DespachoImportacionCodigo::class);
    }

    public function scopePendientes($query)
    {
        return $query->whereIn('estado', [self::ESTADO_PENDIENTE, self::ESTADO_EN_ALISTAMIENTO]);
    }

    /** Placa comparable entre Excel y lotes abiertos (mayúsculas, sin espacios ni guiones). */
    public static function normalizarPlaca(?string $placa): string
    {
        $t = strtoupper(trim((string) $placa));

        return preg_replace('/[\s\-]+/', '', $t) ?? '';
    }

    /** Id usado en DespachoAlistamientoEstado / checklist JS (debe ser > 0). */
    public function alistamientoVehiculoId(): int
    {
        return self::ALISTAMIENTO_ID_BASE + (int) $this->id;
    }

    public static function idDesdeAlistamientoVehiculoId(int $vehiculoId): ?int
    {
        if ($vehiculoId <= self::ALISTAMIENTO_ID_BASE) {
            return null;
        }

        return $vehiculoId - self::ALISTAMIENTO_ID_BASE;
    }

    /** ¿Queda alguna lengua del lote aún sin despachar en inventario? */
    public function tieneLenguasPendientesEnInventario(): bool
    {
        $this->loadMissing('codigos');

        foreach ($this->codigos as $codigoRow) {
            $desc = strtoupper(trim((string) ($codigoRow->descripcion ?? '')));
            $codigo = trim((string) $codigoRow->codigo_excel);
            $original = trim((string) ($codigoRow->codigo_original ?? ''));
            $esLengua = $desc === 'LENGUA'
                || str_ends_with($codigo, '-6000')
                || str_ends_with($original, '-1001');
            if (! $esLengua || $codigo === '') {
                continue;
            }
            if (\App\Support\DespachoInventarioMatch::findAvailableRow($codigo) !== null) {
                return true;
            }
        }

        return false;
    }

    /**
     * Cierra lotes pendientes cuyas lenguas ya no están en inventario
     * (p. ej. se despacharon sin enviar despacho_importacion_id).
     *
     * @param  ?int  $despachoId  Despacho recién creado para vincular, si aplica.
     * @param  ?string  $placa  Si se indica, solo lotes de esa placa.
     */
    public static function cerrarPendientesSinInventario(?int $despachoId = null, ?string $placa = null): int
    {
        $q = static::query()->pendientes()->with('codigos');
        if ($placa !== null && trim($placa) !== '') {
            $placaNorm = self::normalizarPlaca($placa);
            $q->whereRaw(
                "UPPER(REPLACE(REPLACE(COALESCE(placa, ''), ' ', ''), '-', '')) = ?",
                [$placaNorm]
            );
        }

        $cerrados = 0;
        foreach ($q->get() as $imp) {
            if ($imp->tieneLenguasPendientesEnInventario()) {
                continue;
            }
            $imp->estado = self::ESTADO_CERRADO;
            if ($despachoId !== null && $despachoId > 0 && $imp->despacho_id === null) {
                $imp->despacho_id = $despachoId;
            }
            $imp->save();
            $cerrados++;
        }

        return $cerrados;
    }
}
