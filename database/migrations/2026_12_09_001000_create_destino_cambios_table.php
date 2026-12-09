<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('destino_cambios', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ingreso_lengua_local_id')
                ->nullable()
                ->constrained('ingreso_lenguas_locales')
                ->nullOnDelete();
            $table->string('id_producto', 80)->index();
            $table->text('destino_anterior')->nullable();
            $table->text('destino_nuevo')->nullable();
            // sirt_alta | sirt | manual | devolucion
            $table->string('origen', 32)->index();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('changed_at')->useCurrent()->index();
            $table->timestamps();

            $table->index(['ingreso_lengua_local_id', 'changed_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('destino_cambios');
    }
};
