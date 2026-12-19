<?php

use App\Models\DecomisoManual;
use Illuminate\Database\Migrations\Migration;

/**
 * Los decomisos manuales guardaban fecha y hora con now() en UTC.
 * created_at sigue siendo el instante real; se reescribe el reloj visible a America/Bogota.
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->reescribirReloj((string) config('ingresos_lenguas.fecha_operacion_timezone', 'America/Bogota'));
    }

    public function down(): void
    {
        $this->reescribirReloj('UTC');
    }

    private function reescribirReloj(string $timezone): void
    {
        DecomisoManual::query()->orderBy('id')->chunkById(100, function ($rows) use ($timezone): void {
            foreach ($rows as $row) {
                if ($row->created_at === null) {
                    continue;
                }

                $local = $row->created_at->copy()->timezone($timezone);
                $row->timestamps = false;
                $row->forceFill([
                    'fecha_registro' => $local->toDateString(),
                    'hora_registro' => $local->format('H:i:s'),
                ])->saveQuietly();
            }
        });
    }
};
