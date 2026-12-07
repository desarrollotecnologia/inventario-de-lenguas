<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Symfony\Component\Process\Process;
use Throwable;

/**
 * Genera un dump PostgreSQL (formato custom -Fc) de la BD de la app.
 *
 * Programable a diario vía Schedule (DB_BACKUP_ENABLED / DB_BACKUP_DAILY_AT).
 * Requiere despertador del schedule (cron schedule:run o schedule:work).
 *
 * @see config/backup_db.php
 * @see docs/entrega-documentacion-proyecto.md
 */
class DatabaseBackupCommand extends Command
{
    protected $signature = 'db:backup
                            {--keep= : Días de retención (override; 0 = no borrar)}
                            {--dry-run : Solo muestra la ruta y el comando, no ejecuta}';

    protected $description = 'Respalda la base PostgreSQL de la aplicación en storage/backups';

    public function handle(): int
    {
        $connection = (string) config('database.default');
        if ($connection !== 'pgsql') {
            $this->error("La conexión default es «{$connection}». db:backup solo soporta pgsql.");

            return self::FAILURE;
        }

        $cfg = config('database.connections.pgsql', []);
        $host = (string) ($cfg['host'] ?? '127.0.0.1');
        $port = (string) ($cfg['port'] ?? '5432');
        $database = (string) ($cfg['database'] ?? '');
        $username = (string) ($cfg['username'] ?? '');
        $password = (string) ($cfg['password'] ?? '');

        if ($database === '' || $username === '') {
            $this->error('Faltan DB_DATABASE o DB_USERNAME en la conexión pgsql.');

            return self::FAILURE;
        }

        $dirRel = (string) config('backup_db.directory', 'backups');
        $dir = str_starts_with($dirRel, DIRECTORY_SEPARATOR) || preg_match('/^[A-Za-z]:\\\\/', $dirRel) === 1
            ? $dirRel
            : storage_path($dirRel);

        if (! File::isDirectory($dir)) {
            File::makeDirectory($dir, 0755, true);
        }

        $stamp = now()->format('Ymd_His');
        $file = $dir.DIRECTORY_SEPARATOR.$database.'_'.$stamp.'.dump';

        $pgDump = $this->resolvePgDump();
        if ($pgDump === null) {
            $this->error('No se encontró pg_dump. Instale PostgreSQL client o defina DB_BACKUP_PG_DUMP.');

            return self::FAILURE;
        }

        $cmd = [
            $pgDump,
            '-h', $host,
            '-p', $port,
            '-U', $username,
            '-d', $database,
            '-F', 'c',
            '-f', $file,
        ];

        if ($this->option('dry-run')) {
            $this->info('Dry-run: '.$file);
            $this->line(implode(' ', array_map('strval', $cmd)));

            return self::SUCCESS;
        }

        $this->info('Generando backup…');
        $this->line($file);

        try {
            $process = new Process($cmd, null, [
                'PGPASSWORD' => $password,
            ], null, 600);
            $process->run();
        } catch (Throwable $e) {
            report($e);
            $this->error('No se pudo ejecutar pg_dump: '.$e->getMessage());

            return self::FAILURE;
        }

        if (! $process->isSuccessful()) {
            $this->error(trim($process->getErrorOutput() ?: $process->getOutput()) ?: 'pg_dump falló.');
            if (is_file($file)) {
                @unlink($file);
            }

            return self::FAILURE;
        }

        if (! is_file($file) || filesize($file) === 0) {
            $this->error('El dump no se generó o quedó vacío.');

            return self::FAILURE;
        }

        $bytes = filesize($file) ?: 0;
        $this->info('Backup OK ('.$this->humanBytes($bytes).').');

        $keepOpt = $this->option('keep');
        $retention = is_string($keepOpt) && $keepOpt !== ''
            ? max(0, (int) $keepOpt)
            : (int) config('backup_db.retention_days', 14);

        $purged = $this->purgeOld($dir, $database, $retention);
        if ($purged > 0) {
            $this->line("Retención {$retention} día(s): se eliminaron {$purged} dump(s) antiguos.");
        }

        return self::SUCCESS;
    }

    protected function resolvePgDump(): ?string
    {
        $configured = trim((string) config('backup_db.pg_dump_path', ''));
        if ($configured !== '' && is_file($configured)) {
            return $configured;
        }

        $candidates = [
            'C:\\laragon\\bin\\postgresql\\postgresql-18.3-1-windows-x64-binaries\\bin\\pg_dump.exe',
            'C:\\Program Files\\PostgreSQL\\18\\bin\\pg_dump.exe',
            'C:\\Program Files\\PostgreSQL\\17\\bin\\pg_dump.exe',
            'C:\\Program Files\\PostgreSQL\\16\\bin\\pg_dump.exe',
            '/usr/bin/pg_dump',
            '/usr/local/bin/pg_dump',
        ];

        foreach ($candidates as $path) {
            if (is_file($path)) {
                return $path;
            }
        }

        $which = PHP_OS_FAMILY === 'Windows' ? 'where' : 'which';
        try {
            $process = Process::fromShellCommandline($which.' pg_dump');
            $process->run();
            if ($process->isSuccessful()) {
                $line = trim(explode("\n", str_replace("\r", '', $process->getOutput()))[0] ?? '');
                if ($line !== '' && is_file($line)) {
                    return $line;
                }
            }
        } catch (Throwable) {
            // ignore
        }

        return null;
    }

    protected function purgeOld(string $dir, string $database, int $retentionDays): int
    {
        if ($retentionDays <= 0) {
            return 0;
        }

        $cutoff = now()->subDays($retentionDays)->getTimestamp();
        $pattern = $dir.DIRECTORY_SEPARATOR.$database.'_*.dump';
        $deleted = 0;

        foreach (glob($pattern) ?: [] as $path) {
            if (! is_file($path)) {
                continue;
            }
            $mtime = filemtime($path);
            if ($mtime !== false && $mtime < $cutoff) {
                if (@unlink($path)) {
                    $deleted++;
                }
            }
        }

        return $deleted;
    }

    protected function humanBytes(int $bytes): string
    {
        if ($bytes < 1024) {
            return $bytes.' B';
        }
        if ($bytes < 1024 * 1024) {
            return round($bytes / 1024, 1).' KB';
        }

        return round($bytes / (1024 * 1024), 2).' MB';
    }
}
