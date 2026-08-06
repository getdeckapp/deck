<?php

use Deck\Core\Cancellation\JobCancellation as CoreJobCancellation;
use Deck\Core\Contracts\ExposesDeckContext as CoreExposesDeckContext;
use Deck\Core\Dispatch\DispatchGroup;
use Deck\Core\Enums\DispatchGroupSource;
use Deck\Core\Enums\JobExecutionStatus as CoreJobExecutionStatus;
use Deck\Core\Http\Middleware\AssignDispatchGroup;
use Deck\Core\Middleware\Blockable;
use Deck\Core\Middleware\Cancellable as CoreCancellable;
use Deck\Core\Recording\JobProgress;
use Deck\Deck\Contracts\ExposesDeckContext;

/**
 * The kernel moved to Deck\Core\ in the three-package split. These legacy
 * Deck\Deck\ names must keep resolving so existing apps upgrade without edits.
 */
it('aliases the moved kernel classes to their Deck\\Core\\ equivalents', function (string $legacy, string $canonical): void {
    expect(class_exists($legacy) || interface_exists($legacy) || enum_exists($legacy))->toBeTrue();

    // The legacy name resolves to the canonical Deck\Core\ class it aliases.
    expect((new ReflectionClass($legacy))->getName())->toBe($canonical);
})->with([
    ['Deck\\Deck\\Middleware\\Cancellable', CoreCancellable::class],
    ['Deck\\Deck\\Middleware\\Blockable', Blockable::class],
    ['Deck\\Deck\\Cancellation\\JobCancellation', CoreJobCancellation::class],
    ['Deck\\Deck\\Recording\\JobProgress', JobProgress::class],
    ['Deck\\Deck\\Dispatch\\DispatchGroup', DispatchGroup::class],
    ['Deck\\Deck\\Http\\Middleware\\AssignDispatchGroup', AssignDispatchGroup::class],
    ['Deck\\Deck\\Contracts\\ExposesDeckContext', CoreExposesDeckContext::class],
    ['Deck\\Deck\\Enums\\JobExecutionStatus', CoreJobExecutionStatus::class],
    ['Deck\\Deck\\Enums\\DispatchGroupSource', DispatchGroupSource::class],
]);

it('treats the legacy enum alias as the same backing case', function (): void {
    $legacy = constant('Deck\\Deck\\Enums\\JobExecutionStatus::Failed');

    expect($legacy)->toBe(CoreJobExecutionStatus::Failed);
});

it('lets a job implement the legacy context contract and satisfy the core one', function (): void {
    $job = new class implements ExposesDeckContext
    {
        public function deckContext(): array
        {
            return ['tenant' => 'acme'];
        }
    };

    expect($job)->toBeInstanceOf(CoreExposesDeckContext::class);
});
