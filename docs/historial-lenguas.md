# Historial del producto

Módulo de **consulta por código** (`id_producto`): ficha, línea de tiempo de eventos y gráfica de **días en cava** hasta la salida (o hasta hoy si sigue en stock).

Nombre en menú: **Historial del producto**  
Ruta: `/historial-de-lenguas` · nombre Laravel: `historial.lenguas`  
Clave de módulo: `historial_lenguas` (no confundir con `historial` = Historial de despacho).

## Qué muestra

Reconstruye el recorrido con datos de la réplica local y la bitácora de destinos.

La **ficha** se muestra como tabla Campo/Valor e incluye **plan de faena** (id y fecha desde SIRT cuando hay conexión; si no, `fecha_turno_referencia` local).

| Evento | Fuente |
|--------|--------|
| Ingreso | `fecha_registro` / `hora_registro` |
| Sync a réplica | `imported_at` |
| Devolución | `es_devolucion` + meta |
| Destino asignado / cambio | tabla `destino_cambios` (SIRT alta, sync SIRT, Destinos y etiquetas, devolución) |
| Estado en stock | ADI. / SAL.; si aún no hay bitácora, muestra el destino actual |
| Despacho | `despacho_id` + `despachado_at` |
| Desposte | `desposte_id` |
| Decomiso | `decomisos_manuales` |

### Cambios de destino

Cada vez que el destino cambia se registra en `destino_cambios` con origen:

| Origen | Cuándo |
|--------|--------|
| `sirt_alta` | Alta nueva en inventario local desde SIRT |
| `sirt` | Refresco / reprogramación de destino desde SIRT (sin override local) |
| `manual` | Edición en **Destinos y etiquetas** (`destino_local=true`) |
| `devolucion` | Alta o reapertura por devolución |

**Nota:** los cambios anteriores a desplegar esta bitácora no se reconstruyen; desde el despliegue en adelante sí aparecen en la línea de tiempo (p. ej. de «cava» a un destino reprogramado en SIRT o ajustado a mano).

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
php artisan migrate
php artisan modulos:sync-matriz
php artisan route:clear
php artisan view:clear
```

## Archivos

- `app/Services/Inventario/HistorialLenguaConsulta.php`
- `app/Services/Inventario/DestinoCambioRegistrar.php`
- `app/Models/DestinoCambio.php`
- `app/Http/Controllers/Inventario/HistorialLenguasController.php`
- `resources/views/historial-lenguas/index.blade.php`
- `config/modulos_por_rol.php` · `app/Services/ModulosMatrizSynchronizer.php`
