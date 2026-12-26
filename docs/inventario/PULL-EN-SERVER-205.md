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
| `php artisan migrate --force` | Tabla **`user_modulo`** (extras). Bitácora **`destino_cambios`** (+ columna **`tipo`**: destino / adicional / salida). Columnas **`id_plan_faena`**, **`programacion`**, **`fecha_programacion_despacho`** en `ingreso_lenguas_locales`. Sin migrar fallan extras, timeline de Historial del producto o columnas Plan/Programación. Reset de contraseña usa `password_reset_tokens` (ya existe). |
| Editar **`.env`** (SMTP + `APP_URL`) | Sin esto «¿Olvidaste tu contraseña?» no envía correo o el enlace apunta a localhost / otra IP. |
| `php artisan config:clear` | Carga MAIL_* y APP_URL nuevos. |
| `php artisan view:clear` | Login, olvido de clave, dashboard/observatorio (gráficas), menú WorkColbeef, Destinos y etiquetas (destino masivo / filtros). |
| `php artisan route:clear` | Rutas `/olvide-contrasena` y `/restablecer-contrasena`. |
| `php artisan modulos:sync-matriz` | Matriz rol↔módulo (incluye **Historial del producto** / `historial_lenguas`). **No borra** extras en `user_modulo`. |
| Configurar **backup diario** (`DB_BACKUP_*`) + probar `php artisan db:backup` | Dumps en `storage/backups`. Sin schedule activo no corre solo. Guía: `docs/inventario/backup-db-server.md`. |

`.env` del **205** (obligatorio para reset por correo):

```env
APP_URL=http://192.168.20.205:8007

MAIL_MAILER=smtp
MAIL_SCHEME=smtps
MAIL_HOST=mail.colbeef.com.co
MAIL_PORT=465
MAIL_USERNAME=no-responder-sirt@colbeef.com.co
MAIL_PASSWORD="su-clave-aqui"
MAIL_FROM_ADDRESS=no-responder-sirt@colbeef.com.co
MAIL_FROM_NAME="Inventario de Lenguas"
```

Doc: `docs/auth-reset-password.md` · `docs/roles-y-modulos.md`

### Plan de faena, Programación y orden de Código (cambio 2026-12-15)

Orden recomendado en el server (**el orden importa**: migrar antes de sincronizar):

```bash
git pull origin main
php artisan migrate --force          # añade id_plan_faena, programacion, fecha_programacion_despacho
php artisan view:clear
php artisan config:clear
php artisan inventario:sync-lenguas  # rellena plan de faena y programación del stock disponible
```

| Qué | Detalle |
|-----|---------|
| Migraciones nuevas | `2026_12_11_150000_add_id_plan_faena_to_ingreso_lenguas_locales_table` y `2026_12_15_210000_add_programacion_to_ingreso_lenguas_locales_table` (solo agregan columnas nullable; no tocan datos). |
| Sin migrar | Inventario / Destinos / Excel dan error 500 (columnas inexistentes). No sincronizar antes de migrar. |
| **Plan faena** | Columna estrecha con el `id_plan_faena` de SIRT (no la fecha). El filtro avanzado por fechas sigue usando la fecha del plan. Emergencia sin plan → `—`. |
| **Programación** | Etiqueta `LxM / MxM / MxJ / JxV / VxS / SxD / DxL`, calculada con el día de la fecha de programación de despacho de SIRT y el siguiente. Sin fecha → `—`. Select de filtro en Inventario (incluye «Sin programación»). |
| Primera sync | Puede tardar algo más: relee SIRT por lotes para todo el stock (`INVENTARIO_REFRESCAR_DESTINOS_CHUNK`, default 150). Requiere conexión SIRT (VPN). Si falla, el aviso lo indica y la pantalla sigue funcionando; reintentar la sync. |
| Historial del producto — ADI./SAL. | Bitácora `destino_cambios.tipo` registra marcar/quitar ADI. y SAL. (y destino) con fecha/hora/usuario en la timeline. Migrar + `view:clear`. Doc: `docs/historial-lenguas.md`. |
| Historial del producto — ficha | La fila **Ref. turno (local)** se reemplazó por **Programación** (chip MxM/MxJ…). Solo front; `view:clear`. |
| Historial del producto — Detalle, historial y Llave | **Detalle** en la línea de tiempo abre modal en la misma página (resaltando el código); **Ver en historial de despacho** filtra por `?codigo=`; nueva opción **Llave de destinos** / **Llave** (`/entrega-de-conformidad/{id}/destinos`); abrir `/historia-despacho-lenguas/{id}/detalle` directo redirige a `?abrir=despacho:{id}`. Solo front/controlador; `view:clear` (sin migrate). Doc: `docs/historial-lenguas.md`. |
| Menú — emojis por módulo | Cada tarjeta del menú muestra un emoji (`config/modulos_por_rol.php` → `emojis`). `config:clear` + `view:clear`. Doc: `docs/roles-y-modulos.md`. |
| Historial de despacho — Programación | Modal de detalle del movimiento incluye columna Programación (chip). Solo front/API; `view:clear`. |
| Filtro Programación en Destinos y etiquetas | Select junto a Propietario (misma lista que Inventario). Solo front/controlador; requiere `view:clear`. |
| Botón «ir arriba» | Inventario: flecha verde fija abajo a la derecha al bajar >400 px; sube al inicio. Solo front; requiere `view:clear`. |
| Despacho de lenguas | El checklist se ordena por **Código** y el encabezado alterna ↑/↓. Columna **Programación** (chip MxM/MxJ…). Solo front/controladores; `view:clear`. |
| Entrega de conformidad — códigos en orden | El PDF del acta lista **Código** en orden natural (despacho cerrado e importación Excel previa). Solo controlador; no requiere migrate. Verificar abriendo el PDF de un despacho. Doc: `docs/entrega-conformidad.md`. |
| Entrega de conformidad — buscar despachos | Barra **Buscar despachos**: al escribir lista N°, placa, conductor, operador, usuario, fecha o código. `view:clear`. No requiere migrate. Doc: `docs/entrega-conformidad.md`. |
| Observatorio — presencia y visitas reales | Conectados ahora (sesión, módulo, IP), ficha del día, filtros usuario/rol y ranking sin refrescos automáticos. `view:clear` + `route:clear`. No requiere migrate. Requiere `SESSION_DRIVER=database`. Doc: `docs/observatorio.md`. |
| Gestión de usuarios — correo como usuario y listado adaptable | `#gu-username` conserva generación automática y permite usar el correo como login (botón **Usar el correo** o manual; compatible con Mi perfil). Listado `/gestion-de-usuarios` se autoajusta hasta `78rem` con columnas compactas en una línea. `view:clear`. No requiere migrate. Doc: `docs/roles-y-modulos.md`. |
| Verificar | Inventario: columnas Plan faena y Programación con datos; ejemplo `2612-03076` → `MxM` si su fecha programada cae en martes. Observatorio: el superadmin actual sale en **Conectados ahora**. |

Doc: `docs/sincronizacion-inventario.md` · `docs/destinos-y-etiquetas.md` · `docs/entrega-conformidad.md`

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

### Respaldo diario PostgreSQL (`db:backup`) — tras este pull

1. En el `.env` del **205** (si aún no está):

```env
DB_BACKUP_ENABLED=true
DB_BACKUP_DAILY_AT=02:00
DB_BACKUP_RETENTION_DAYS=14
```

2. `php artisan config:clear`
3. Probar: `php artisan db:backup` → debe crear `storage/backups/inventario_de_lenguas_*.dump` y decir **Backup OK**.
4. `php artisan schedule:list` → debe mostrar `db:backup` (p. ej. `0 2 * * *`) junto a `inventario:sync-lenguas`.
5. Confirmar que el despertador sigue activo (`schedule:work` / cron cada minuto). Sin eso **no** habrá backup a las 02:00.

Guía completa (fallos, restore, checklist): **`docs/inventario/backup-db-server.md`**

### Usuario super_admin de entrega (TIC)

Los usuarios **no** vienen en Git; viven en la BD del server. Credenciales documentadas en `docs/entrega-documentacion-proyecto.md`.

Si tras el pull no existe el usuario **TIC**:

```bash
php artisan tinker --execute="App\Models\User::query()->updateOrCreate(['username' => 'TIC'], ['name' => 'TIC', 'email' => 'tecnologia@colbeef.com', 'password' => 'Colbeef2026*', 'role' => 'super_admin', 'is_active' => true, 'must_change_password' => false]);"
```

Validar: login con usuario `TIC` / `Colbeef2026*` → acceso a **Gestión de usuarios**.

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
- Columna **Días en cava** (antigüedad desde `fecha_registro`; distinta de Vida útil). Tras pull: `view:clear`.
- Requiere migraciones `es_devolucion` / meta manual / `devolucion_motivo` (`php artisan migrate`).
- Doc: `docs/inventario/ingreso-devoluciones.md` · `docs/inventario/filtro-id-producto-server.md` · `docs/sincronizacion-inventario.md` (§5 Días en cava)

### Dashboard / Observatorio

- KPI **Devoluciones** (visible solo si hay stock) + paneles propietarios por vencer/vencidas.
- Gráficas **lollipop** (despachos 7 días, ingresos 5 días, usabilidad Observatorio).
- Enlace contextual **← Volver** / **← Dashboard** en módulos clave.
- Observatorio: **Conectados ahora**, ficha del día, filtros usuario/rol; ranking/heatmap sin avisos ni `*-estado`. Tras pull: `view:clear` y `route:clear`. `SESSION_DRIVER=database`.
- Doc: `docs/inventario/dashboard.md` · `docs/observatorio.md`

### Decomisos

- Sugerencias al escribir Id producto → `GET /decomisos-de-lenguas/sugerencias-producto?_=1&busca=...`
- Dictamen por defecto **Decomisado**
- Columna **Fecha de beneficio** (SIRT = Animal Insensibilizado; manual = ref. turno local)
- Filtros de listado con `action="/decomisos-de-lenguas"` (GET nativo)
- Doc: `docs/decomisos-manual.md`

### Gestión de usuarios / menú

- **Extras por usuario**: en Editar usuario → «Módulos del rol» (solo lectura) + «Módulos adicionales» (marcar/desmarcar). Acceso = rol ∪ extras. No incluye Gestión de usuarios ni Observatorio.
- **Nombre de usuario (login)**: sigue generándose automático desde el nombre y ahora también permite usar un **correo electrónico** (botón **Usar el correo** o escritura directa en crear/editar; compatible con Mi perfil).
- **Listado de usuarios**: la tabla de `/gestion-de-usuarios` se autoajusta al ancho de pantalla (hasta `78rem`) con wrap en registros largos y acciones en una sola línea. Tras pull: `php artisan view:clear` (no requiere migrate).
- Migración: `2026_12_04_190000_create_user_modulo_table`.
- Menú de cuenta → enlace **Work** (verde) **Colbeef** (rojo) → `http://192.168.20.205:8000/site.html`.
- Doc: `docs/roles-y-modulos.md`

### Restablecer contraseña (correo)

- Login → **¿Olvidaste tu contraseña?** → solo **usuario** → enlace al correo de esa ficha (token por username).
- Tras enviar, muestra el correo **enmascarado** (ej. `te*****a@colbeef.com`).
- Pie del correo en español (`lang/es.json`). Login: «Usuario o contraseña incorrectos.»
- **`.env`**: SMTP + `APP_URL=http://192.168.20.205:8007` (el link del mail sale de `APP_URL`).
- Bienvenida y menú: botón/enlace **WorkColbeef**.
- Doc: `docs/auth-reset-password.md`

### Entrega de conformidad / alistamientos

- Fix filas fantasma «Alistando (sin avance)» vacías tras salir del checklist: `close` fiable (`pagehide` + `sendBeacon`); heartbeat ya no recrea sesión cerrada; limpieza si no hay heartbeat ~2 min.
- Tras pull: `php artisan view:clear` (no requiere migrate).
- PDF del acta: columna **Código** en orden natural (despacho cerrado e importación Excel).
- Barra **Buscar despachos**: filtra el listado al escribir (N°, placa, conductor, operador, código, fecha). Tras pull: `php artisan view:clear`.
- Doc: `docs/entrega-conformidad.md`

### Observatorio

- Tabla **Conectados ahora** (En línea / Inactivo, módulo, IP, equipo). JSON `/observatorio/conectados`.
- Clic en usuario → recorrido de hoy.
- Filtros por usuario y rol; checkbox para ver refrescos automáticos.
- Tras pull: `php artisan view:clear` y `route:clear` (no requiere migrate).
- Doc: `docs/observatorio.md`

### Otros

- Checklist operativo completo: `docs/inventario/checklist-server.md`
- Entrega de conformidad (tiempo real + NUEVO + modal): `docs/entrega-conformidad.md`
- Dashboard KPIs / propietarios / Volver: `docs/inventario/dashboard.md`
- Deploy resumido: `docs/inventario/deploy-server-205.md`
- Respaldo diario BD: `docs/inventario/backup-db-server.md`

---

## Validación mínima en producción (205)

1. Entrar a `http://192.168.20.205:8007/`
2. Confirmar `migrate` OK (`user_modulo`) y `.env` con `APP_URL` + MAIL_* + `config:clear`
3. **Login** → «¿Olvidaste tu contraseña?» con un usuario que tenga correo → llega mail con link a `192.168.20.205:8007` (no localhost)
4. **Menú** → avatar → **WorkColbeef**; bienvenida también muestra el botón
5. **Gestión de usuarios** → extras de módulos on/off
6. **Dashboard** → gráficas lollipop despachos/ingresos; KPI Devoluciones si hay stock
7. **Inventario** / **Decomisos** / **Entrega** (alistamiento no deja fila fantasma al salir) / **Observatorio** (conectados ahora + ficha del día)
   - Inventario: columnas **Plan faena** y **Programación** con datos tras `inventario:sync-lenguas`; select Programación filtra; Excel con ambas columnas.
   - Destinos y etiquetas: mismas columnas (solo etiqueta, sin fecha).
   - Despacho de lenguas (checklist): filas ordenadas por Código; clic en el encabezado invierte el orden.
8. **Backup BD**: `php artisan db:backup` → `Backup OK` + archivo en `storage/backups/`; `schedule:list` muestra `db:backup`; schedule:work/cron activo

Si algo falla: Nginx `try_files` → `APP_URL` + MAIL_* → `config:clear` / `view:clear` / `route:clear` → docs arriba.
