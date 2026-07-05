<?php

namespace Deck\Deck\Recording;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Events\CallQueuedListener;

/**
 * Extracts the constructor arguments (payload) of a queued command into a
 * JSON-safe, size-bounded array for transmission to Deck Cloud.
 *
 * Values are captured verbatim — redaction of sensitive keys happens Cloud-side.
 * The output is bounded in depth, breadth and encoded size so it can never
 * exceed the ingest API's payload limits (which would otherwise reject the whole
 * event and lose the execution record).
 */
class JobPayloadExtractor
{
    /** Replaces the whole payload when its encoded size exceeds the limit. */
    private const OVERSIZED_MARKER = ['_deck' => 'payload omitted: exceeded size limit'];

    /** Replaces a nested value once the depth limit is reached. */
    private const DEPTH_MARKER = '[max depth]';

    /**
     * @return array<array-key, mixed>|null
     */
    public static function extract(object $command): ?array
    {
        $arguments = self::argumentsOf($command);

        if ($arguments === []) {
            return null;
        }

        return self::isWithinSizeLimit($arguments) ? $arguments : self::OVERSIZED_MARKER;
    }

    /**
     * Queued event listeners carry their arguments in `data`; every other
     * command exposes them as constructor-assigned properties.
     *
     * @return array<array-key, mixed>
     */
    private static function argumentsOf(object $command): array
    {
        if ($command instanceof CallQueuedListener) {
            return self::normalizeArray($command->data, 1);
        }

        return self::constructorArguments($command);
    }

    /**
     * @return array<string, mixed>
     */
    private static function constructorArguments(object $command): array
    {
        $reflection = new \ReflectionClass($command);
        $constructor = $reflection->getConstructor();

        if ($constructor === null) {
            return [];
        }

        $arguments = [];

        foreach ($constructor->getParameters() as $parameter) {
            $name = $parameter->getName();

            if (! $reflection->hasProperty($name)) {
                continue;
            }

            $property = $reflection->getProperty($name);

            if (! $property->isInitialized($command)) {
                continue;
            }

            $arguments[$name] = self::toJsonSafe($property->getValue($command), 1);
        }

        return $arguments;
    }

    private static function toJsonSafe(mixed $value, int $depth): mixed
    {
        if ($value === null || is_scalar($value)) {
            return $value;
        }

        if ($depth >= self::maxDepth()) {
            return self::DEPTH_MARKER;
        }

        if (is_array($value)) {
            return self::normalizeArray($value, $depth);
        }

        return self::normalizeObject($value);
    }

    private static function normalizeObject(object $value): mixed
    {
        return match (true) {
            $value instanceof \BackedEnum => $value->value,
            $value instanceof \UnitEnum => $value->name,
            $value instanceof Model => ['_model' => $value::class, 'id' => $value->getKey()],
            $value instanceof \DateTimeInterface => $value->format(\DateTimeInterface::ATOM),
            $value instanceof \Stringable || method_exists($value, '__toString') => (string) $value,
            default => '[object '.$value::class.']',
        };
    }

    /**
     * @param  array<array-key, mixed>  $value
     * @return array<array-key, mixed>
     */
    private static function normalizeArray(array $value, int $depth): array
    {
        $maxItems = self::maxItems();
        $result = [];

        foreach ($value as $key => $entry) {
            if (count($result) >= $maxItems) {
                $result['_deck'] = "truncated: exceeded {$maxItems} items";

                break;
            }

            $result[$key] = self::toJsonSafe($entry, $depth + 1);
        }

        return $result;
    }

    private static function isWithinSizeLimit(array $arguments): bool
    {
        $encoded = json_encode($arguments);

        return $encoded !== false && strlen($encoded) <= self::maxBytes();
    }

    private static function maxBytes(): int
    {
        return max(0, (int) config('deck.payload.max_bytes', 16_384));
    }

    private static function maxDepth(): int
    {
        return max(1, (int) config('deck.payload.max_depth', 8));
    }

    private static function maxItems(): int
    {
        return max(1, (int) config('deck.payload.max_items', 100));
    }
}
