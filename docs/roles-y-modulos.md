# Roles y módulos (guía operativa)

Fuente de verdad de la **matriz por rol**: [`config/modulos_por_rol.php`](../config/modulos_por_rol.php).  
El menú y el middleware `module:*` leen la BD (`modulos` + `role_modulo`). Tras editar la config:

```bash
php artisan modulos:sync-matriz
```

`modulos:sync-matriz` **no** toca los extras por usuario (`user_modulo`).

---

## Extras por usuario (excepciones)

Además del rol, en **Gestión de usuarios → Editar** se pueden marcar **módulos adicionales** para una persona.

| Concepto | Dónde | Efecto |
|----------|--------|--------|
| Módulos del rol | `role_modulo` (matriz) | Base para todos los del mismo rol |
| Módulos adicionales | `user_modulo` | Solo ese usuario; se pueden quitar desmarcando |

**Acceso efectivo** = módulos del rol **∪** extras del usuario (`User::canAccessModule`).

- No se puede quitar desde extras un módulo que el rol ya otorga (cambie el rol o la matriz).
- No se ofrecen como extra: `gestion_usuarios` ni `observatorio` (siguen ligados a `super_admin` / `canManageUsers`).
- WorkColbeef provisioning sigue enviando solo `role`; los extras se gestionan en esta app.

---

## Catálogo de módulos (claves)

| Clave | Emoji | Nombre en menú | Notas |
|-------|-------|----------------|-------|
| `dashboard` | 📊 | Dashboard | KPIs |
| `inventario` | 📦 | Inventario de Lenguas | Réplica local; filtros Adicionales/Salidas con badge |
| `cambios_destinos` | 🏷️ | **Destinos y etiquetas** | Destino + ADI./SAL.; próximas a vencer / vencidas; propietario con datalist; destino masivo (SEL.). Doc: `docs/destinos-y-etiquetas.md`. Clave interna `cambios_destinos` (no renombrar). |
| `ingresos` | 📥 | Ingresos de Lenguas | Solo consulta SIRT |
| `despacho` | 🚚 | Despacho de Lenguas | Placas / checklist |
| `desposte` | 🏭 | Lenguas Desposte | Movimiento a planta |
| `historial` | 📋 | Historial de despacho | Incluye filtro por código de producto |
| `historial_lenguas` | 🔎 | **Historial del producto** | Ficha por código: timeline (incl. cambios de destino SIRT/manual vía `destino_cambios`) + días en cava. Distinto de Historial de despacho. Doc: `docs/historial-lenguas.md`. |
| `entrega` | 📄 | Entrega de conformidad | PDF / manifiestos |
| `decomisos` | 🚫 | Decomisos | Algunos roles solo lectura (`decomisos_solo_lectura`) |
| `gestion_usuarios` | 👥 | Gestión de usuarios | Solo `super_admin` |
| `observatorio` | 🔭 | Observatorio | Solo `super_admin`. Presencia, ficha del día y usabilidad. Doc: `docs/observatorio.md`. |

Los emojis del menú se definen en `config/modulos_por_rol.php` → `emojis` (solo presentación; no van a BD). Tras cambiarlos: `php artisan config:clear` y `view:clear`.

Campos locales en `ingreso_lenguas_locales` (independientes de SIRT):

| Campo | Uso |
|-------|-----|
| `es_adicional` / `es_salida` | Etiquetas ADI. / SAL. La sync **no** las borra. |
| `destino` + `destino_local` | Si se edita el destino en **Destinos y etiquetas**, `destino_local=true` y la sync **no** lo sobrescribe con el destino de SIRT. Los cambios (SIRT o manual) se auditan en `destino_cambios`. |

**Ingresos de Lenguas** sigue mostrando el destino de SIRT en vivo (no usa la réplica local). Inventario, despacho, desposte, historial y entrega sí leen el destino local.

---

## Roles asignables

| Rol | Perfil | Módulos (resumen) |
|-----|--------|-------------------|
| `super_admin` | Control total | Todos, incl. usuarios y observatorio; aviso sonoro + toast de despacho nuevo (como auxiliar) |
| `admin` | Administración operativa | Todo lo operativo (sin usuarios/observatorio); decomisos con escritura |
| `supervisor` | Responsable de turno / planta | Operación de piso (inventario, ingresos, despacho, desposte, historial, historial del producto, entrega); **sin** Destinos y etiquetas; **decomisos solo lectura** |
| `gerencia` | Consulta gerencial | Dashboard, inventario, ingresos, historial, historial del producto, decomisos (lectura) — **sin** destinos/etiquetas ni despacho |
| `logistico` / `operador` | Operación de salida | Inventario, despacho, desposte, historial, historial del producto |
| `auxiliar` / `user` | Apoyo | Inventario, historial, historial del producto, entrega, decomisos (lectura). Recibe aviso sonoro + toast al cerrarse un despacho (ver `docs/aviso-despacho-auxiliar.md`) |
| `planillaje` | Planillas | Inventario + **Destinos y etiquetas** + historial del producto + decomisos (lectura). Manual: `docs/manual-usuario-planillaje.md` |
| `calidad` | Calidad | Inventario + historial del producto + decomisos (escritura) |

### Por qué `supervisor` queda así

Un supervisor de turno necesita **ver stock**, **despachar/despostar**, **consultar ingresos e historial** y **revisar actas**, sin administrar usuarios, observatorio ni **Destinos y etiquetas** (esa edición queda en admin u otros roles operativos). Los decomisos manuales quedan en **solo lectura** para que no se confunda con el rol de calidad (que sí registra).

Si en planta el supervisor también debe registrar decomisos manuales, quítelo de `decomisos_solo_lectura` en la config y vuelva a sincronizar la matriz.

---

## Checklist servidor tras cambiar roles

```bash
git pull
php artisan modulos:sync-matriz
php artisan config:clear
php artisan view:clear
```

---

## Gestión de usuarios — nombre de usuario y listado

Pantallas: `/gestion-de-usuarios`, `/gestion-de-usuarios/crear`, `/gestion-de-usuarios/{user}/editar`.

### Nombre de usuario (login)

El campo `#gu-username` (`users.username`, `varchar(191)` único) permite dos formatos:

1. **Automático / clásico**: se genera solo desde el nombre completo (`juan.carreno`, caracteres `a-z`, `0-9`, `.`, `_`, `-`). Si ya existe y sigue en modo automático (`username_mode=auto`), el servidor desempata con `.2`, `.3`, etc.
2. **Correo electrónico como usuario**: puede escribirse directo en `#gu-username` o elegirse con el botón **Usar el correo** (copia el campo Correo electrónico en minúsculas y se mantiene sincronizado). Si ya existe, se rechaza con mensaje de duplicado sin alterarlo.

La regla central vive en `GestionUsuariosController::reglasValidacionUsername()` y la reutiliza `PerfilController` para que los usuarios cuyo login sea su correo puedan editar su perfil sin error. Login y restablecimiento de contraseña ya operan sobre `username` normalizado en minúsculas.

### Listado adaptable

- En `/gestion-de-usuarios`, `.page-bar--list` y `.sheet--list` se ajustan al ancho de pantalla hasta `78rem` (~1248 px), manteniendo los formularios de crear y editar en `56rem`.
- **Nombre**, **Usuario** y **Correo** envuelven texto largo (`overflow-wrap: anywhere`) sin romper la tarjeta; **Estado**, **Alta** y **Acciones** se mantienen en una sola línea.
- Tras `git pull` en el server: `php artisan view:clear` (no requiere migración).
