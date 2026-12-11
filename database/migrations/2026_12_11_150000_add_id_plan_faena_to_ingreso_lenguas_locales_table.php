<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ingreso_lenguas_locales', function (Blueprint $table) {
            $table->unsignedBigInteger('id_plan_faena')->nullable()->after('fecha_turno_referencia');
            $table->index('id_plan_faena');
        });
    }

    public function down(): void
    {
        Schema::table('ingreso_lenguas_locales', function (Blueprint $table) {
            $table->dropIndex(['id_plan_faena']);
            $table->dropColumn('id_plan_faena');
        });
    }
};
