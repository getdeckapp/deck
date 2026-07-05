<?php

use Deck\Deck\Cloud\Events\CloudEventBuffer;
use Deck\Deck\Contracts\JobExecutionRecorder;
use Deck\Deck\Recorders\DispatchingJobExecutionRecorder;
use Deck\Deck\Recorders\HttpJobExecutionRecorder;
use Deck\Deck\Tests\Fixtures\ParameterizedTestJob;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    enableDeckCloudForTests();
    config()->set('deck.cloud.events.enabled', true);
    config()->set('deck.cloud.events.batch_size', 1);

    app()->forgetInstance(JobExecutionRecorder::class);
    app()->forgetInstance(DispatchingJobExecutionRecorder::class);
    app()->forgetInstance(HttpJobExecutionRecorder::class);
    app()->forgetInstance(CloudEventBuffer::class);

    Http::fake([
        'https://cloud.deck.test/api/v1/ingest/events' => Http::response(['accepted' => 1, 'duplicates' => 0], 202),
    ]);
});

it('sends the captured payload to cloud when enabled', function () {
    config()->set('deck.payload.enabled', true);

    ParameterizedTestJob::dispatch('invoice-42');

    Http::assertSent(function ($request) {
        foreach ($request->data()['events'] ?? [] as $event) {
            if (($event['payload']['value'] ?? null) === 'invoice-42') {
                return true;
            }
        }

        return false;
    });
});

it('does not send a payload when capture is disabled', function () {
    config()->set('deck.payload.enabled', false);

    ParameterizedTestJob::dispatch('invoice-42');

    Http::assertSent(function ($request) {
        foreach ($request->data()['events'] ?? [] as $event) {
            expect($event)->not->toHaveKey('payload');
        }

        return true;
    });
});
