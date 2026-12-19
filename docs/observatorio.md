# Observatorio — usabilidad y presencia

Pantalla: `/observatorio`  
Acceso: solo **super_admin** (módulo `observatorio`).

## Objetivo

Ver el uso real del sistema:

- quién está conectado ahora
- a qué módulo entra cada usuario
- el recorrido del día al hacer clic en un nombre
- ranking, mapa de calor y gráficas **sin inflar** el pulso con refrescos automáticos

## Presencia en vivo

La tabla **Conectados ahora** se arma con la tabla `sessions` (`SESSION_DRIVER=database`) y el último registro de `modulo_accesos`.

| Estado | Criterio |
|--------|----------|
| **En línea** | `last_activity` de la sesión hace menos de **5 minutos** |
| **Inactivo** | Sesión todavía válida (`SESSION_LIFETIME`, por defecto 120 min) pero sin movimiento reciente |
| Fuera de la lista | Sesión vencida o sin `user_id` |

Cada fila muestra usuario, rol, estado, último módulo/ruta, IP, navegador/equipo y hora de última actividad. Si hay varias sesiones del mismo usuario, se agrupan.

La lista se refresca sola cada 15 segundos con `GET /observatorio/conectados` (JSON). Esa consulta **no** se registra en `modulo_accesos`, para no inflar el propio Observatorio.

Requisito en el server: `SESSION_DRIVER=database`. Con otro driver la tabla de conectados queda vacía aunque haya gente dentro.

## Ficha del usuario

Clic en el nombre (conectados, ranking o actividad) abre `?usuario={id}`:

- visitas reales de **hoy**
- primera y última visita
- refrescos automáticos del día (aparte)
- módulos tocados
- recorrido (hora, módulo, ruta, IP)

La ficha siempre es del día de operación (Bogotá), aunque el periodo del tablero sea 7 días o mes.

## Visitas reales y refrescos

El logger sigue guardando cada entrada a módulo (throttle 60 s por usuario + módulo). El Observatorio distingue:

**Visita real:** navegación a una pantalla del módulo.

**Refresco automático** (no cuenta en KPIs, ranking, heatmap ni gráficas):

- rutas que terminan en `/avisos`
- rutas que terminan en `-estado` (polling de despacho / entrega)
- rutas que contienen `/sugerencias`
- `GET /observatorio/conectados`

Por defecto **Actividad reciente** muestra solo visitas. El checkbox **Incluir refrescos automáticos** (`?refrescos=1`) las lista con la etiqueta **Refresco**.

## Filtros

En **Actividad reciente**:

- **Usuario** (`?usuario=`)
- **Rol** (`?rol=`)
- **Incluir refrescos automáticos**

Periodo: **Hoy** / **7 días** / **Mes**. El mapa de calor sigue filtrando el feed y las gráficas por módulo (`?modulo=`).

Los filtros de usuario y rol también acotan KPIs, ranking, heatmap y series del periodo.

## Tras `git pull` en el server

No hay migración nueva. Tablas usadas: `sessions`, `modulo_accesos`, `users`.

```bash
git pull origin main
php artisan view:clear
php artisan route:clear
php artisan config:clear
```

Validar en `http://192.168.20.205:8007/observatorio` (superadmin):

1. El usuario actual aparece en **Conectados ahora** (En línea, IP, módulo).
2. Clic en el nombre → recorrido de hoy.
3. Filtro por rol / usuario.
4. El ranking no se dispara solo por dejar abierta Entrega (avisos / `*-estado`).

Si la lista de conectados sale vacía: confirmar `SESSION_DRIVER=database` y `php artisan config:clear`.

## Archivos

- `app/Http/Controllers/ObservatorioController.php`
- `app/Support/ObservatorioActividad.php`
- `app/Services/ModuloAccesoLogger.php`
- `resources/views/observatorio.blade.php`
- `routes/web.php` (`/observatorio`, `/observatorio/conectados`)
