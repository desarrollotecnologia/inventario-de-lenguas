<?php

/**
 * Respaldo diario de la BD de la aplicación (PostgreSQL).
 *
 * Comando: php artisan db:backup
 * Schedule: routes/console.php (requiere cron / schedule:work).
 *
 * @see docs/entrega-documentacion-proyecto.md §4.4
 */
return [

    /** Activar el job diario en el scheduler Laravel. */
    'enabled' => (bool) env('DB_BACKUP_ENABLED', true),

    /** Hora local del servidor (H:i) para el respaldo diario. */
    'daily_at' => (string) env('DB_BACKUP_DAILY_AT', '02:00'),

    /**
     * Carpeta relativa a storage/ (o absoluta).
     * Por defecto: storage/backups
     */
    'directory' => env('DB_BACKUP_DIRECTORY', 'backups'),

    /** Días a conservar; 0 = no borrar dumps viejos. */
    'retention_days' => max(0, (int) env('DB_BACKUP_RETENTION_DAYS', 14)),

    /**
     * Ruta a pg_dump.exe / pg_dump. Vacío = buscar en PATH y rutas típicas Laragon/Windows.
     */
    'pg_dump_path' => env('DB_BACKUP_PG_DUMP', ''),
];
