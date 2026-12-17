<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DestinoCambio extends Model
{
    protected $table = 'destino_cambios';

    protected $fillable = [
        'ingreso_lengua_local_id',
        'id_producto',
        'tipo',
        'destino_anterior',
        'destino_nuevo',
        'origen',
        'user_id',
        'changed_at',
    ];

    protected function casts(): array
    {
        return [
            'changed_at' => 'datetime',
        ];
    }

    public function ingreso(): BelongsTo
    {
        return $this->belongsTo(IngresoLenguaLocal::class, 'ingreso_lengua_local_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
