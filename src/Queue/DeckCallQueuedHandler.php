<?php

namespace Deck\Deck\Queue;

use Deck\Deck\Core\DeckResilience;
use Deck\Deck\Dispatch\DispatchLineage;
use Deck\Deck\Middleware\Blockable;
use Deck\Deck\Recording\CapturedJobPayload;
use Deck\Deck\Recording\JobPayloadExtractor;
use Exception;
use Illuminate\Contracts\Queue\Job;
use Illuminate\Contracts\Queue\ShouldBeUniqueUntilProcessing;
use Illuminate\Events\CallQueuedListener;
use Illuminate\Pipeline\Pipeline;
use Illuminate\Queue\CallQueuedHandler;

class DeckCallQueuedHandler extends CallQueuedHandler
{
    /**
     * @param  mixed  $command
     * @return mixed
     */
    protected function dispatchThroughMiddleware(Job $job, $command)
    {
        return DispatchLineage::scopeFromJob($job, function () use ($job, $command) {
            if ($command instanceof \__PHP_Incomplete_Class) {
                throw new Exception('Job is incomplete class: '.json_encode($command));
            }

            $this->captureJobPayload($job, $command);

            $middleware = array_merge(
                [new Blockable],
                method_exists($command, 'middleware') ? $command->middleware() : [],
                $command->middleware ?? [],
            );

            $lockReleased = false;

            return (new Pipeline($this->container))->send($command)
                ->through($middleware)
                ->finally(function ($command) use (&$lockReleased, $job) {
                    $queueJob = (is_object($command) && isset($command->job)) ? $command->job : $job;

                    if (! $lockReleased
                        && $this->commandShouldBeUniqueUntilProcessing($command)
                        && $queueJob instanceof Job
                        && ! $queueJob->isReleased()
                        && $queueJob->attempts() <= 1) {
                        $this->ensureUniqueJobLockIsReleased($command);
                    }
                })
                ->then(function ($command) use ($job, &$lockReleased) {
                    if ($this->commandShouldBeUniqueUntilProcessing($command) && $job->attempts() <= 1) {
                        $this->ensureUniqueJobLockIsReleased($command);

                        $lockReleased = true;
                    }

                    return $this->dispatcher->dispatchNow(
                        $command, $this->resolveHandler($job, $command)
                    );
                });
        });
    }

    /**
     * Extract and stash the command's payload so the terminal lifecycle recorder
     * — which only sees the queue job, not the live command — can attach it.
     * Opt-in via deck.payload.enabled; never allowed to disrupt job execution.
     */
    private function captureJobPayload(Job $job, mixed $command): void
    {
        if (! config('deck.payload.enabled', false) || ! is_object($command)) {
            return;
        }

        DeckResilience::runSilentlyVoid(function () use ($job, $command): void {
            $payload = JobPayloadExtractor::extract($command);

            if ($payload === null) {
                return;
            }

            CapturedJobPayload::remember($job->uuid(), $job->attempts(), $payload);
        });
    }

    /**
     * Defined on Deck so unique-until-processing jobs work when the app's
     * CallQueuedHandler predates this helper (older Laravel 11 releases).
     *
     * For queued event listeners we inspect the wrapped listener class string
     * rather than calling CallQueuedListener::shouldBeUniqueUntilProcessing(),
     * which only exists on newer framework releases.
     */
    protected function commandShouldBeUniqueUntilProcessing(mixed $command): bool
    {
        if (! interface_exists(ShouldBeUniqueUntilProcessing::class)) {
            return false;
        }

        return $command instanceof ShouldBeUniqueUntilProcessing
            || ($command instanceof CallQueuedListener && is_a($command->class, ShouldBeUniqueUntilProcessing::class, true));
    }
}
