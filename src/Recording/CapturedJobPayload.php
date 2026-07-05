<?php

namespace Deck\Deck\Recording;

use Deck\Deck\Core\Concerns\RunsSilently;
use Illuminate\Contracts\Cache\Repository as CacheRepository;

/**
 * Holds a job's extracted payload between the queue handler (which has the live
 * command instance) and the terminal lifecycle recorder (which only sees the
 * queue job). Cache-backed and keyed per attempt, mirroring
 * {@see JobExecutionTiming}, so the producer never reads it back from a database.
 */
class CapturedJobPayload
{
    use RunsSilently;

    public static function cacheKey(string $uuid, int $attempt): string
    {
        return 'deck:payload:'.$uuid.':'.$attempt;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public static function remember(string $uuid, int $attempt, array $payload): void
    {
        self::runSilentlyVoid(function () use ($uuid, $attempt, $payload): void {
            self::cache()->put(
                self::cacheKey($uuid, $attempt),
                $payload,
                now()->addSeconds(self::ttlSeconds()),
            );
        });
    }

    /**
     * Retrieve and clear the captured payload for an attempt.
     *
     * @return array<string, mixed>|null
     */
    public static function pull(string $uuid, int $attempt): ?array
    {
        $value = self::runSilently(function () use ($uuid, $attempt): mixed {
            $cache = self::cache();
            $key = self::cacheKey($uuid, $attempt);
            $value = $cache->get($key);
            $cache->forget($key);

            return $value;
        });

        return is_array($value) ? $value : null;
    }

    public static function forget(string $uuid, int $attempt): void
    {
        self::runSilentlyVoid(
            fn (): mixed => self::cache()->forget(self::cacheKey($uuid, $attempt)),
        );
    }

    private static function ttlSeconds(): int
    {
        return max(1, (int) config('deck.timing_terminal_ttl_seconds', 300));
    }

    private static function cache(): CacheRepository
    {
        $store = config('deck.progress_cache_store')
            ?? config('deck.cancel_cache_store')
            ?? config('cache.default');

        return app('cache')->store($store);
    }
}
