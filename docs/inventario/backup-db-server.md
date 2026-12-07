# Respaldo diario de BD — qué hacer tras `git pull` (server 205)

Aplica a la base **PostgreSQL de la aplicación** (`DB_*` en `.env`), no a SIRT/Colbeef.

Dumps en: `{proyecto}/storage/backups/`  
Comando: `php artisan db:backup`  
Schedule: diario a la hora `DB_BACKUP_DAILY_AT` (default `02:00`)

Doc general de entrega: `docs/entrega-documentacion-proyecto.md` §4.4

---

## 1. Tras cada `git pull` en el 205

```bash
cd /ruta/del/proyecto   # inventario-de-lenguas en 192.168.20.205
git pull origin main
php artisan migrate --force
php artisan config:clear
php artisan view:clear
php artisan route:clear
```

Luego **configurar / verificar respaldos** (solo la primera vez o si cambian variables):

1. Confirmar que `DB_CONNECTION=pgsql` y que `DB_HOST` / `DB_DATABASE` / `DB_USERNAME` / `DB_PASSWORD` apuntan a la BD **del server**.
2. Añadir al `.env` del 205 (si aún no está):

```env
DB_BACKUP_ENABLED=true
DB_BACKUP_DAILY_AT=02:00
DB_BACKUP_RETENTION_DAYS=14
# Opcional si pg_dump no está en PATH:
# DB_BACKUP_PG_DUMP=C:\ruta\a\bin\pg_dump.exe
# Linux ejemplo:
# DB_BACKUP_PG_DUMP=/usr/bin/pg_dump
```

3. Recargar config:

```bash
php artisan config:clear
```

4. **Probar un backup ahora** (no espere a las 02:00):

```bash
php artisan db:backup
```

5. Confirmar que el schedule lo tiene registrado:

```bash
php artisan schedule:list
```

6. Asegurar que el **despertador** del schedule sigue activo (sin esto **no** habrá backup diario ni sync de inventario):

| SO del 205 | Qué dejar corriendo |
|------------|---------------------|
| Windows / Laragon | `scripts\start-schedule.bat` → `php artisan schedule:work` (ventana/servicio siempre abierto) |
| Linux | Cron cada minuto: `* * * * * cd /ruta/proyecto && php artisan schedule:run` |

---

## 2. Resultado esperado (checklist)

| Comprobación | Resultado OK |
|--------------|--------------|
| `php artisan db:backup` | Mensaje `Backup OK (…)`. |
| Archivo creado | `storage/backups/inventario_de_lenguas_YYYYMMDD_HHMMSS.dump` con tamaño &gt; 0 (típicamente cientos de KB o más). |
| `php artisan schedule:list` | Línea tipo `0 2 * * *  php artisan db:backup` (la hora cambia si `DB_BACKUP_DAILY_AT` no es 02:00) **y** la de `inventario:sync-lenguas`. |
| Carpeta | Existe `storage/backups/` y el usuario del PHP/cron puede escribir ahí. |
| Al día siguiente (tras 02:00, con schedule activo) | Aparece un `.dump` nuevo con fecha de esa madrugada. |
| Retención | Con `DB_BACKUP_RETENTION_DAYS=14`, dumps de más de 14 días se borran en la siguiente corrida de `db:backup`. |

Ejemplo de salida correcta de `db:backup`:

```text
Generando backup…
C:\...\storage\backups\inventario_de_lenguas_20261207_104004.dump
Backup OK (312.6 KB).
```

Ejemplo de `schedule:list` (fragmento):

```text
*/10 * * * *  php artisan inventario:sync-lenguas
0    2 * * *  php artisan db:backup
```

---

## 3. Si falla

| Síntoma | Qué revisar |
|---------|-------------|
| `solo soporta pgsql` | `.env`: `DB_CONNECTION=pgsql` + `config:clear` |
| `No se encontró pg_dump` | Instalar cliente PostgreSQL o definir `DB_BACKUP_PG_DUMP` con ruta absoluta al binario |
| `pg_dump falló` / auth | `DB_HOST`, puerto, usuario, contraseña; que el server pueda conectar a esa BD |
| Dump vacío o no se crea | Permisos de escritura en `storage/backups` |
| No aparece backup al día siguiente | El schedule **no está despierto** (falta `schedule:work` o cron). `schedule:list` solo **registra**; no ejecuta solo. |
| `db:backup` no sale en `schedule:list` | `DB_BACKUP_ENABLED=false` o typo en hora; poner `true`, `config:clear`, volver a listar |

---

## 4. Restaurar en el server (solo si hace falta)

**Cuidado:** reemplaza objetos/datos de la BD del `.env`.

Windows (PowerShell desde la raíz del proyecto):

```powershell
powershell -ExecutionPolicy Bypass -File scripts\restore-db.ps1 -DumpPath "storage\backups\inventario_de_lenguas_YYYYMMDD_HHMMSS.dump"
php artisan config:clear
```

Linux / genérico:

```bash
pg_restore -h "$DB_HOST" -p "$DB_PORT" -U "$DB_USERNAME" -d "$DB_DATABASE" \
  --clean --if-exists --no-owner --no-acl \
  storage/backups/inventario_de_lenguas_YYYYMMDD_HHMMSS.dump
php artisan config:clear
```

Luego probar login en `http://192.168.20.205:8007/`.

---

## 5. Qué no hace este backup

- No respalda la BD **SIRT/Colbeef** (solo lectura desde la app).
- No sube dumps a Git (`storage/backups` está en `.gitignore`).
- No sustituye un backup de infraestructura (copias a otro disco/NAS siguen siendo recomendables).
