<?php

declare(strict_types=1);

use TiborSrc\GrokSdkLaravel\Facades\Grok as GrokFacade;
use TiborSrc\GrokSdkPhp\Grok;
use TiborSrc\GrokSdkPhp\Http\HttpRequest;
use TiborSrc\GrokSdkPhp\Http\HttpResponse;
use TiborSrc\GrokSdkPhp\RealtimeConnection;

beforeEach(function () {
    MockRealtimeWebSocket::reset();
});

afterEach(function () {
    MockRealtimeWebSocket::reset();
});

it('requires grok-sdk-php 0.2.15', function () {
    $composer = json_decode((string) file_get_contents(dirname(__DIR__).'/composer.json'), true, 512, JSON_THROW_ON_ERROR);

    expect($composer['require']['tibor-src/grok-sdk-php'])->toBe('^0.2.15')
        ->and(version_compare(\TiborSrc\GrokSdkPhp\SDK_VERSION, '0.2.15', '>='))->toBeTrue()
        ->and(version_compare(\TiborSrc\GrokSdkPhp\SDK_VERSION, '0.3.0', '<'))->toBeTrue()
        ->and(\TiborSrc\GrokSdkPhp\SDK_VERSION)->toBe('0.2.15')
        ->and(\TiborSrc\GrokSdkPhp\SDK_USER_AGENT)->toBe('grok-sdk/0.2.15 (php)');
});

it('sends the 0.2.15 sdk headers from the resolved Grok client', function () {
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
        ->and($request->headers->get('user-agent'))->toBe('grok-sdk/0.2.15 (php)')
        ->and($request->headers->get('xai-sdk-version'))->toBe('php/0.2.15');
});

it('keeps a configured user agent and still stamps the 0.2.15 php sdk version', function () {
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
        ->and($request->headers->get('xai-sdk-version'))->toBe('php/0.2.15');
});

it('sends ptime_ms on audio/opus output through the laravel Grok facade', function () {
    $client = GrokFacade::getFacadeRoot();
    assert($client instanceof Grok);

    $connection = $client->voice->realtime->connect([
        'model' => 'grok-voice-latest',
        'WebSocket' => MockRealtimeWebSocket::class,
    ]);

    expect($connection)->toBeInstanceOf(RealtimeConnection::class);

    foreach ([10, 20] as $ptimeMs) {
        $connection->send([
            'type' => 'session.update',
            'session' => [
                'audio' => [
                    'output' => [
                        'format' => ['type' => 'audio/opus', 'ptime_ms' => $ptimeMs],
                        'transport' => 'binary',
                    ],
                ],
            ],
        ]);
    }

    $ws = MockRealtimeWebSocket::$instances[0] ?? null;
    assert($ws instanceof MockRealtimeWebSocket);

    expect($ws->init['headers']['user-agent'])->toBe('grok-sdk/0.2.15 (php)')
        ->and($ws->init['headers']['xai-sdk-version'])->toBe('php/0.2.15')
        ->and(json_decode($ws->sent[0], true, 512, JSON_THROW_ON_ERROR)['session']['audio']['output']['format']['ptime_ms'])->toBe(10)
        ->and(json_decode($ws->sent[1], true, 512, JSON_THROW_ON_ERROR)['session']['audio']['output']['format']['ptime_ms'])->toBe(20);

    $connection->close();
    $connection->waitClosed();
});

it('keeps newer facade realtime listeners when an unsubscribe function is called again', function () {
    $client = GrokFacade::getFacadeRoot();
    assert($client instanceof Grok);

    $connection = $client->voice->realtime->connect([
        'model' => 'grok-voice-latest',
        'WebSocket' => MockRealtimeWebSocket::class,
    ]);

    $ws = MockRealtimeWebSocket::$instances[0] ?? null;
    assert($ws instanceof MockRealtimeWebSocket);

    $seen = [];
    $offFirst = $connection->on('input_audio_buffer.cleared', function () use (&$seen): void {
        $seen[] = 'first';
    });
    ($offFirst)();
    $connection->on('input_audio_buffer.cleared', function () use (&$seen): void {
        $seen[] = 'second';
    });
    $connection->on('input_audio_buffer.cleared', function () use (&$seen): void {
        $seen[] = 'third';
    });
    ($offFirst)();

    $ws->emitJson(['type' => 'input_audio_buffer.cleared', 'event_id' => 'e1']);
    expect($seen)->toBe(['second', 'third']);

    $audioSeen = [];
    $offAudioFirst = $connection->onAudio(function () use (&$audioSeen): void {
        $audioSeen[] = 'first';
    });
    ($offAudioFirst)();
    $connection->onAudio(function () use (&$audioSeen): void {
        $audioSeen[] = 'second';
    });
    $connection->onAudio(function () use (&$audioSeen): void {
        $audioSeen[] = 'third';
    });
    ($offAudioFirst)();

    $ws->emitMessage("\x01");
    expect($audioSeen)->toBe(['second', 'third']);

    $connection->close();
    $connection->waitClosed();
});
