<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DespachoImportacionCodigo extends Model
{
    protected $table = 'despacho_importacion_codigos';

    protected $fillable = [
        'despacho_importacion_id',
        'codigo_excel',
        'codigo_original',
        'descripcion',
        'en_inventario',
        'ingreso_lengua_local_id',
    ];

    protected function casts(): array
    {
        return [
            'en_inventario' => 'boolean',
        ];
    }

    public function importacion(): BelongsTo
    {
        return $this->belongsTo(DespachoImportacion::class, 'despacho_importacion_id');
    }

    public function ingreso(): BelongsTo
    {
        return $this->belongsTo(IngresoLenguaLocal::class, 'ingreso_lengua_local_id');
    }
}
