<?php

use Deck\Deck\Recording\JobPayloadExtractor;
use Deck\Deck\Tests\Fixtures\ParameterizedTestJob;
use Deck\Deck\Tests\Fixtures\SuccessfulTestJob;
use Illuminate\Events\CallQueuedListener;

it('extracts constructor arguments from a job', function () {
    expect(JobPayloadExtractor::extract(new ParameterizedTestJob('invoice-42')))
        ->toBe(['value' => 'invoice-42']);
});

it('returns null for a job without constructor arguments', function () {
    expect(JobPayloadExtractor::extract(new SuccessfulTestJob))->toBeNull();
});

it('unwraps queued event listener data', function () {
    $listener = new CallQueuedListener('App\\Listeners\\Foo', 'handle', ['order-id', 7]);

    expect(JobPayloadExtractor::extract($listener))->toBe([0 => 'order-id', 1 => 7]);
});

it('drops the payload to a marker when it exceeds the byte limit', function () {
    config()->set('deck.payload.max_bytes', 32);

    $result = JobPayloadExtractor::extract(new ParameterizedTestJob(str_repeat('x', 500)));

    expect($result)->toHaveKey('_deck')
        ->and($result['value'] ?? null)->toBeNull();
});

it('collapses nesting deeper than the configured maximum', function () {
    config()->set('deck.payload.max_depth', 2);

    $command = new class(['a' => ['b' => ['c' => 'deep']]])
    {
        public function __construct(public array $data) {}
    };

    expect(JobPayloadExtractor::extract($command)['data']['a'])->toBe('[max depth]');
});

it('normalises objects to json-safe values', function () {
    $stringable = new class
    {
        public function __toString(): string
        {
            return 'stringable-value';
        }
    };

    $command = new class($stringable, new stdClass)
    {
        public function __construct(public mixed $a, public mixed $b) {}
    };

    $result = JobPayloadExtractor::extract($command);

    expect($result['a'])->toBe('stringable-value')
        ->and($result['b'])->toStartWith('[object ');
});
