# Entrega de Conformidad — estados en tiempo real

Pantalla: `/entrega-de-conformidad`

## Objetivo

Mejorar visibilidad operativa sin recargar:

- qué vehículos están en **alistamiento**
- qué despachos ya quedaron **despachados**
- cuáles son **nuevos** para priorizar impresión/documentos

## Comportamiento implementado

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
- Cada fila nueva entra subrayada + chip `NUEVO`.
- Al generar conformidad desde esa fila (PDF 📄 o manifiesto 🔑), la fila vuelve a estado visual normal.

## Confirmación de cierre de despacho

En despacho, el `confirm()` nativo del navegador fue reemplazado por modal interno del aplicativo:

- `Aceptar` / `Cancelar`
- cierre con `Esc`
- cierre haciendo clic fuera

## Endpoints involucrados

- `POST /despacho-de-lenguas/alistamiento-estado` (`despacho.alistamiento.estado`)
- `GET /entrega-de-conformidad/alistamientos-estado` (`entrega.conformidad.alistamientos_estado`)
- `GET /entrega-de-conformidad/despachos-estado` (`entrega.conformidad.despachos_estado`)

## Archivos clave

- `app/Support/DespachoAlistamientoEstado.php`
- `app/Http/Controllers/Despacho/DespachoAlistamientoEstadoController.php`
- `app/Http/Controllers/Despacho/DespachoLenguasController.php`
- `app/Http/Controllers/Despacho/DespachoFinalizarInventarioController.php`
- `app/Http/Controllers/EntregaConformidadController.php`
- `resources/views/despacho-lenguas.blade.php`
- `resources/views/entrega-conformidad/index.blade.php`
- `routes/web.php`

