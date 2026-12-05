# Restablecer contraseña por correo

Flujo para cuando un usuario olvida su clave (sin pasar por Gestión de usuarios).

## Cómo usarlo

1. Login → **¿Olvidaste tu contraseña?**
2. Indicar solo el **nombre de usuario** (único). El sistema resuelve el correo de esa ficha.
3. Si la cuenta está **activa** y tiene `email`, se envía un enlace (válido ~60 min).
4. El usuario elige nueva contraseña e inicia sesión.

**Por qué solo usuario:** varios pueden compartir el mismo correo; el token queda ligado al **username**, no al email, para no restablecer la cuenta equivocada.

La respuesta en pantalla es siempre genérica (no revela si el usuario existe).

## Rutas

| Método | Ruta | Nombre |
|--------|------|--------|
| GET | `/olvide-contrasena` | `password.request` |
| POST | `/olvide-contrasena` | `password.email` |
| GET | `/restablecer-contrasena/{token}` | `password.reset` |
| POST | `/restablecer-contrasena` | `password.update` |

Tabla de tokens: `password_reset_tokens` (ya existe en migraciones base).

## `.env` en el server (205)

**Importante:** el enlace del correo usa `APP_URL`, no cambia solo con `git pull`. En el 205 debe ser la URL pública del server:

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

Si `APP_URL` queda en `http://127.0.0.1:8000` o en la IP del PC de desarrollo (`.11`), el enlace del correo apuntará ahí y fallará desde otra máquina.

Tras editar `.env`:

```bash
php artisan config:clear
php artisan view:clear
```

Comprobar que el server pueda salir a `mail.colbeef.com.co:465` (firewall).

El pie del correo («Si tiene problemas para hacer clic…») va en español (`lang/es.json` + `locale('es')` en la notificación).

## Requisitos de datos

- Cada usuario que use este flujo debe tener un **correo válido** en su ficha (solo para recibir el mensaje).
- Cuentas **inactivas** no reciben enlace.
- El token se guarda asociado al **username** (columna clave de `password_reset_tokens`).

## Prueba rápida

```bash
php artisan tinker
>>> Mail::raw('Prueba SMTP lenguas', fn ($m) => $m->to('su-correo@colbeef.com.co')->subject('Prueba'));
```

Si falla, revisar host/puerto/credenciales y conectividad, no el código del formulario.

## Archivos clave

- `app/Services/Auth/PasswordResetByUsername.php`
- `app/Http/Controllers/Auth/PasswordResetLinkController.php`
- `app/Http/Controllers/Auth/NewPasswordController.php`
- `app/Notifications/ResetPasswordNotification.php`
- `resources/views/auth/forgot-password.blade.php`
- `resources/views/auth/reset-password.blade.php`
- `resources/views/auth/login.blade.php` (enlace)
