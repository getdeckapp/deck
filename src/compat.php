<?php

use Deck\Core\Cancellation\JobCancellation;
use Deck\Core\Contracts\ExposesDeckContext;
use Deck\Core\Dispatch\DispatchGroup;
use Deck\Core\Enums\DispatchGroupSource;
use Deck\Core\Enums\JobExecutionStatus;
use Deck\Core\Http\Middleware\AssignDispatchGroup;
use Deck\Core\Middleware\Blockable;
use Deck\Core\Middleware\Cancellable;
use Deck\Core\Recording\JobProgress;

/*
|--------------------------------------------------------------------------
| Backward-compatibility aliases
|--------------------------------------------------------------------------
|
| The queue-instrumentation kernel moved from `Deck\Deck\` to the deck/core
| package (`Deck\Core\`) when Deck was split into three packages. These aliases
| keep the app-facing kernel classes reachable under their old `Deck\Deck\`
| names so existing apps upgrade without editing imports — the documented job
| middleware, cooperative cancellation, progress, dispatch groups, and the
| context contract in particular.
|
| Loaded eagerly via composer `autoload.files`, so the aliases exist before any
| application class is autoloaded (including job classes that `implements` the
| context contract), and regardless of classmap optimization.
|
| New code should use the canonical `Deck\Core\` names; these aliases are a
| compatibility shim, not the public API.
|
*/

$deckCompatAliases = [
    Cancellable::class => 'Deck\\Deck\\Middleware\\Cancellable',
    Blockable::class => 'Deck\\Deck\\Middleware\\Blockable',
    JobCancellation::class => 'Deck\\Deck\\Cancellation\\JobCancellation',
    JobProgress::class => 'Deck\\Deck\\Recording\\JobProgress',
    DispatchGroup::class => 'Deck\\Deck\\Dispatch\\DispatchGroup',
    AssignDispatchGroup::class => 'Deck\\Deck\\Http\\Middleware\\AssignDispatchGroup',
    ExposesDeckContext::class => 'Deck\\Deck\\Contracts\\ExposesDeckContext',
    JobExecutionStatus::class => 'Deck\\Deck\\Enums\\JobExecutionStatus',
    DispatchGroupSource::class => 'Deck\\Deck\\Enums\\DispatchGroupSource',
];

foreach ($deckCompatAliases as $canonical => $legacy) {
    if (! class_exists($legacy, false) && ! interface_exists($legacy, false) && ! enum_exists($legacy, false)) {
        class_alias($canonical, $legacy);
    }
}

unset($deckCompatAliases, $canonical, $legacy);
