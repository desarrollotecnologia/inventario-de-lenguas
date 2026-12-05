# Tras `git pull` en el server de producción

## Host correcto

| Entorno | URL | Notas |
|---------|-----|--------|
| **Producción (server)** | `http://192.168.20.205:8007/` | **Este es el server.** `APP_URL` y Nginx del server apuntan aquí. |
| PC desarrollo (LAN) | `http://192.168.20.11:8007/` | Laragon en el PC de desarrollo; **no** es el server. |
| Artisan local | `http://127.0.0.1:8000/` | Solo en el PC de desarrollo. |

No configures el `.env` del **205** con la IP `.11` ni con `127.0.0.1`.

---

## Comandos en el server (205)

**Obligatorio tras este pull** (si omites `migrate`, Gestión de usuarios / menú pueden fallar al guardar extras):

```bash
cd /ruta/del/proyecto   # inventario-de-lenguas en 192.168.20.205
git pull origin main
php artisan migrate --force
php artisan config:clear
php artisan view:clear
php artisan route:clear
php artisan modulos:sync-matriz
```

### Qué espera este pull (evitar errores)

| Paso | Por qué |
|------|---------|
| `php artisan migrate --force` | Crea tabla **`user_modulo`** (extras de módulos por usuario). Sin esto, al guardar extras en Gestión de usuarios habrá error SQL. |
| `php artisan view:clear` | Menú (enlace WorkColbeef) + pantalla editar usuario (chips/checkboxes). |
| `php artisan modulos:sync-matriz` | Deja la matriz rol↔módulo al día. **No borra** extras en `user_modulo`. |

No hace falta tocar `.env` por estos cambios. Doc detalle: `docs/roles-y-modulos.md`.

### Destinos actualizados desde SIRT (programación MxM / etc.)

Tras el pull de este cambio, **forzar una sync** para que el stock disponible tome el destino vigente de SIRT (incluye reprogramaciones tipo `/ MxM`, `/ CxC`, etc.), no solo la ventana ayer→hoy:

```bash
php artisan inventario:sync-lenguas
```

Opcional en `.env` (defaults ya correctos si no se define):

```env
INVENTARIO_REFRESCAR_DESTINOS_STOCK=true
INVENTARIO_REFRESCAR_DESTINOS_CHUNK=150
```

- No pisa destinos editados a mano en **Destinos y etiquetas** (`destino_local=true`).
- Doc: `docs/sincronizacion-inventario.md`

`.env` del server:

```env
APP_URL=http://192.168.20.205:8007
```

---

## Nginx en el 205 (obligatorio si sirve por `:8007`)

Si al escribir un código en **Decomiso manual** no salen sugerencias, o los filtros `?q=` fallan en la IP pero sí en localhost:

1. Abrir el conf de Nginx del sitio (Laragon: `sites-enabled\inventario-de-lenguas.conf` o el que escuche `8007` / `192.168.20.205`).
2. Dejar **exactamente**:

```nginx
location / {
    try_files $uri $uri/ /index.php$is_args$args;
}
```

**Incorrecto** (rompe el primer parámetro de la query, p. ej. `q`):

```nginx
try_files $uri $uri/ /index.php?$is_args$args;
```

3. Recargar Nginx (Laragon → Nginx → Reload).

Detalle técnico: `docs/inventario/nginx-query-string.md`

---

## Cambios que trae el código (saber qué validar)

### Inventario

- Filtros **Aplicar** / chips / Excel / sync con rutas same-origin (no dependen de `APP_URL` mal puesto).
- Tras cada sync: refresco de **destino** de todo el stock disponible desde SIRT (programación).
- Validar: un código reprogramado en SIRT (p. ej. termina en `/ MxM`) debe mostrar ese destino en Inventario / Destinos tras `inventario:sync-lenguas`.
- **Ingreso de Devoluciones** (`/inventario-de-lenguas/devoluciones`): ingreso **manual** (operador, placa, conductor, **motivo** + códigos); chip/subrayado morado (morado+rojo si vencida); motivo en `title` del chip.
- Chip de filtro **Devoluciones** en Inventario (`?devoluciones=1`) con badge de stock disponible.
- Requiere migraciones `es_devolucion` / meta manual / `devolucion_motivo` (`php artisan migrate`).
- Doc: `docs/inventario/ingreso-devoluciones.md` · `docs/inventario/filtro-id-producto-server.md` · `docs/sincronizacion-inventario.md`

### Dashboard

- KPI **Devoluciones** (6ª tarjeta) → inventario filtrado por devoluciones.
- Paneles **Propietarios · por vencer** y **Propietarios · vencidas** (top 12, clic → inventario con propietario + rango).
- Enlace contextual **← Volver** / **← Dashboard** en Inventario, Devoluciones, Despacho, Conformidad, Decomisos, Destinos e Historia.
- Doc: `docs/inventario/dashboard.md`

### Decomisos

- Sugerencias al escribir Id producto → `GET /decomisos-de-lenguas/sugerencias-producto?_=1&busca=...`
- Dictamen por defecto **Decomisado**
- Columna **Fecha de beneficio** (SIRT = Animal Insensibilizado; manual = ref. turno local)
- Filtros de listado con `action="/decomisos-de-lenguas"` (GET nativo)
- Doc: `docs/decomisos-manual.md`

### Gestión de usuarios / menú

- **Extras por usuario**: en Editar usuario → «Módulos del rol» (solo lectura) + «Módulos adicionales» (marcar/desmarcar). Acceso = rol ∪ extras. No incluye Gestión de usuarios ni Observatorio.
- Migración: `2026_12_04_190000_create_user_modulo_table`.
- Menú de cuenta → enlace **Work** (verde) **Colbeef** (rojo) → `http://192.168.20.205:8000/site.html`.
- Doc: `docs/roles-y-modulos.md`

### Entrega de conformidad / alistamientos

- Fix filas fantasma «Alistando (sin avance)» vacías tras salir del checklist: `close` fiable (`pagehide` + `sendBeacon`); heartbeat ya no recrea sesión cerrada; limpieza si no hay heartbeat ~2 min.
- Tras pull: `php artisan view:clear` (no requiere migrate).
- Doc: `docs/entrega-conformidad.md`

### Otros

- Checklist operativo completo: `docs/inventario/checklist-server.md`
- Entrega de conformidad (tiempo real + NUEVO + modal): `docs/entrega-conformidad.md`
- Dashboard KPIs / propietarios / Volver: `docs/inventario/dashboard.md`
- Deploy resumido: `docs/inventario/deploy-server-205.md`

---

## Validación mínima en producción (205)

1. Entrar a `http://192.168.20.205:8007/`
2. Confirmar que `migrate` corrió sin error (tabla `user_modulo` existe)
3. **Menú** → avatar → aparece **WorkColbeef** y abre `http://192.168.20.205:8000/site.html`
4. **Gestión de usuarios** → Editar un logístico → marcar un módulo extra → Guardar → ese usuario debe verlo en el menú; desmarcar → deja de verlo
5. **Dashboard** → KPI Devoluciones (si hay stock) + paneles Propietarios por vencer / vencidas
6. **Inventario** → filtrar Id producto → **Aplicar**; chip **Devoluciones**
7. **Decomisos** → sugerencias al escribir código; columna **Fecha de beneficio**
8. **Entrega de conformidad** → abrir checklist y salir con Volver: la fila de «Alistamientos en curso» debe desaparecer (no quedar vacía)

Si algo falla, revisar en este orden: Nginx `try_files` → `APP_URL=http://192.168.20.205:8007` → `view:clear` / `route:clear` → docs enlazados arriba.
