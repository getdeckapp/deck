<?php

namespace Deck\Deck\Recorders;

use Deck\Core\Contracts\JobExecutionRecorder;
use Deck\Core\Data\JobExecutionRecord;
use Deck\Core\Data\ObservabilitySnapshot;
use Deck\Core\Enums\JobExecutionStatus;
use Deck\Core\Events\JobExecutionRecorded;
use Deck\Core\Support\DeckResilience;
use Deck\Deck\Models\JobClassStat;
use Deck\Deck\Models\JobExecution;

class DatabaseJobExecutionRecorder implements JobExecutionRecorder
{
    /**
     * Sink entrypoint: persist a recorded transition to the local database.
     */
    public function handle(JobExecutionRecorded $event): void
    {
        $this->record($event->record);
    }

    public function record(JobExecutionRecord $record): void
    {
        DeckResilience::runSilentlyVoid(function () use ($record): void {
            $metadata = $record->metadata;

            JobExecution::query()->updateOrCreate(
                [
                    'uuid' => $metadata->uuid,
                    'attempt' => $metadata->attempt,
                ],
                $this->executionAttributes($record),
            );

            $this->updateClassStats($record);
        });
    }

    /**
     * @return array<string, mixed>
     */
    private function executionAttributes(JobExecutionRecord $record): array
    {
        $metadata = $record->metadata;
        $observability = $record->observability ?? $metadata->observability;

        $shared = [
            'project' => $record->project,
            'environment' => $record->environment,
            'job_class' => $metadata->jobClass,
            'connection' => $metadata->connection,
            'queue' => $metadata->queue,
            'status' => $record->status,
            'tags' => $record->tags ?? $metadata->tags,
            'started_at' => $record->startedAt,
            'created_at' => $record->startedAt,
            ...$this->observabilityAttributes($observability, $record->waitMs),
        ];

        return match ($record->status) {
            JobExecutionStatus::Running => $shared + [
                'finished_at' => null,
                'duration_ms' => null,
            ],
            JobExecutionStatus::Blocked => $shared + [
                'finished_at' => $record->finishedAt,
                'duration_ms' => $record->durationMs ?? 0,
            ],
            JobExecutionStatus::Failed => $shared + [
                'finished_at' => $record->finishedAt,
                'duration_ms' => $record->durationMs,
                'exception_class' => $record->exceptionClass,
                'exception_message' => $record->exceptionMessage,
                'exception_trace' => $record->exceptionTrace,
                'context' => $record->context,
            ],
            default => $shared + [
                'finished_at' => $record->finishedAt,
                'duration_ms' => $record->durationMs,
                'exception_class' => null,
                'exception_message' => null,
                'exception_trace' => null,
                'context' => $record->context,
            ],
        };
    }

    /**
     * @return array<string, mixed>
     */
    private function observabilityAttributes(?ObservabilitySnapshot $observability, ?int $waitMs): array
    {
        if ($observability === null && $waitMs === null) {
            return [];
        }

        return array_filter([
            'dispatched_at' => $observability?->dispatchedAt,
            'wait_ms' => $waitMs,
            'dispatch_group_id' => $observability?->dispatchGroupId,
            'dispatch_group_source' => $observability?->dispatchGroupSource?->value,
            'batch_id' => $observability?->batchId,
            'parent_job_uuid' => $observability?->parentJobUuid,
            'parent_job_class' => $observability?->parentJobClass,
            'dispatch_origin' => $observability?->dispatchOrigin,
        ], fn (mixed $value): bool => $value !== null);
    }

    private function updateClassStats(JobExecutionRecord $record): void
    {
        $metadata = $record->metadata;

        $keys = [
            'project' => $record->project,
            'environment' => $record->environment,
            'job_class' => $metadata->jobClass,
        ];

        $attributes = match ($record->status) {
            JobExecutionStatus::Running => [
                'last_started_at' => $record->startedAt,
                'last_status' => $record->status,
                'last_uuid' => $metadata->uuid,
            ],
            default => [
                'last_started_at' => $record->startedAt,
                'last_finished_at' => $record->finishedAt,
                'last_status' => $record->status,
                'last_duration_ms' => $record->durationMs,
                'last_uuid' => $metadata->uuid,
            ],
        };

        JobClassStat::query()->updateOrCreate($keys, $attributes);

        match ($record->status) {
            JobExecutionStatus::Completed => JobClassStat::query()->where($keys)->increment('success_count'),
            JobExecutionStatus::Failed => JobClassStat::query()->where($keys)->increment('failure_count'),
            default => null,
        };
    }
}
