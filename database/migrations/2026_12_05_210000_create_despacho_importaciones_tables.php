<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('despacho_importaciones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('archivo_original', 255)->nullable();
            $table->string('conductor', 255)->nullable();
            $table->string('placa', 64)->nullable();
            $table->string('destino_general', 255)->nullable();
            $table->dateTime('fecha_expedicion')->nullable();
            $table->unsignedInteger('total_codigos')->default(0);
            $table->unsignedInteger('total_en_inventario')->default(0);
            $table->string('estado', 32)->default('pendiente'); // pendiente|en_alistamiento|cerrado
            $table->foreignId('despacho_id')->nullable()->constrained('despachos')->nullOnDelete();
            $table->timestamps();

            $table->index(['estado', 'created_at']);
        });

        Schema::create('despacho_importacion_codigos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('despacho_importacion_id')
                ->constrained('despacho_importaciones')
                ->cascadeOnDelete();
            $table->string('codigo_excel', 64);
            $table->string('codigo_original', 64)->nullable();
            $table->string('descripcion', 32)->nullable(); // LENGUA|COLA|PRODUCTO
            $table->boolean('en_inventario')->default(false);
            $table->foreignId('ingreso_lengua_local_id')->nullable()->constrained('ingreso_lenguas_locales')->nullOnDelete();
            $table->timestamps();

            $table->unique(['despacho_importacion_id', 'codigo_excel'], 'despacho_imp_cod_unique');
            $table->index(['despacho_importacion_id', 'en_inventario']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('despacho_importacion_codigos');
        Schema::dropIfExists('despacho_importaciones');
    }
};
