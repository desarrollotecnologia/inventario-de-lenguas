<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ingreso_lenguas_locales', function (Blueprint $table) {
            // Sigla de programación SIRT (MxM, MxJ, JxV, …) tomada del nombre de la sucursal asignada.
            $table->string('programacion', 20)->nullable()->after('id_plan_faena');
            // fecha_programacion_despacho de la última asignación de destino (parte_producto_empresa_local).
            $table->date('fecha_programacion_despacho')->nullable()->after('programacion');
        });
    }

    public function down(): void
    {
        Schema::table('ingreso_lenguas_locales', function (Blueprint $table) {
            $table->dropColumn(['programacion', 'fecha_programacion_despacho']);
        });
    }
};
