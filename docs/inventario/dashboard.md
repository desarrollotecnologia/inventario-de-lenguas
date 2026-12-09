# Dashboard operativo

Vista de KPIs y paneles de contacto (`GET /dashboard`, permiso `module:dashboard`).

Guía de deploy en 205: `docs/inventario/PULL-EN-SERVER-205.md`

## Gráfica «Ingresos · 5 días»

Agrupa por **`fecha_turno_referencia`** (día del plan/turno de faena), no por `fecha_registro`.
Así una lengua que ingresa pasada la medianoche sigue contando en el turno del día anterior.
El clic abre Inventario con el mismo rango (`fecha_desde` / `fecha_hasta` ya filtran por ref. turno).

## KPIs (fila superior)

Seis tarjetas clicables hacia Inventario (o Historia según el caso):

| KPI | Destino típico |
|-----|----------------|
| Inventario | Stock disponible |
| Devoluciones | `?devoluciones=1` (solo `es_devolucion`) |
| Por vencer | `?por_vencer=1` |
| Vencidas | `?vencidas=1` |
| Disponibles OK | resto sin alertas de vencimiento |
| Despachos del mes | historia / métrica del mes |

## Paneles de propietarios

Dos listas (máx. 12, ordenadas por cantidad):

| Panel | Criterio | Enlace al clic |
|-------|----------|----------------|
| **Propietarios · por vencer** | Stock que vence hoy o mañana | `inventario?por_vencer=1&propietario=…` |
| **Propietarios · vencidas** | Stock ya vencido | `inventario?vencidas=1&propietario=…` |

Sirven para contactar al propietario con más urgencia. Solo cuentan filas sin despachar, con `fecha_registro` y `propietario` no vacío. La lógica de fechas es la misma que `VencimientoLengua` (zona del módulo).

## Navegación «Volver»

Varias pantallas incluyen `resources/views/partials/link-volver.blade.php`: enlace contextual a la pantalla anterior del mismo origen (p. ej. Dashboard → Inventario → **← Dashboard**). Si no hay referer seguro, cae a historial / Menú.

## Archivos clave

- `app/Http/Controllers/DashboardController.php` — KPIs + `propietariosPorVencer` / `propietariosVencidas` / `agruparPropietariosInventario`
- `resources/views/dashboard.blade.php`
- `resources/views/partials/link-volver.blade.php`
- Filtro `devoluciones` en Inventario: `InventarioLenguasController` + chip morado en `inventario-lenguas.blade.php`
