# Destinos y etiquetas

Módulo para ajustar el **destino logístico** y las marcas **ADI.** / **SAL.** sobre lenguas aún disponibles (sin despachar).

Ruta: `/cambios-de-destinos` · nombre Laravel: `cambios.destinos`  
Clave de módulo: `cambios_destinos`

## Filtros

| Control | Comportamiento |
|---------|----------------|
| **ID producto** | Búsqueda flexible (parcial / variantes de guion) |
| **Propietario** | Campo de texto con **datalist**: se puede escribir o elegir. Con **Próximas a vencer** o **Lenguas vencidas** activas, las sugerencias se acotan a dueños de ese listado |
| **Programación** | Select: Todas / `LxM`…`DxL` / Sin programación. Parámetro `programacion`; se conserva al guardar cambios. Se puede combinar con los demás filtros |
| **Solo adicionales / solo salidas** | Restringe a filas ya etiquetadas |
| **Próximas a vencer** | Vida útil 0–1 día (misma lógica que Inventario). Botón con resplandor activo |
| **Lenguas vencidas** | Ya pasaron la vida útil de 4 días. Mutuamente excluyente con próximas a vencer. Resplandor activo en rojo |

En próximas a vencer / vencidas se listan **todas** las coincidencias (sin tope de 500). Otras búsquedas respetan el tope de seguridad.

## Destino masivo

1. Marque filas en la columna **SEL.** (o el checkbox del encabezado para visibles).
2. Escriba el destino en la barra compacta **Destino** y pulse **Aplicar destino**.
3. Las celdas quedan pendientes (dirty); confirme con **Guardar cambios**.

El contador **SEL.** en la meta del listado muestra cuántas filas hay seleccionadas.  
Los cambios de **destino**, **ADI.** y **SAL.** se registran en la bitácora `destino_cambios`
(origen `manual`, con `tipo` destino/adicional/salida y fecha/hora) para el **Historial del producto**.

## Guardado

Un solo **Guardar cambios** aplica juntos:

- destinos editados (uno a uno o masivo),
- cambios de **ADI.**,
- cambios de **SAL.**

Las ediciones ponen `destino_local = true` para que la sync SIRT no las pise.

## Columna Plan de faena

Muestra el **`id_plan_faena`** de SIRT (mismo dato que en Inventario), no la fecha
del plan. El filtro de fechas del inventario sigue usando `fecha_turno_referencia`.

## Columna Programación

Sigla SIRT (`MxM`, `MxJ`, `JxV`…) como chip azul (sin fecha en pantalla).
Solo lectura; se refresca en cada sync. Ver `docs/sincronizacion-inventario.md`.
La columna **Plan faena** es estrecha (solo el id).

## Archivos

- `app/Http/Controllers/Inventario/CambiosDestinosController.php`
- `resources/views/cambios-destinos.blade.php`
- Rutas: `cambios.destinos*` en `routes/web.php`

## Despliegue

```bash
git pull
php artisan migrate --force
php artisan view:clear
php artisan route:clear
php artisan inventario:sync-lenguas
```

La migración añade `id_plan_faena` a `ingreso_lenguas_locales`. La sync (o el refresco
post-sync) rellena el stock disponible que aún no lo tenga.
