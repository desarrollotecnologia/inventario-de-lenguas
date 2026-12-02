<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ingreso_lenguas_locales', function (Blueprint $table) {
            $table->string('devolucion_operador', 255)->nullable()->after('devolucion_ingresado_at');
            $table->string('devolucion_placa', 64)->nullable()->after('devolucion_operador');
            $table->string('devolucion_conductor', 255)->nullable()->after('devolucion_placa');
        });
    }

    public function down(): void
    {
        Schema::table('ingreso_lenguas_locales', function (Blueprint $table) {
            $table->dropColumn(['devolucion_operador', 'devolucion_placa', 'devolucion_conductor']);
        });
    }
};
