<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Despacho extends Model
{
    protected $fillable = [
        'user_id',
        'id_vehiculo_asignado',
        'empresa',
        'conductor',
        'placa',
        'realizado_at',
    ];

    protected function casts(): array
    {
        return [
            'realizado_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Filas de inventario marcadas en este despacho. */
    public function ingresos(): HasMany
    {
        return $this->hasMany(IngresoLenguaLocal::class, 'despacho_id');
    }

    /**
     * Consecutivo operativo (avisos / documentos): cantidad de despachos con id ≤ este.
     * No es el autoincrement crudo (puede haber huecos si se borraron filas).
     */
    public function numeroOperativo(): int
    {
        $n = (int) static::query()->where('id', '<=', (int) $this->id)->count();

        return $n > 0 ? $n : (int) static::query()->count();
    }

    /** Próximo consecutivo si se cerrara un despacho ahora (sin contar lotes Excel reservados). */
    public static function siguienteNumeroBase(): int
    {
        return (int) static::query()->count() + 1;
    }
}
