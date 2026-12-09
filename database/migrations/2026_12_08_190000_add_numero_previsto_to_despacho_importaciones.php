<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('despacho_importaciones', function (Blueprint $table) {
            $table->unsignedInteger('numero_previsto')->nullable()->after('total_en_inventario');
            $table->index('numero_previsto');
        });

        // Asigna consecutivos a lotes abiertos según orden de creación,
        // a partir del conteo actual de despachos realizados.
        $base = (int) DB::table('despachos')->count();
        $abiertos = DB::table('despacho_importaciones')
            ->whereIn('estado', ['pendiente', 'en_alistamiento'])
            ->orderBy('id')
            ->get(['id']);

        $n = $base;
        foreach ($abiertos as $row) {
            $n++;
            DB::table('despacho_importaciones')
                ->where('id', $row->id)
                ->update(['numero_previsto' => $n]);
        }
    }

    public function down(): void
    {
        Schema::table('despacho_importaciones', function (Blueprint $table) {
            $table->dropIndex(['numero_previsto']);
            $table->dropColumn('numero_previsto');
        });
    }
};
