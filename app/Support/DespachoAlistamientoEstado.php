<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;

final class DespachoAlistamientoEstado
{
    private const TTL_MINUTES = 30;

    /** Sin heartbeat reciente se oculta (salida del checklist o sesión abandonada). */
    private const STALE_SECONDS = 120;

    private const REGISTRY_KEY = 'despacho.alistamiento.ids';

    public static function start(int $vehiculoId, array $meta = []): void
    {
        if ($vehiculoId <= 0) {
            return;
        }

        $key = self::key($vehiculoId);
        $now = now()->toIso8601String();
        $prev = Cache::get($key);
        $payload = is_array($prev) ? $prev : [];

        $payload['vehiculo_id'] = $vehiculoId;
        $payload['empresa'] = self::take($meta, 'empresa', $payload['empresa'] ?? '');
        $payload['placa'] = self::take($meta, 'placa', $payload['placa'] ?? '');
        $payload['conductor'] = self::take($meta, 'conductor', $payload['conductor'] ?? '');
        $payload['user_name'] = self::take($meta, 'user_name', $payload['user_name'] ?? '');
        $payload['opened_at'] = $payload['opened_at'] ?? $now;
        $payload['heartbeat_at'] = $now;
        $payload['activity_at'] = $payload['activity_at'] ?? null;
        $payload['activity_count'] = (int) ($payload['activity_count'] ?? 0);
        $payload['lenguas_total'] = self::intFrom($meta, 'lenguas_total', (int) ($payload['lenguas_total'] ?? 0));
        $payload['lenguas_alistadas'] = self::intFrom($meta, 'lenguas_alistadas', (int) ($payload['lenguas_alistadas'] ?? 0));
        $payload['status'] = 'alistando';

        self::putAndRemember($vehiculoId, $payload);
    }

    public static function heartbeat(int $vehiculoId, array $progress = []): void
    {
        if ($vehiculoId <= 0) {
            return;
        }

        // No recrear tras close: un heartbeat tardío sin meta dejaba filas fantasma vacías.
        $payload = Cache::get(self::key($vehiculoId));
        if (! is_array($payload)) {
            return;
        }

        $payload['heartbeat_at'] = now()->toIso8601String();
        $payload = self::mergeProgress($payload, $progress);
        if (((int) ($payload['lenguas_alistadas'] ?? 0)) > 0 && empty($payload['activity_at'])) {
            $payload['activity_at'] = $payload['heartbeat_at'];
            $payload['activity_count'] = max(1, (int) ($payload['activity_count'] ?? 0));
        }
        self::putAndRemember($vehiculoId, $payload);
    }

    public static function activity(int $vehiculoId, array $progress = []): void
    {
        if ($vehiculoId <= 0) {
            return;
        }

        // Igual que heartbeat: solo actualiza sesiones abiertas por start() del checklist.
        $payload = Cache::get(self::key($vehiculoId));
        if (! is_array($payload)) {
            return;
        }

        $now = now()->toIso8601String();
        $payload['heartbeat_at'] = $now;
        $payload['activity_at'] = $now;
        $payload['activity_count'] = ((int) ($payload['activity_count'] ?? 0)) + 1;
        $payload = self::mergeProgress($payload, $progress);
        self::putAndRemember($vehiculoId, $payload);
    }

    public static function close(int $vehiculoId): void
    {
        if ($vehiculoId <= 0) {
            return;
        }

        Cache::forget(self::key($vehiculoId));
        $ids = Cache::get(self::REGISTRY_KEY, []);
        if (! is_array($ids) || $ids === []) {
            return;
        }

        $ids = array_values(array_filter(array_map(
            static fn ($v): int => (int) $v,
            $ids
        ), static fn (int $id): bool => $id > 0 && $id !== $vehiculoId));

        Cache::put(self::REGISTRY_KEY, $ids, now()->addHours(12));
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function active(): array
    {
        $ids = Cache::get(self::REGISTRY_KEY, []);
        if (! is_array($ids) || $ids === []) {
            return [];
        }

        $rows = [];
        $aliveIds = [];
        $nowTs = now()->getTimestamp();
        foreach ($ids as $raw) {
            $id = (int) $raw;
            if ($id <= 0) {
                continue;
            }
            $payload = Cache::get(self::key($id));
            if (! is_array($payload)) {
                continue;
            }

            if (self::isStale($payload, $nowTs)) {
                Cache::forget(self::key($id));
                continue;
            }

            $payload['vehiculo_id'] = $id;
            $payload['activity_count'] = (int) ($payload['activity_count'] ?? 0);
            $payload['lenguas_total'] = (int) ($payload['lenguas_total'] ?? 0);
            $payload['lenguas_alistadas'] = (int) ($payload['lenguas_alistadas'] ?? 0);
            $rows[] = $payload;
            $aliveIds[] = $id;
        }

        if ($aliveIds !== array_values(array_map(static fn ($v): int => (int) $v, $ids))) {
            Cache::put(self::REGISTRY_KEY, $aliveIds, now()->addHours(12));
        }

        usort($rows, static function (array $a, array $b): int {
            return strcmp((string) ($b['opened_at'] ?? ''), (string) ($a['opened_at'] ?? ''));
        });

        return $rows;
    }

    private static function key(int $vehiculoId): string
    {
        return 'despacho.alistamiento.vehiculo.'.$vehiculoId;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private static function isStale(array $payload, int $nowTs): bool
    {
        $hb = trim((string) ($payload['heartbeat_at'] ?? $payload['opened_at'] ?? ''));
        if ($hb === '') {
            return true;
        }

        try {
            $hbTs = \Carbon\Carbon::parse($hb)->getTimestamp();
        } catch (\Throwable) {
            return true;
        }

        return ($nowTs - $hbTs) > self::STALE_SECONDS;
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<string, mixed>  $progress
     * @return array<string, mixed>
     */
    private static function mergeProgress(array $payload, array $progress): array
    {
        if (array_key_exists('lenguas_total', $progress)) {
            $payload['lenguas_total'] = max(0, (int) $progress['lenguas_total']);
        }
        if (array_key_exists('lenguas_alistadas', $progress)) {
            $payload['lenguas_alistadas'] = max(0, (int) $progress['lenguas_alistadas']);
        }

        return $payload;
    }

    private static function putAndRemember(int $vehiculoId, array $payload): void
    {
        Cache::put(self::key($vehiculoId), $payload, now()->addMinutes(self::TTL_MINUTES));

        $ids = Cache::get(self::REGISTRY_KEY, []);
        if (! is_array($ids)) {
            $ids = [];
        }

        $intIds = array_values(array_unique(array_filter(array_map(
            static fn ($v): int => (int) $v,
            $ids
        ), static fn (int $v): bool => $v > 0)));

        if (! in_array($vehiculoId, $intIds, true)) {
            $intIds[] = $vehiculoId;
        }

        Cache::put(self::REGISTRY_KEY, $intIds, now()->addHours(12));
    }

    private static function take(array $meta, string $key, string $default): string
    {
        if (! array_key_exists($key, $meta)) {
            return $default;
        }
        $v = trim((string) $meta[$key]);

        return $v !== '' ? $v : $default;
    }

    private static function intFrom(array $meta, string $key, int $default): int
    {
        if (! array_key_exists($key, $meta)) {
            return $default;
        }

        return max(0, (int) $meta[$key]);
    }
}
