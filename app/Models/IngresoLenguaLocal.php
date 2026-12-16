<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IngresoLenguaLocal extends Model
{
    protected $table = 'ingreso_lenguas_locales';

    protected $fillable = [
        'insensibilizacion_id',
        'id_producto',
        'fecha_registro',
        'hora_registro',
        'propietario',
        'destino',
        'destino_local',
        'es_adicional',
        'es_salida',
        'es_devolucion',
        'id_vehiculo_asignado_devolucion',
        'devolucion_ingresado_at',
        'devolucion_operador',
        'devolucion_placa',
        'devolucion_conductor',
        'devolucion_motivo',
        'peso',
        'fecha_turno_referencia',
        'id_plan_faena',
        'programacion',
        'fecha_programacion_despacho',
        'imported_at',
        'user_id',
        'despacho_id',
        'desposte_id',
        'despachado_at',
    ];

    protected function casts(): array
    {
        return [
            'fecha_registro' => 'date',
            'fecha_turno_referencia' => 'date',
            'id_plan_faena' => 'integer',
            'fecha_programacion_despacho' => 'date',
            'peso' => 'float',
            'es_adicional' => 'boolean',
            'es_salida' => 'boolean',
            'es_devolucion' => 'boolean',
            'destino_local' => 'boolean',
            'imported_at' => 'datetime',
            'despachado_at' => 'datetime',
            'devolucion_ingresado_at' => 'datetime',
            'id_vehiculo_asignado_devolucion' => 'integer',
        ];
    }

    /** Registros aún disponibles en inventario (no finalizados en despacho). */
    public function scopeSinDespachar(Builder $query): Builder
    {
        return $query->whereNull('despachado_at');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function despacho(): BelongsTo
    {
        return $this->belongsTo(Despacho::class, 'despacho_id');
    }

    public function desposte(): BelongsTo
    {
        return $this->belongsTo(Desposte::class, 'desposte_id');
    }
}
