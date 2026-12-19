# Entrega de Conformidad — estados en tiempo real

Pantalla: `/entrega-de-conformidad`

## Objetivo

Mejorar visibilidad operativa sin recargar:

- qué vehículos están en **alistamiento**
- qué despachos ya quedaron **despachados**
- cuáles son **nuevos** para priorizar impresión/documentos

También: **Importar Excel** en la misma pantalla de Entrega (tarjeta con arrastrar/soltar) para armar el checklist del logístico solo con códigos del archivo que existen en inventario local (sin SIRT). Detalle: `docs/entrega-importar-excel.md`.

## Comportamiento implementado

### 0) Importaciones Excel (lista + modal)

- Tras importar, el lote queda en la tabla de importaciones (polling en Entrega y en Despacho → Seleccionar placa).
- Chip `NUEVO` con la misma regla de 10 min / se quita al abrir o imprimir.
- Modal de documento a pantalla casi completa (iframe PDF) con datos de placa, conductor y operador del catálogo local.
- Reimportar con la misma placa **fusiona** códigos nuevos en el lote abierto; no duplica fila. Ver `docs/entrega-importar-excel.md`.
- Columna **N°**: mismo consecutivo de despachos realizados (`numero_previsto` al importar; PDF/aviso usan ese N°).

### 1) Alistamientos en curso (tabla superior)

- Se actualiza en tiempo real (polling ~7s).
- Estados:
  - `Alistando`
  - `Alistando (sin avance)` cuando abrieron checklist pero no escanearon/actuaron.
- Columna **Lenguas**: `alistadas/total` del checklist del vehículo, actualizada en tiempo real al escanear.
- Al terminar despacho se cierra automáticamente el alistamiento.
- Al **salir del checklist** (Volver / cambiar de pantalla / cerrar pestaña) se envía `close` (`pagehide` + `sendBeacon`) y la fila desaparece.
- Un heartbeat tardío **no** recrea el alistamiento (evitaba filas vacías «fantasma»).
- Si no hay heartbeat en ~2 min, la fila se considera abandonada y se limpia del listado.

### 2) Despachos (tabla principal)

- Se actualiza en tiempo real (polling ~7s).
- Cada fila nueva entra subrayada + chip `NUEVO` durante **10 minutos** desde `realizado_at`.
- Se retira antes si abren/imprimen el documento (modal, PDF 📄 o llave 🔑).
- Pasados 10 minutos desaparece sola aunque no la hayan abierto.
- Barra **Buscar despachos**: al escribir, la tabla lista las coincidencias sin recargar la pantalla.
  - Campos: N° de despacho, placa, conductor, operador logístico, usuario, fecha (`d/m/Y`) y código de lengua.
  - También filtra importaciones Excel pendientes y alistamientos en curso.
  - Conserva **Mes actual** / **Ver todos**. La URL queda como `?q=` (y `todos=1` si aplica).
  - Si no hay coincidencias: «No hay despachos que coincidan con …».
  - El PDF 📄 y la llave 🔑 siguen abriendo desde la fila filtrada.
  - Endpoints de polling aceptan el mismo `q`: `despachos-estado`, `importaciones-estado`, `alistamientos-estado`.

### Documento de conformidad — códigos en orden

El PDF de **Entrega de conformidad** lista la columna **Código** en orden natural (`2612-07219`, `2612-07221`, …):

- Despacho cerrado: `GET /entrega-de-conformidad/{despacho}/pdf` — lenguas del despacho ordenadas por `id_producto`.
- Importación Excel previa (antes del cierre): `GET /entrega-de-conformidad/importacion/{importacion}/pdf` — mismas líneas de inventario, mismo orden.

El acta conserva destino, fecha de beneficio y el resto del contenido, con las filas ordenadas por Código. Tras `git pull` en el server: `php artisan view:clear` (no requiere migrate).

### Checklist de despacho — orden por Código y Programación

En **Despacho de lenguas** (checklist Colbeef o importación Excel, y lista manual):

- Las filas se cargan **ordenadas por Código** (orden natural).
- Al escanear/agregar un código, la fila se reubica en ese orden.
- El encabezado **Código** es clicable para alternar ascendente / descendente.
- Columna **Programación**: chip con la sigla del inventario local (`MxM`, `MxJ`…); `—` si no hay.

## Confirmación de cierre de despacho

En despacho, el `confirm()` nativo del navegador fue reemplazado por modal interno del aplicativo:

- `Aceptar` / `Cancelar`
- cierre con `Esc`
- cierre haciendo clic fuera

## Endpoints involucrados

- `POST /despacho-de-lenguas/alistamiento-estado` (`despacho.alistamiento.estado`)
- `GET /entrega-de-conformidad/alistamientos-estado` (`entrega.conformidad.alistamientos_estado`) — acepta `q`
- `GET /entrega-de-conformidad/despachos-estado` (`entrega.conformidad.despachos_estado`) — acepta `q`, `todos` y `page`
- `GET /entrega-de-conformidad/importaciones-estado` (`entrega.conformidad.importaciones_estado`) — acepta `q`
- `POST /entrega-de-conformidad/importar-excel` (`entrega.importar_excel.store`)
- `GET /despacho-de-lenguas/checklist-importacion/{id}` (`despacho.checklist_importacion`)
- `GET /despacho-de-lenguas/importaciones-estado` (listado en selección de placas)

## Archivos clave

- `app/Support/DespachoAlistamientoEstado.php`
- `app/Http/Controllers/Despacho/DespachoAlistamientoEstadoController.php`
- `app/Http/Controllers/Despacho/DespachoLenguasController.php`
- `app/Http/Controllers/Despacho/DespachoFinalizarInventarioController.php`
- `app/Http/Controllers/Despacho/DespachoImportacionChecklistController.php`
- `app/Http/Controllers/Entrega/EntregaImportacionExcelController.php`
- `app/Http/Controllers/EntregaConformidadController.php`
- `app/Services/Despacho/DespachoImportacionRegistrar.php`
- `resources/views/despacho-lenguas.blade.php`
- `resources/views/despacho-seleccion-placas.blade.php`
- `resources/views/entrega-conformidad/index.blade.php`
- `routes/web.php`
- Docs: `docs/entrega-importar-excel.md`, `docs/MODULO_IMPORTAR_DESPACHO.md`

