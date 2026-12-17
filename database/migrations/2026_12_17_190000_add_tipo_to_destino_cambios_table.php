<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('destino_cambios', function (Blueprint $table) {
            // destino | adicional | salida — reutiliza destino_anterior/nuevo (para etiquetas: «Sí»/«No»).
            $table->string('tipo', 32)->default('destino')->after('id_producto')->index();
        });
    }

    public function down(): void
    {
        Schema::table('destino_cambios', function (Blueprint $table) {
            $table->dropIndex(['tipo']);
            $table->dropColumn('tipo');
        });
    }
};
