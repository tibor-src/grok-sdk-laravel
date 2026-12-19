<?php

declare(strict_types=1);

use TiborSrc\GrokSdkLaravel\Facades\Grok as GrokFacade;
use TiborSrc\GrokSdkPhp\Grok;
use TiborSrc\GrokSdkPhp\Http\HttpRequest;
use TiborSrc\GrokSdkPhp\Http\HttpResponse;
use TiborSrc\GrokSdkPhp\RealtimeConnection;

use function TiborSrc\GrokSdkPhp\isKnownRealtimeServerEventType;

beforeEach(function () {
    MockRealtimeWebSocket::reset();
});

afterEach(function () {
    MockRealtimeWebSocket::reset();
});

it('loads grok-sdk-php 0.2.16', function () {
    expect(version_compare(\TiborSrc\GrokSdkPhp\SDK_VERSION, '0.2.16', '>='))->toBeTrue()
        ->and(version_compare(\TiborSrc\GrokSdkPhp\SDK_VERSION, '0.3.0', '<'))->toBeTrue()
        ->and(\TiborSrc\GrokSdkPhp\SDK_USER_AGENT)->toBe('grok-sdk/'.\TiborSrc\GrokSdkPhp\SDK_VERSION.' (php)');
});

it('sends the 0.2.16 sdk headers from the resolved Grok client', function () {
    /** @var list<HttpRequest> $requests */
    $requests = [];

    config(['grok.fetch' => function (HttpRequest $request) use (&$requests): HttpResponse {
        $requests[] = $request;

        return jsonResponse(completedResponse());
    }]);

    $this->app->make(Grok::class)->responses->create([
        'model' => 'grok-4.7',
        'input' => 'hi',
        'stream' => false,
    ]);

    $request = $requests[0] ?? null;
    assert($request instanceof HttpRequest);

    expect($requests)->toHaveCount(1)
        ->and($request->headers->get('user-agent'))->toBe(\TiborSrc\GrokSdkPhp\SDK_USER_AGENT)
        ->and($request->headers->get('xai-sdk-version'))->toBe('php/'.\TiborSrc\GrokSdkPhp\SDK_VERSION);
});

it('keeps a configured user agent and still stamps the 0.2.16 php sdk version', function () {
    /** @var list<HttpRequest> $requests */
    $requests = [];

    config([
        'grok.default_headers' => [
            'user-agent' => 'curl/8',
            'xai-sdk-version' => 'python/9.9.9',
        ],
        'grok.fetch' => function (HttpRequest $request) use (&$requests): HttpResponse {
            $requests[] = $request;

            return jsonResponse(completedResponse());
        },
    ]);

    $this->app->make(Grok::class)->responses->create([
        'model' => 'grok-4.7',
        'input' => 'hi',
        'stream' => false,
    ]);

    $request = $requests[0] ?? null;
    assert($request instanceof HttpRequest);

    expect($requests)->toHaveCount(1)
        ->and($request->headers->get('user-agent'))->toBe('curl/8')
        ->and($request->headers->get('xai-sdk-version'))->toBe('php/'.\TiborSrc\GrokSdkPhp\SDK_VERSION);
});

it('delivers SIP output_audio_buffer events through the laravel Grok facade', function () {
    expect(isKnownRealtimeServerEventType('output_audio_buffer.started'))->toBeTrue()
        ->and(isKnownRealtimeServerEventType('output_audio_buffer.stopped'))->toBeTrue()
        ->and(isKnownRealtimeServerEventType('output_audio_buffer.cleared'))->toBeTrue()
        ->and(\TiborSrc\GrokSdkPhp\KNOWN_REALTIME_SERVER_EVENT_TYPES)->toContain('output_audio_buffer.started')
        ->and(\TiborSrc\GrokSdkPhp\KNOWN_REALTIME_SERVER_EVENT_TYPES)->toContain('output_audio_buffer.stopped')
        ->and(\TiborSrc\GrokSdkPhp\KNOWN_REALTIME_SERVER_EVENT_TYPES)->toContain('output_audio_buffer.cleared');

    $client = GrokFacade::getFacadeRoot();
    assert($client instanceof Grok);

    $connection = $client->voice->realtime->connect([
        'model' => 'grok-voice-latest',
        'call_id' => 'call_123',
        'WebSocket' => MockRealtimeWebSocket::class,
    ]);

    expect($connection)->toBeInstanceOf(RealtimeConnection::class);

    $ws = MockRealtimeWebSocket::$instances[0] ?? null;
    assert($ws instanceof MockRealtimeWebSocket);

    $started = [];
    $stopped = [];
    $cleared = [];
    $allTypes = [];

    $offStarted = $connection->on('output_audio_buffer.started', function (array $event) use (&$started): void {
        $started[] = ['event_id' => $event['event_id'] ?? null, 'response_id' => $event['response_id']];
    });
    $offStopped = $connection->on('output_audio_buffer.stopped', function (array $event) use (&$stopped): void {
        $stopped[] = ['event_id' => $event['event_id'] ?? null, 'response_id' => $event['response_id']];
    });
    $offCleared = $connection->on('output_audio_buffer.cleared', function (array $event) use (&$cleared): void {
        $cleared[] = ['event_id' => $event['event_id'] ?? null, 'response_id' => $event['response_id']];
    });
    $offAll = $connection->on('*', function (array $event) use (&$allTypes): void {
        $allTypes[] = $event['type'];
    });

    $ws->emitJson([
        'event_id' => 'event_buf01',
        'type' => 'output_audio_buffer.started',
        'response_id' => 'resp_001',
    ]);
    $ws->emitJson([
        'event_id' => 'event_buf02',
        'type' => 'output_audio_buffer.stopped',
        'response_id' => 'resp_001',
    ]);
    $ws->emitJson([
        'type' => 'output_audio_buffer.cleared',
        'response_id' => 'resp_002',
    ]);

    ($offStarted)();
    ($offStopped)();
    ($offCleared)();
    ($offAll)();

    $ws->emitJson([
        'event_id' => 'event_buf04',
        'type' => 'output_audio_buffer.started',
        'response_id' => 'resp_003',
    ]);
    $ws->close(1000, 'done');

    $iterated = [];
    foreach ($connection as $event) {
        $iterated[] = $event;
    }

    expect($started)->toBe([['event_id' => 'event_buf01', 'response_id' => 'resp_001']])
        ->and($stopped)->toBe([['event_id' => 'event_buf02', 'response_id' => 'resp_001']])
        ->and($cleared)->toBe([['event_id' => null, 'response_id' => 'resp_002']])
        ->and($allTypes)->toBe([
            'output_audio_buffer.started',
            'output_audio_buffer.stopped',
            'output_audio_buffer.cleared',
        ])
        ->and($iterated)->toBe([
            [
                'event_id' => 'event_buf01',
                'type' => 'output_audio_buffer.started',
                'response_id' => 'resp_001',
            ],
            [
                'event_id' => 'event_buf02',
                'type' => 'output_audio_buffer.stopped',
                'response_id' => 'resp_001',
            ],
            [
                'type' => 'output_audio_buffer.cleared',
                'response_id' => 'resp_002',
            ],
            [
                'event_id' => 'event_buf04',
                'type' => 'output_audio_buffer.started',
                'response_id' => 'resp_003',
            ],
        ])
        ->and($ws->init['headers']['user-agent'])->toBe(\TiborSrc\GrokSdkPhp\SDK_USER_AGENT)
        ->and($ws->init['headers']['xai-sdk-version'])->toBe('php/'.\TiborSrc\GrokSdkPhp\SDK_VERSION);
});

it('returns compaction items with type compaction through the laravel Grok facade', function () {
    $compactionItem = [
        'type' => 'compaction',
        'id' => 'cmp_1',
        'encrypted_content' => 'enc_1',
    ];
    $compactBody = [
        'id' => 'cmp_resp_1',
        'output' => [$compactionItem],
        'usage' => [
            'input_tokens' => 10,
            'output_tokens' => 2,
            'total_tokens' => 12,
            'dropped_message_count' => 4,
        ],
    ];

    /** @var list<HttpRequest> $requests */
    $requests = [];
    $n = 0;

    config(['grok.fetch' => function (HttpRequest $request) use (&$requests, &$n, $compactBody): HttpResponse {
        $requests[] = $request;
        $n++;

        if ($n === 1) {
            return jsonResponse($compactBody);
        }

        return jsonResponse(completedResponse());
    }]);

    $client = GrokFacade::getFacadeRoot();
    assert($client instanceof Grok);

    $compacted = $client->responses->compact([
        'model' => 'grok-4.7',
        'input' => [
            ['role' => 'user', 'content' => 'Hello'],
        ],
    ]);

    expect($compacted->id)->toBe('cmp_resp_1')
        ->and($compacted->output)->toBe([$compactionItem])
        ->and($compacted->output[0]['type'])->toBe('compaction')
        ->and($requests[0]->url)->toContain('/responses/compact');

    $client->responses->create([
        'model' => 'grok-4.7',
        'input' => [
            ...$compacted->output,
            ['role' => 'user', 'content' => 'Spell my name backwards.'],
        ],
        'stream' => false,
    ]);

    expect($requests)->toHaveCount(2)
        ->and($requests[1]->json()['input'][0]['type'])->toBe('compaction')
        ->and($requests[1]->json()['input'][0]['encrypted_content'])->toBe('enc_1')
        ->and($requests[0]->headers->get('user-agent'))->toBe(\TiborSrc\GrokSdkPhp\SDK_USER_AGENT)
        ->and($requests[0]->headers->get('xai-sdk-version'))->toBe('php/'.\TiborSrc\GrokSdkPhp\SDK_VERSION);
});
