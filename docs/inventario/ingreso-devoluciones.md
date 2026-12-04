# Ingreso de Devoluciones

Módulo de inventario para devolver lenguas al stock local **sin listar vehículos SIRT**: el operador captura a mano (con autocompletado) y confirma códigos.

Guía de deploy en 205: `docs/inventario/PULL-EN-SERVER-205.md`

## Rutas

| Método | Ruta | Nombre | Rol |
|--------|------|--------|-----|
| GET | `/inventario-de-lenguas/devoluciones` | `inventario.devoluciones` | `module:inventario` |
| POST | `/inventario-de-lenguas/devoluciones` | `inventario.devoluciones.store` | `module:inventario` |
| GET | `/inventario-de-lenguas/devoluciones/preview-codigo` | `inventario.devoluciones.preview` | `module:inventario` |
| GET | `/inventario-de-lenguas/devoluciones/vehiculos-asignados` | `inventario.devoluciones.lookup` | `module:inventario` |

Entrada desde Inventario: botón **Ingreso de Devoluciones** (borde morado).

## Formulario (manual)

1. **Operador logístico** / **Placa**: catálogo local `despacho_operador_placas` (+ config). Al elegir operador se listan solo placas de esa empresa.
2. **Conductor**: lookup SIRT (`VehiculoAsignadoLookupController`, `focus=conductor`), mismo criterio que despacho.
3. **Motivo de la devolución** (obligatorio, máx. 500): se guarda en cada fila ingresada.
4. **Códigos**: preview de vida útil (`preview-codigo`) antes de confirmar.

## Persistencia

Tabla `ingreso_lenguas_locales`:

| Columna | Uso |
|---------|-----|
| `es_devolucion` | Marca la fila como devolución |
| `devolucion_ingresado_at` | Momento del ingreso |
| `devolucion_operador` / `devolucion_placa` / `devolucion_conductor` | Meta manual |
| `devolucion_motivo` | Motivo capturado en el formulario |
| `id_vehiculo_asignado_devolucion` | Reservado (flujo SIRT anterior; hoy queda `null`) |

Comportamiento al guardar:

- Si el código ya existe local: se **reabre** (`despachado_at` / despacho / desposte en `null`) y se aplica meta de devolución.
- Si no existe: se intenta armar desde datos de producto SIRT (`DevolucionVehiculoConsultaSirt::datosProductoParaInventario`).

Migraciones:

- `2026_12_01_220000_add_es_devolucion_to_ingreso_lenguas_locales_table`
- `2026_12_01_223000_add_devolucion_manual_meta_to_ingreso_lenguas_locales_table`
- `2026_12_02_001000_add_devolucion_motivo_to_ingreso_lenguas_locales_table`

En el server: `php artisan migrate --force`

## Inventario (visual y filtro)

- Chip de fila **Devolución** morado; `title` = motivo si existe.
- Subrayado morado en el código; si además está **vencida**: morado + rojo.
- Chip de filtro **Devoluciones** (`?devoluciones=1`) con badge del stock disponible marcado `es_devolucion`.
- Desde el Dashboard, el KPI **Devoluciones** abre el mismo filtro.

## Archivos clave

- `app/Http/Controllers/Inventario/IngresoDevolucionesController.php`
- `app/Services/Inventario/DevolucionVehiculoConsultaSirt.php` (preview / alta desde SIRT)
- `resources/views/ingreso-devoluciones.blade.php`
- `resources/views/inventario-lenguas.blade.php` / `_listado.blade.php`
