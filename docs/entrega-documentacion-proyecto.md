# Inventario de Lenguas — Documentación de entrega del proyecto

**Sistema:** Inventario de Lenguas  
**Organización:** Colbeef / desarrollo interno  
**Fecha del documento:** 8 de diciembre de 2026  
**Repositorio:** https://github.com/desarrollotecnologia/inventario-de-lenguas  
**Ambiente de producción:** http://192.168.20.205:8007/

### Credencial de entrega — super administrador (TIC)

Usuario de control registrado para entrega y soporte TIC. Rol: **`super_admin`** (acceso total, incluida Gestión de usuarios y Observatorio).

| Campo | Valor |
|-------|--------|
| Nombre | TIC |
| Usuario (login) | `TIC` |
| Correo | tecnologia@colbeef.com |
| Contraseña | `Colbeef2026*` |
| Rol | `super_admin` |
| Estado | Activo |

**Notas**

- El inicio de sesión es por **usuario** (`TIC`), no por correo (el correo corporativo puede repetirse en otras fichas).
- URL de acceso producción: `http://192.168.20.205:8007/login`
- Si en el servidor 205 aún no existe tras un `git pull`, crearlo con el comando de la sección 4.3 (los usuarios viven en la BD local, no en el repositorio Git).
- Tratar esta contraseña como confidencial de entrega; se recomienda rotarla tras la puesta en marcha si la política de seguridad lo exige.

---

## 1. Tecnologías y herramientas utilizadas

### 1.1 Lenguajes de programación

| Lenguaje | Uso |
|----------|-----|
| PHP 8.3+ | Lógica de negocio, API web, comandos Artisan |
| JavaScript | Interacciones en pantallas (polling, checklist, importación, modales) |
| HTML / CSS | Interfaces Blade |
| SQL | Consultas a PostgreSQL local y a SIRT/Colbeef |

### 1.2 Frameworks, librerías y herramientas

| Componente | Detalle |
|------------|---------|
| Laravel | Framework principal, versión lock **13.7.0** (`^13.0`) |
| barryvdh/laravel-dompdf | Generación de PDF (actas de conformidad), **v3.1.2** |
| phpoffice/phpspreadsheet | Lectura de Excel `.xls` / `.xlsx` (importación Entrega), **5.12.0** |
| Vite + laravel-vite-plugin | Empaquetado de assets (uso principal en pantalla de bienvenida) |
| Tailwind CSS 4 | Estilos en assets Vite |
| Axios | Cliente HTTP en bootstrap JS |
| PHPUnit / Pint / Collision | Calidad y pruebas (entorno de desarrollo) |
| Composer / npm | Gestión de dependencias PHP y Node |
| Git / GitHub | Control de versiones y despliegue |

### 1.3 Frontend y backend

- **Frontend:** plantillas Blade, CSS embebido/por pantalla, JavaScript vanilla. Sin SPA (React/Vue).
- **Backend:** controladores HTTP, capa de servicios (`app/Services`), utilidades (`app/Support`), middleware de módulos/roles, comandos Artisan y scheduler.
- **Autenticación:** sesión Laravel; restablecimiento de contraseña por correo; SSO WorkColbeef opcional.

### 1.4 Motor de base de datos, estructura y modelo de datos

- **Base de datos de la aplicación:** PostgreSQL (preferida en servidor). El `.env.example` contempla también SQLite para entornos de prueba.
- **Base de datos externa (solo lectura operativa):** PostgreSQL SIRT/Colbeef (conexión `colbeef`), usada para ingresos en vivo, sync de inventario, despacho Colbeef, decomisos SIRT, etc.

**Tablas principales de la aplicación**

| Tabla | Propósito |
|-------|-----------|
| `users` | Usuarios, rol, estado activo, cambio forzado de clave, vínculo WorkColbeef |
| `modulos`, `role_modulo`, `user_modulo` | Catálogo de módulos, matriz por rol y extras por usuario |
| `ingreso_lenguas_locales` | Réplica local del inventario de lenguas |
| `despachos` | Cabeceras de despacho cerrados |
| `despostes` | Salidas a desposte |
| `decomisos_manuales` | Decomisos registrados en la app |
| `despacho_operador_placas` | Catálogo placa ↔ operador |
| `despacho_alistamiento_compromisos` (+ ítems) | Estado de alistamiento en vivo |
| `despacho_importaciones` (+ `despacho_importacion_codigos`) | Lotes Excel de Entrega y códigos cruzados con inventario |
| `sessions`, `password_reset_tokens`, `jobs`, `cache`, … | Infraestructura Laravel |

**Relaciones principales**

- Usuario → módulos (rol + extras).
- Ingreso local → despacho / desposte / usuario.
- Importación Excel → códigos → fila de inventario; al cerrar → `despacho_id`.
- Despacho → muchas lenguas despachadas.

### 1.5 Arquitectura general del sistema

Arquitectura **MVC Laravel** con:

1. Capa de presentación (Blade + JS).
2. Controladores por dominio (Inventario, Despacho, Entrega, Decomisos, Usuarios…).
3. Servicios de dominio (sync SIRT, extractor Excel, registro de importaciones, consultas PPV Colbeef, SSO).
4. Middleware de autorización por módulo (`module:*`) y gestión de usuarios.
5. Réplica local de inventario sincronizada desde SIRT (no se escribe de vuelta a SIRT en despacho/desposte/decomiso).
6. Scheduler / comandos para sync y mantenimiento operativo.

### 1.6 Servicios externos, APIs e integraciones

| Integración | Descripción |
|-------------|-------------|
| SIRT / Colbeef (PostgreSQL) | Fuente de ingresos, destinos, vehículos/placas, decomisos SIRT |
| WorkColbeef SSO | Ingreso con código SSO (deshabilitado por defecto) |
| API interna WorkColbeef | `POST /api/internal/workcolbeef/users/sync` (aprovisionamiento) |
| SMTP Colbeef | Envío de correo para restablecer contraseña |
| DomPDF | Actas / documentos de conformidad |
| Excel SIRT | Importación de mapa de despacho (`.xls`/`.xlsx`) en Entrega |

### 1.7 Infraestructura, servidor y despliegue

| Entorno | URL / notas |
|---------|-------------|
| Producción | `http://192.168.20.205:8007/` (Nginx + PHP) |
| Desarrollo LAN | Laragon (p. ej. `192.168.20.11:8007`) |
| Local artisan | `php artisan serve` (`127.0.0.1:8000`) |

Despliegue típico: `git pull origin main` → `php artisan migrate --force` → limpieza de cachés → `php artisan modulos:sync-matriz`. Detalle en `docs/inventario/deploy-server-205.md` y `docs/inventario/PULL-EN-SERVER-205.md`.

### 1.8 Dependencias y versiones necesarias

**PHP / Composer (producción)**

- PHP `^8.3`
- `laravel/framework` `^13.0` (lock 13.7.0)
- `barryvdh/laravel-dompdf` `^3.1`
- `phpoffice/phpspreadsheet` `^5.12`
- `laravel/tinker` `^3.0`

**Node (build de assets, si se regeneran)**

- Vite 8, Tailwind 4, laravel-vite-plugin 3, Axios 1.x

**Servidor**

- Extensiones PHP habituales de Laravel (pdo_pgsql/sqlite, mbstring, openssl, etc.)
- Acceso de red a PostgreSQL SIRT y al SMTP corporativo
- Cron / tarea programada para `php artisan schedule:run` (sync de inventario)

---

## 2. Manuales de usuario

### 2.1 Manual de usuario general

#### Descripción del sistema

Aplicativo web para gestionar el **inventario local de lenguas**, el **despacho / desposte**, la **entrega a conformidad**, **decomisos**, **historial** y la **administración de usuarios**, apoyado en una réplica sincronizada desde SIRT/Colbeef.

#### Acceso y navegación

1. Ingresar por la URL de producción o desarrollo.
2. Autenticarse con usuario/contraseña (u SSO si está habilitado).
3. Tras el login, el **menú principal** muestra solo los módulos autorizados según rol (y extras).
4. Cada módulo tiene su propio flujo; el botón/enlaces de retorno llevan al menú o al listado correspondiente.

#### Módulos y funcionalidades

| Módulo | Funcionalidad principal |
|--------|-------------------------|
| **Dashboard** | KPIs de stock, vencimientos, devoluciones y gráficas de seguimiento |
| **Inventario de Lenguas** | Consulta de stock local, filtros, exportación, sync, devoluciones; columna **Días en cava** (antigüedad desde fecha de registro) |
| **Destinos y etiquetas** | Destino logístico + ADI./SAL.; filtros próximas a vencer / vencidas; propietario con datalist; **aplicar destino masivo** (SEL.). Doc: `docs/destinos-y-etiquetas.md` |
| **Ingresos de Lenguas** | Consulta en vivo a SIRT (no edita la réplica desde esta pantalla) |
| **Despacho de Lenguas** | Selección de placa (Colbeef o importación Excel), checklist, cierre de despacho |
| **Lenguas Desposte** | Salida de lenguas a desposte |
| **Historial** | Consulta de despachos/despostes realizados |
| **Historial del producto** | Ficha por código: línea de tiempo (ingreso, cambios de destino SIRT/manual, despacho/desposte/decomiso) y gráfica de días en cava |
| **Entrega de conformidad** | Seguimiento de alistamientos, despachos, PDF/manifiestos, **importación Excel** para armar el checklist del logístico |
| **Decomisos** | Consulta SIRT + registro manual (según rol) y Excel |
| **Gestión de usuarios** | Alta/edición, activar/inactivar, reset de clave, módulos adicionales |
| **Observatorio** | Conectados ahora, ficha del día, filtros y usabilidad (solo super administración). Doc: `docs/observatorio.md` |

#### Procesos operativos habituales

1. **Sync de inventario** (programado o manual) → stock disponible en Inventario.
2. **Entrega importa Excel** (mapa SIRT) → se cruzan lenguas con stock local → lote pendiente por placa.
3. **Logística** abre el checklist de la importación (o placa Colbeef), escanea/valida y **finaliza despacho**.
4. **Entrega** ve el despacho cerrado, imprime PDF/llave; el chip «NUEVO» dura 10 minutos o hasta abrir/imprimir.
5. **Calidad / roles autorizados** registran decomisos manuales cuando corresponde.
6. **Planillaje / admin** ajustan destinos y etiquetas cuando el proceso de negocio lo requiere.

Documentación detallada adicional: `docs/entrega-importar-excel.md`, `docs/entrega-conformidad.md`, `docs/roles-y-modulos.md`, `docs/sincronizacion-inventario.md`, `docs/historial-lenguas.md`, `docs/destinos-y-etiquetas.md`, `docs/observatorio.md`, `docs/manual-usuario-planillaje.md`.

### 2.2 Manual de usuario por roles

El acceso efectivo de un usuario es: **módulos del rol ∪ módulos adicionales** configurados en Gestión de usuarios.

| Rol | Perfil | Módulos habilitados | Restricciones / acciones típicas |
|-----|--------|---------------------|----------------------------------|
| **super_admin** | Control total | Todos, incl. usuarios y observatorio | Administración completa; recibe aviso sonoro de despacho nuevo |
| **admin** | Administración operativa | Operativos (sin usuarios/observatorio) | Decomisos con escritura; destinos y etiquetas |
| **supervisor** | Turno / planta | Dashboard, inventario, ingresos, despacho, desposte, historial, historial del producto, entrega, decomisos | Sin Destinos y etiquetas; decomisos **solo lectura** |
| **gerencia** | Consulta gerencial | Dashboard, inventario, ingresos, historial, historial del producto, decomisos | Sin destinos ni despacho; decomisos lectura |
| **logistico** / **operador** | Operación de salida | Dashboard, inventario, despacho, desposte, historial, historial del producto | Ejecuta checklists y cierra despachos/despostes |
| **auxiliar** / **user** | Apoyo de entrega | Dashboard, inventario, historial, historial del producto, entrega, decomisos | Decomisos lectura; aviso sonoro al cerrar despacho; importa Excel y genera documentos |
| **planillaje** | Planillas | Dashboard, inventario, Destinos y etiquetas, historial del producto, decomisos | Decomisos lectura. Manual: `docs/manual-usuario-planillaje.md` |
| **calidad** | Calidad | Dashboard, inventario, historial del producto, decomisos | Decomisos con **escritura** |

**Notas**

- `gestion_usuarios` y `observatorio` no se otorgan como extras; quedan ligados a super administración.
- Tras cambiar la matriz en configuración: `php artisan modulos:sync-matriz`.

---

## 3. Estado actual del desarrollo

### 3.1 Funcionalidades implementadas y operativas

- Autenticación, menú por roles, dashboard, inventario local con sync SIRT, destinos y etiquetas, ingresos en vivo, despacho (Colbeef y checklist), desposte, historial de despacho, **historial del producto** (ficha + timeline + días en cava + bitácora de destinos), entrega a conformidad (PDF/manifiestos, polling, badge NUEVO), decomisos, gestión de usuarios, observatorio, restablecimiento de contraseña por correo.
- **Importación de Excel en Entrega a conformidad** para obtener las lenguas a despachar, cruzarlas con el inventario local y habilitar el checklist del rol logístico (con fusión por placa y omisión de códigos ya presentes en lotes abiertos).
- **Bitácora de cambios de destino** (`destino_cambios`): registra altas/reprogramaciones desde SIRT y ediciones en Destinos y etiquetas para la línea de tiempo del producto.

### 3.2 Funcionalidades en desarrollo

- Ninguna hasta el momento.

### 3.3 Funcionalidades pendientes de implementar

- Seguir afinando **Destinos y etiquetas** con el área de Planillaje (el rol ya incluye el módulo en la matriz base).

### 3.4 Errores conocidos, limitaciones o inconvenientes identificados

- Los errores técnicos detectados en operación se fueron **mitigando** en las entregas recientes (alistamientos fantasma, duplicados pendiente/despachado, importación `.xls`, etc.).
- **Limitación operativa actual:** uso incompleto del aplicativo por **falta de socialización** con las áreas comprometidas (**Planillaje** y **Calidad**).

### 3.5 Requerimientos que aún no han sido desarrollados

- Los requerimientos acordados para el alcance actual se consideran **completos**.

### 3.6 Ajustes o mejoras pendientes

- Optimización del módulo **Destinos y etiquetas** (cambios de destino).
- Evaluar si se puede **retirar la importación Excel** del módulo de Entrega a conformidad y reemplazarla por **consulta directa desde la base de datos SIRT**, cuando el área lo valide.

### 3.7 Pruebas realizadas y resultados obtenidos

Se realizaron pruebas funcionales y de verificación en desarrollo y en servidor de producción, alineadas con la documentación operativa del proyecto:

| Ámbito | Qué se validó | Resultado |
|--------|----------------|-----------|
| Inventario / filtros | Filtros por ID producto y `APP_URL` en 205 | Correcto tras ajustes de rutas y Nginx |
| Sync inventario | `inventario:sync-lenguas`, destinos locales vs SIRT | Operativo según checklist de servidor |
| Despacho / alistamiento | Cierre de checklist, heartbeat y salida sin filas fantasma | Mitigado y verificado en Entrega |
| Entrega / PDF | Generación de documentos y badge NUEVO (10 min / al imprimir) | Operativo |
| Importación Excel | `.xls`/`.xlsx`, solo lenguas, cruce con stock, fusión por placa | Operativo en entorno de trabajo |
| Decomisos | Sugerencias, dictamen, fecha de beneficio | Verificado en checklist post-pull |
| Auth / correo | Olvidé / restablecer contraseña vía SMTP | Operativo con `.env` de correo configurado |
| Roles / módulos | Matriz y `modulos:sync-matriz` | Coherente con menú y middleware |
| Pruebas automatizadas | Suite PHPUnit (SSO/provisioning WorkColbeef, parser destinos, ejemplos) | Disponibles en repositorio; el grueso de la validación operativa es manual en planta |

### 3.8 Confirmación de finalización

El sistema se encuentra **en operación y funcionando**, a la espera de **nuevos cambios** que puedan surgir de la **socialización con las áreas comprometidas** (Planillaje y Calidad). No se reportan funcionalidades en desarrollo activo en este momento.

---

## 4. Documentación para mantenimiento y futuras implementaciones

### 4.1 Procesos principales y reglas de negocio

1. **Inventario local** es la fuente de verdad operativa para despacho/desposte; se alimenta por sync desde SIRT.
2. La sync **no elimina** histórico por sí sola; limpiezas fuertes usan comandos documentados (`inventario:limpiar-operativo`, etc.).
3. Campos locales `es_adicional`, `es_salida` y destino con `destino_local=true` **no son pisados** por la sync.
4. Despacho, desposte y decomiso manual **no escriben** de vuelta a SIRT.
5. **Importación Excel (Entrega):** solo lenguas (`-1001` → `-6000`); cruce con stock sin despachar; fusión al lote abierto de la misma placa; omisión de códigos ya en lotes abiertos; no reutiliza filas de inventario ya ligadas a otro lote abierto.
6. Al finalizar un despacho desde importación se crea un `despachos` normal y se cierra el lote.
7. Autorización = rol + extras; menú y rutas protegidos por middleware `module:*`.

### 4.2 Endpoints y servicios disponibles

**Públicos / autenticación**

- `GET /`, `GET|POST /login`, `POST /logout`
- `GET|POST /olvide-contrasena`, `GET|POST /restablecer-contrasena/{token}`
- `GET /auth/sso/workcolbeef`
- `GET /up` (health)

**Aplicación (requieren sesión + módulo)**

| Dominio | Rutas representativas |
|---------|------------------------|
| Menú / perfil | `/menu`, `/mi-perfil`, `/cambiar-contrasena` |
| Usuarios | `/gestion-de-usuarios` (+ CRUD, activar, reset) |
| Dashboard / observatorio | `/dashboard`, `/observatorio`, `/observatorio/conectados` |
| Inventario | `/inventario-de-lenguas`, Excel, importar-hoy, devoluciones |
| Destinos | `/cambios-de-destinos` (+ patch / masivos) |
| Ingresos | `/ingresos-de-lenguas` |
| Despacho | selección de placas, checklist, checklist-importación, finalizar, alistamiento-estado, operador-placa |
| Desposte | vista + finalizar |
| Historial | listado y detalle de despacho/desposte |
| Historial del producto | `/historial-de-lenguas` (+ sugerencias) |
| Entrega | index, importar Excel, detalle importación, PDF, destinos JSON, estados/avisos/importaciones |
| Decomisos | index, Excel, sugerencias, alta manual |

**API**

- `POST /api/internal/workcolbeef/users/sync`

El detalle de nombres de rutas Laravel está en `routes/web.php` y `routes/api.php`.

### 4.3 Administración de usuarios y roles

1. Solo **super_admin** (capacidad `can.manage.users`) accede a Gestión de usuarios.
2. Crear/editar: nombre, username, correo, rol, activo, módulos adicionales.
3. Reset de clave puede forzar cambio en el próximo ingreso.
4. Inactivar impide el uso del sistema.
5. Tras editar `config/modulos_por_rol.php` en código: ejecutar `php artisan modulos:sync-matriz` (no borra extras `user_modulo`).
6. Documentación: `docs/roles-y-modulos.md`, `docs/auth-reset-password.md`, `docs/SSO_WORKCOLBEEF.md`.

**Usuario de entrega TIC (`super_admin`)** — ver tabla al inicio de este documento.

Crear o actualizar en el **servidor 205** (si no aparece en Gestión de usuarios):

```bash
php artisan tinker --execute="App\Models\User::query()->updateOrCreate(['username' => 'TIC'], ['name' => 'TIC', 'email' => 'tecnologia@colbeef.com', 'password' => 'Colbeef2026*', 'role' => 'super_admin', 'is_active' => true, 'must_change_password' => false]);"
```

Comprobar login: usuario `TIC` / contraseña `Colbeef2026*` → menú con todos los módulos y **Gestión de usuarios**.

### 4.4 Copias de seguridad y restauración de la base de datos

La BD de la app es **PostgreSQL** (`DB_*` en `.env`). Los dumps **no** se suben a Git (carpeta ignorada).

**Carpeta de respaldos (local):**

`c:\laragon\www\inventario-de-lenguas\storage\backups\`

Archivo generado:

`storage\backups\inventario_de_lenguas_YYYYMMDD_HHMMSS.dump`

#### Backup diario automático

Queda programado en el **scheduler Laravel** (`php artisan db:backup`) todos los días a la hora `DB_BACKUP_DAILY_AT` (por defecto **02:00**).

| Variable `.env` | Default | Efecto |
|-----------------|---------|--------|
| `DB_BACKUP_ENABLED` | `true` | Activa/desactiva el job diario |
| `DB_BACKUP_DAILY_AT` | `02:00` | Hora local del servidor |
| `DB_BACKUP_RETENTION_DAYS` | `14` | Borra dumps más antiguos (0 = no borrar) |
| `DB_BACKUP_DIRECTORY` | `backups` | Subcarpeta bajo `storage/` |
| `DB_BACKUP_PG_DUMP` | (auto) | Ruta a `pg_dump` si no está en PATH |

**Requisito:** el despertador del schedule debe estar activo (igual que la sync de inventario):

- Windows / Laragon: dejar corriendo `scripts\start-schedule.bat` (`php artisan schedule:work`)
- Linux: cron cada minuto → `php artisan schedule:run`

Comprobar: `php artisan schedule:list` (debe listar `db:backup`).  
Probar ahora: `php artisan db:backup`.

**Tras `git pull` en el server 205** (configuración, checklist de resultado esperado y fallos):  
`docs/inventario/backup-db-server.md` · también referenciado en `docs/inventario/PULL-EN-SERVER-205.md`.

#### Manual (PowerShell)

```powershell
powershell -ExecutionPolicy Bypass -File scripts\backup-db.ps1
powershell -ExecutionPolicy Bypass -File scripts\restore-db.ps1
powershell -ExecutionPolicy Bypass -File scripts\restore-db.ps1 -DumpPath "storage\backups\archivo.dump"
```

Tras restaurar: `php artisan config:clear` y probar login.

#### Equivalente `pg_dump` / `pg_restore`

```bash
pg_dump -h <HOST> -p <PUERTO> -U <USUARIO> -d <NOMBRE_BD> -F c -f storage/backups/inventario_lenguas_YYYYMMDD_HHMM.dump
pg_restore -h <HOST> -p <PUERTO> -U <USUARIO> -d <NOMBRE_BD> --clean --if-exists --no-owner --no-acl storage/backups/archivo.dump
```

**Recomendaciones**

- Mantener `schedule:work` o cron activos para que el backup diario (y la sync) se ejecuten.
- La BD SIRT/Colbeef es externa: su backup es responsabilidad de la infraestructura SIRT.
- No versionar dumps ni credenciales en Git.

### 4.5 Procedimiento de despliegue y actualización

En el servidor **192.168.20.205**:

```bash
cd /ruta/del/proyecto
git pull origin main
php artisan migrate --force
php artisan config:clear
php artisan view:clear
php artisan route:clear
php artisan modulos:sync-matriz
```

Cuando el pull incluya cambios de inventario/destinos, forzar sync si aplica:

```bash
php artisan inventario:sync-lenguas
```

Verificar:

- `APP_URL=http://192.168.20.205:8007`
- Nginx `try_files $uri $uri/ /index.php$is_args$args;`
- SMTP si se usa restablecimiento de contraseña
- Schedule activo para sync periódico

Guías: `docs/inventario/deploy-server-205.md`, `docs/inventario/PULL-EN-SERVER-205.md`, `docs/inventario/nginx-query-string.md`.

### 4.6 Limitaciones técnicas para futuras ampliaciones

1. La sync depende del **scheduler**; no basta con tener solo el Inventario abierto en un navegador.
2. Hay **tope de consulta** a SIRT (`INGRESOS_LENGUAS_CONSULTA_LIMIT`); volúmenes mayores requieren estrategia de catch-up.
3. **No hay escritura** hacia SIRT desde despacho/desposte/decomiso: integraciones bidireccionales serían un proyecto nuevo.
4. Sustituir el Excel de Entrega por consulta SIRT implica rediseñar el origen del checklist y validar con Logística/Entrega.
5. SSO WorkColbeef está **apagado por defecto** y no asigna `super_admin` desde el aprovisionamiento externo.
6. Avisos sonoros requieren pestaña abierta y gesto de usuario en el navegador.
7. El rol **planillaje** incluye **Destinos y etiquetas** en la matriz base (`cambios_destinos`); tras pull ejecutar `php artisan modulos:sync-matriz`.
8. Cualquier cambio de Nginx/`APP_URL` puede romper filtros, enlaces de correo o sugerencias si no se valida el checklist post-despliegue.

---

## Anexos — documentación interna relacionada

| Documento | Contenido |
|-----------|-----------|
| `docs/roles-y-modulos.md` | Matriz de roles y extras |
| `docs/entrega-importar-excel.md` | Flujo Excel → checklist |
| `docs/entrega-conformidad.md` | Tiempo real Entrega / NUEVO / PDF con códigos en orden / buscar despachos |
| `docs/sincronizacion-inventario.md` | Sync y limpieza |
| `docs/auth-reset-password.md` | Correo y reset |
| `docs/SSO_WORKCOLBEEF.md` | SSO |
| `docs/decomisos-manual.md` | Decomisos |
| `docs/inventario/deploy-server-205.md` | Despliegue |
| `docs/inventario/PULL-EN-SERVER-205.md` | Post-pull producción |
| `docs/inventario/backup-db-server.md` | Backup diario tras pull: config, prueba y resultado esperado |
