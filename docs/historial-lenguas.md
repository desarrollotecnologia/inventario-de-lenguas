# Historial del producto

Módulo de **consulta por código** (`id_producto`): ficha, línea de tiempo de eventos y gráfica de **días en cava** hasta la salida (o hasta hoy si sigue en stock).

Nombre en menú: **Historial del producto**  
Ruta: `/historial-de-lenguas` · nombre Laravel: `historial.lenguas`  
Clave de módulo: `historial_lenguas` (no confundir con `historial` = Historial de despacho).

## Qué muestra

Reconstruye el recorrido con datos de la réplica local y la bitácora `destino_cambios`.

La **ficha** se muestra como tabla Campo/Valor e incluye **plan de faena** (id y fecha desde SIRT cuando hay conexión; si no, fecha local) y **programación** (sigla `MxM`/`MxJ`/… del inventario local; sin dato → `—`).

| Evento | Fuente |
|--------|--------|
| Ingreso | `fecha_registro` / `hora_registro` |
| Sync a réplica | `imported_at` |
| Devolución | `es_devolucion` + meta |
| Destino asignado / cambio | `destino_cambios` (`tipo=destino`) |
| Etiqueta ADI. marcada / quitada | `destino_cambios` (`tipo=adicional`) con fecha/hora y usuario |
| Etiqueta SAL. marcada / quitada | `destino_cambios` (`tipo=salida`) con fecha/hora y usuario |
| Estado en stock (fallback) | Solo si no hay bitácora aún (cambios previos al despliegue) |
| Despacho | `despacho_id` + `despachado_at` |
| Desposte | `desposte_id` |
| Decomiso | `decomisos_manuales` |

Cada evento de bitácora muestra **fecha y hora** (`d/m/Y H:i:s`) y, si aplica, el usuario que lo hizo.

### Bitácora (`destino_cambios`)

| Campo | Uso |
|-------|-----|
| `tipo` | `destino` (default), `adicional`, `salida` |
| `destino_anterior` / `destino_nuevo` | Texto del destino, o `Sí`/`No` para etiquetas |
| `origen` | Ver tabla abajo |
| `changed_at` | Momento del cambio |
| `user_id` | Quién lo hizo (manual) |

| Origen | Cuándo |
|--------|--------|
| `sirt_alta` | Alta nueva en inventario local desde SIRT |
| `sirt` | Refresco / reprogramación de destino desde SIRT (sin override local) |
| `manual` | Edición en **Destinos y etiquetas** (destino, ADI., SAL.) |
| `devolucion` | Alta o reapertura por devolución |

**Nota:** los cambios anteriores a desplegar esta bitácora (o al ampliarla a ADI./SAL.) no se reconstruyen; desde el despliegue en adelante sí aparecen con fecha/hora.

### Gráfica de días en cava

Un **punto por cada día calendario** desde el ingreso hasta la salida (o hasta hoy si sigue en stock):

| Eje | Significado |
|-----|-------------|
| **X** | Día de la semana + fecha corta (`lun 01/12`, `mar 02/12`, …) |
| **Y** | Conteo acumulado de días en cava (0 el día de ingreso, 1 al día siguiente, …) |

La serie se arma en `HistorialLenguaConsulta::serieDiasEnCava` (campos `fecha`, `dia_nombre`, `dia_corto`, `etiqueta`, `dias_en_cava`). Tope de seguridad ~120 puntos si el rango es muy largo.

## Despliegue

```bash
git pull
php artisan migrate --force
php artisan view:clear
php artisan route:clear
```

Migración de tipado: `2026_12_17_190000_add_tipo_to_destino_cambios_table` (columna `tipo`, default `destino`; filas viejas siguen siendo cambios de destino).

## Archivos

- `app/Services/Inventario/HistorialLenguaConsulta.php`
- `app/Services/Inventario/DestinoCambioRegistrar.php`
- `app/Models/DestinoCambio.php`
- `app/Http/Controllers/Inventario/HistorialLenguasController.php`
- `app/Http/Controllers/Inventario/CambiosDestinosController.php` (registra destino + ADI./SAL.)
- `resources/views/historial-lenguas/index.blade.php`
- `config/modulos_por_rol.php` · `app/Services/ModulosMatrizSynchronizer.php`
