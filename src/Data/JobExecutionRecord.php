<?php

namespace Deck\Deck\Data;

use Deck\Deck\Enums\JobExecutionStatus;
use Deck\Deck\Recording\QueuedJobMetadata;
use Illuminate\Support\Carbon;

readonly class JobExecutionRecord
{
    /**
     * @param  list<string>|null  $tags
     * @param  array<string, mixed>|null  $context
     * @param  array<string, mixed>|null  $payload
     */
    public function __construct(
        public QueuedJobMetadata $metadata,
        public string $project,
        public string $environment,
        public JobExecutionStatus $status,
        public Carbon $startedAt,
        public ?Carbon $finishedAt = null,
        public ?int $durationMs = null,
        public ?int $waitMs = null,
        public ?string $exceptionClass = null,
        public ?string $exceptionMessage = null,
        public ?string $exceptionTrace = null,
        public ?array $tags = null,
        public ?array $context = null,
        public ?array $payload = null,
        public ?ObservabilitySnapshot $observability = null,
    ) {}
}
