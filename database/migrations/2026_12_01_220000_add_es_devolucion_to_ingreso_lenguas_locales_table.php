<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ingreso_lenguas_locales', function (Blueprint $table) {
            $table->boolean('es_devolucion')->default(false)->after('es_salida');
            $table->unsignedBigInteger('id_vehiculo_asignado_devolucion')->nullable()->after('es_devolucion');
            $table->timestamp('devolucion_ingresado_at')->nullable()->after('id_vehiculo_asignado_devolucion');
            $table->index('es_devolucion');
            $table->index('id_vehiculo_asignado_devolucion');
        });
    }

    public function down(): void
    {
        Schema::table('ingreso_lenguas_locales', function (Blueprint $table) {
            $table->dropIndex(['es_devolucion']);
            $table->dropIndex(['id_vehiculo_asignado_devolucion']);
            $table->dropColumn(['es_devolucion', 'id_vehiculo_asignado_devolucion', 'devolucion_ingresado_at']);
        });
    }
};
