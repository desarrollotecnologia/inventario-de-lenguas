<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;

final class DespachoAlistamientoEstado
{
    private const TTL_MINUTES = 30;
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
        $payload['status'] = 'alistando';

        self::putAndRemember($vehiculoId, $payload);
    }

    public static function heartbeat(int $vehiculoId): void
    {
        if ($vehiculoId <= 0) {
            return;
        }

        $payload = Cache::get(self::key($vehiculoId));
        if (! is_array($payload)) {
            return;
        }

        $payload['heartbeat_at'] = now()->toIso8601String();
        self::putAndRemember($vehiculoId, $payload);
    }

    public static function activity(int $vehiculoId): void
    {
        if ($vehiculoId <= 0) {
            return;
        }

        $payload = Cache::get(self::key($vehiculoId));
        if (! is_array($payload)) {
            return;
        }

        $now = now()->toIso8601String();
        $payload['heartbeat_at'] = $now;
        $payload['activity_at'] = $now;
        $payload['activity_count'] = ((int) ($payload['activity_count'] ?? 0)) + 1;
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
        foreach ($ids as $raw) {
            $id = (int) $raw;
            if ($id <= 0) {
                continue;
            }
            $payload = Cache::get(self::key($id));
            if (! is_array($payload)) {
                continue;
            }

            $payload['vehiculo_id'] = $id;
            $payload['activity_count'] = (int) ($payload['activity_count'] ?? 0);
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
}

