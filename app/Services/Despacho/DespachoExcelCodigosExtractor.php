<?php

namespace App\Services\Despacho;

use Carbon\Carbon;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use RuntimeException;
use Throwable;

/**
 * Extrae cabecera + códigos de un Excel de despacho (mapa docs/MODULO_IMPORTAR_DESPACHO.md).
 * Soporta .xls (SIRT) y .xlsx vía PhpSpreadsheet.
 */
final class DespachoExcelCodigosExtractor
{
    /**
     * @return array{
     *   fecha_expedicion: ?Carbon,
     *   placa: string,
     *   conductor: string,
     *   destino_general: string,
     *   codigos: list<array{codigo_excel: string, codigo_original: string, descripcion: string}>
     * }
     */
    public function extract(string $absolutePath): array
    {
        $rows = $this->loadRows($absolutePath);
        if ($rows === []) {
            throw new RuntimeException('El Excel está vacío o no se pudo leer la hoja.');
        }

        $fechaExpedicion = $this->parseFecha($rows[5][2] ?? null);
        $placa = trim((string) ($rows[5][5] ?? ''));
        if ($placa === '') {
            $placa = 'SXT 135';
        }
        $conductor = trim((string) ($rows[7][2] ?? ''));
        if ($conductor === '') {
            $conductor = 'Sin conductor';
        }
        $destinoGeneral = trim((string) ($rows[9][2] ?? ''));
        if ($destinoGeneral === '') {
            $destinoGeneral = 'TEMP1';
        }

        $codigos = [];
        $vistos = [];
        $count = count($rows);

        for ($i = 14; $i < $count; $i++) {
            $row = $rows[$i];
            $rawCell = trim((string) ($row[0] ?? ''));
            if ($rawCell === '') {
                continue;
            }

            $partes = explode(' ', $rawCell, 2);
            $codigo = trim((string) ($partes[0] ?? $rawCell));
            if ($codigo === '' || ! preg_match('/^\d{4}-\d{5}-\d{4}$/', $codigo)) {
                continue;
            }

            // Solo lenguas: -1001 → {base}-6000. Colas y demás productos se ignoran.
            if (! str_ends_with($codigo, '-1001')) {
                continue;
            }

            $codigoFinal = $this->obtenerCodigoBase($codigo).'-6000';
            if (isset($vistos[$codigoFinal])) {
                continue;
            }
            $vistos[$codigoFinal] = true;

            $codigos[] = [
                'codigo_excel' => $codigoFinal,
                'codigo_original' => $codigo,
                'descripcion' => 'LENGUA',
            ];
        }

        return [
            'fecha_expedicion' => $fechaExpedicion,
            'placa' => $placa,
            'conductor' => $conductor,
            'destino_general' => $destinoGeneral,
            'codigos' => $codigos,
        ];
    }

    /**
     * @return array<int, array<int, mixed>>
     */
    private function loadRows(string $absolutePath): array
    {
        $previousHandler = set_error_handler(static function (int $severity, string $message) {
            // Logos SIRT: libpng avisa iCCP y Laravel lo eleva a excepción.
            if (str_contains($message, 'iCCP') || str_contains($message, 'libpng')) {
                return true;
            }

            return false;
        });

        try {
            // Solo valores: evita cargar dibujos/logos del .xls de SIRT.
            $reader = IOFactory::createReaderForFile($absolutePath);
            $reader->setReadDataOnly(true);
            if (method_exists($reader, 'setIncludeCharts')) {
                $reader->setIncludeCharts(false);
            }

            $spreadsheet = $reader->load($absolutePath);
            $sheet = $spreadsheet->getActiveSheet();
            /** @var array<int, array<int, mixed>> $rows */
            $rows = $sheet->toArray(null, true, true, false);
            $spreadsheet->disconnectWorksheets();
            unset($spreadsheet, $reader);

            return $rows;
        } catch (Throwable $e) {
            throw new RuntimeException(
                'No se pudo leer el Excel (.xls/.xlsx). '.$e->getMessage(),
                0,
                $e
            );
        } finally {
            if ($previousHandler !== null) {
                set_error_handler($previousHandler);
            } else {
                restore_error_handler();
            }
        }
    }

    private function obtenerCodigoBase(string $codigo): string
    {
        $partes = explode('-', $codigo);
        if (count($partes) >= 3) {
            return $partes[0].'-'.$partes[1];
        }

        return $codigo;
    }

    private function parseFecha(mixed $fecha): ?Carbon
    {
        if ($fecha === null || $fecha === '') {
            return null;
        }

        try {
            if ($fecha instanceof \DateTimeInterface) {
                return Carbon::instance(\DateTimeImmutable::createFromInterface($fecha))
                    ->timezone(config('app.timezone'));
            }

            if (is_numeric($fecha)) {
                return Carbon::instance(ExcelDate::excelToDateTimeObject((float) $fecha))
                    ->timezone(config('app.timezone'));
            }

            $texto = trim((string) $fecha);
            if ($texto === '') {
                return null;
            }

            foreach (['d/m/Y H:i:s', 'd/m/Y H:i', 'd/m/Y', 'Y-m-d H:i:s', 'Y-m-d', 'd-m-Y'] as $fmt) {
                try {
                    return Carbon::createFromFormat($fmt, $texto, config('app.timezone'));
                } catch (Throwable) {
                    // siguiente formato
                }
            }

            return Carbon::parse($texto, config('app.timezone'));
        } catch (Throwable) {
            return null;
        }
    }
}
