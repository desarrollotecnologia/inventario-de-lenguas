<?php

namespace App\Support;

use Carbon\Carbon;
use Carbon\CarbonInterface;

/**
 * Fechas operativas de lenguas en inventario (zona {@see self::zona()}).
 *
 * - Vencimiento: fecha_registro + 4 días calendario.
 * - Vida útil: días hasta ese vencimiento (positivo / 0 / negativo).
 * - Días en cava: días calendario desde fecha_registro hasta hoy (antigüedad en stock).
 *
 * UI: columna «Días en cava» en Inventario (`inventario-lenguas/_listado`) y Excel export.
 */
class VencimientoLengua
{
    public static function zona(): string
    {
        return (string) config('ingresos_lenguas.fecha_operacion_timezone', 'America/Bogota');
    }

    public static function fechaVencimiento(?CarbonInterface $fechaRegistro): ?Carbon
    {
        if ($fechaRegistro === null) {
            return null;
        }

        $z = self::zona();
        $base = Carbon::parse($fechaRegistro->format('Y-m-d'), $z)->startOfDay();

        return $base->copy()->addDays(4);
    }

    /**
     * Días hasta la fecha de vencimiento (hoy en zona operación vs. vencimiento a medianoche local).
     * Positivo: faltan N días; cero: vence hoy; negativo: vencido hace N días.
     */
    public static function diasHastaVencimiento(?CarbonInterface $fechaRegistro): ?int
    {
        if ($fechaRegistro === null) {
            return null;
        }

        $v = self::fechaVencimiento($fechaRegistro);
        $hoy = Carbon::now(self::zona())->startOfDay();

        return (int) $hoy->diffInDays($v, false);
    }

    public static function fechaVencimientoTexto(?CarbonInterface $fechaRegistro, string $pattern = 'Y-m-d'): string
    {
        $v = self::fechaVencimiento($fechaRegistro);

        return $v === null ? '—' : $v->format($pattern);
    }

    public static function diasHastaVencimientoTexto(?CarbonInterface $fechaRegistro): string
    {
        $n = self::diasHastaVencimiento($fechaRegistro);
        if ($n === null) {
            return '—';
        }

        $palabra = abs($n) === 1 ? 'día' : 'días';

        return $n.' '.$palabra;
    }

    /**
     * Días calendario que la lengua lleva en inventario/cava
     * (hoy en zona operación − fecha de registro). 0 = ingresó hoy.
     */
    public static function diasEnCava(?CarbonInterface $fechaRegistro): ?int
    {
        if ($fechaRegistro === null) {
            return null;
        }

        $z = self::zona();
        $base = Carbon::parse($fechaRegistro->format('Y-m-d'), $z)->startOfDay();
        $hoy = Carbon::now($z)->startOfDay();

        return (int) $base->diffInDays($hoy, false);
    }

    public static function diasEnCavaTexto(?CarbonInterface $fechaRegistro): string
    {
        $n = self::diasEnCava($fechaRegistro);
        if ($n === null) {
            return '—';
        }

        $palabra = abs($n) === 1 ? 'día' : 'días';

        return $n.' '.$palabra;
    }

    /**
     * Rango de fecha_registro (Y-m-d) para lenguas que vencen hoy o mañana
     * (días hasta vencimiento 0–1 = registro hace 4 o 3 días).
     *
     * @return array{desde: string, hasta: string}
     */
    public static function rangoFechaRegistroPorVencer(?CarbonInterface $hoy = null): array
    {
        $hoy = ($hoy ?? Carbon::now(self::zona()))->copy()->timezone(self::zona())->startOfDay();

        return [
            'desde' => $hoy->copy()->subDays(4)->format('Y-m-d'),
            'hasta' => $hoy->copy()->subDays(3)->format('Y-m-d'),
        ];
    }

    /**
     * fecha_registro estrictamente anterior a (hoy − 4 días) ⇒ ya vencidas.
     */
    public static function fechaRegistroVencidasAntesDe(?CarbonInterface $hoy = null): string
    {
        $hoy = ($hoy ?? Carbon::now(self::zona()))->copy()->timezone(self::zona())->startOfDay();

        return $hoy->copy()->subDays(4)->format('Y-m-d');
    }
}
