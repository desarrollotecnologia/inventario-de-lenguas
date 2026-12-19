# Entrega a conformidad — Importar Excel → checklist local

## Objetivo

1. Un usuario con módulo **entrega** importa un Excel de despacho (`.xlsx`).
2. Del Excel solo se extraen **códigos** (mapa de `docs/MODULO_IMPORTAR_DESPACHO.md`).
3. Esos códigos se cruzan con **inventario local** (`ingreso_lenguas_locales` sin despachar).
4. El rol **logístico** abre el checklist en **Despacho de lenguas** y solo ve códigos del Excel que tienen stock.
5. **No** se usa SIRT/Colbeef para armar ese checklist.

## Flujo

| Paso | Módulo | Quién | Ruta |
|------|--------|-------|------|
| Importar Excel | Entrega (formulario en la misma pantalla) | auxiliar / admin / supervisor | `POST /entrega-de-conformidad/importar-excel` |
| Vista documento (modal) | Entrega | mismo | Tras importar o al pulsar 📄/🔑 en la lista |
| Ver cruce (detalle) | Entrega | mismo | `GET /entrega-de-conformidad/importacion/{id}` (opcional) |
| Abrir checklist | Despacho | logístico | `GET /despacho-de-lenguas/checklist-importacion/{id}` |
| Cerrar despacho | Despacho | logístico | `POST /despacho-de-lenguas/finalizar-inventario` + `despacho_importacion_id` |
| PDF / avisos | Entrega | auxiliar | igual que despachos cerrados actuales; el PDF lista **Código** en orden natural |

## Reglas de código (Excel)

- Formato: `^\d{4}-\d{5}-\d{4}$`
- **Solo lenguas**: sufijo `-1001` → se guarda como `{base}-6000`. Colas (`-1002`) y otros productos se ignoran.
- Detalle desde fila Excel 15 (índice 14); columna A = código
- Cabecera: placa / conductor / destino / fecha según el mapa del doc origen
- `.xls` (típico de SIRT) y `.xlsx` vía PhpSpreadsheet

## Reimportar el mismo Excel (o uno con códigos mezclados)

- Si ya hay un lote **pendiente / en alistamiento** con la **misma placa**, el archivo **se fusiona** en ese lote (no crea otra fila en el listado).
- Solo se agregan códigos **nuevos**. Los que ya están en cualquier lote abierto se **omiten**.
- Al cruzar inventario, no se reutiliza una fila de `ingreso_lenguas_locales` ya ligada a un código de lote abierto (evita marcar “en inventario” dos veces el mismo stock).

## Consecutivo de despacho (misma cola)

Al importar se reserva `numero_previsto` = siguiente tras los despachos **ya realizados** y los lotes Excel ya numerados (p. ej. si van en el 193, el próximo Excel es **194**).

- Se muestra en Entrega (columna N°), PDF, llave/manifiesto y listado de Despacho.
- Al cerrar el checklist, el aviso «Despacho #N» usa ese mismo número reservado.
- Migración: `2026_12_08_190000_add_numero_previsto_to_despacho_importaciones.php`

## Tablas

- `despacho_importaciones` — lote pendiente / en_alistamiento / cerrado
- `despacho_importacion_codigos` — cada código + flag `en_inventario`

Al finalizar, se crea un `despachos` normal y se marcan las filas de inventario; la importación queda `cerrado` con `despacho_id`.

## Archivos clave

- `app/Services/Despacho/DespachoExcelCodigosExtractor.php`
- `app/Services/Despacho/DespachoImportacionRegistrar.php`
- `app/Http/Controllers/Entrega/EntregaImportacionExcelController.php`
- `app/Http/Controllers/Despacho/DespachoImportacionChecklistController.php`
- `app/Http/Controllers/Despacho/DespachoFinalizarInventarioController.php`
- Vistas: `resources/views/entrega-conformidad/importar-excel.blade.php`, `importacion-detalle.blade.php`

## Despliegue

Tras desplegar código:

```bash
php artisan migrate --force
```

Migración: `database/migrations/2026_12_05_210000_create_despacho_importaciones_tables.php`  
Dependencia: `phpoffice/phpspreadsheet` (ya en `composer.json` / `composer.lock`) para `.xls` y `.xlsx`.

## Nota sobre Colbeef

El listado «En Colbeef hoy» de Despacho **sigue** disponible. Las importaciones Excel aparecen en una sección aparte («Importaciones Excel»).
Si un lote Excel se cierra (o las lenguas ya no tienen stock), el sistema puede marcar lotes abiertos de esa placa como `cerrado` para no dejar filas fantasma «Pendiente» + «Despachado».
