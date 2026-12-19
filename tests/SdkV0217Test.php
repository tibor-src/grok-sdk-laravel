<?php

declare(strict_types=1);

use TiborSrc\GrokSdkLaravel\Facades\Grok as GrokFacade;
use TiborSrc\GrokSdkPhp\Grok;
use TiborSrc\GrokSdkPhp\Http\HttpRequest;
use TiborSrc\GrokSdkPhp\Http\HttpResponse;
use TiborSrc\GrokSdkPhp\RealtimeConnection;
use TiborSrc\GrokSdkPhp\Transport;

use function TiborSrc\GrokSdkPhp\buildRealtimeURL;

beforeEach(function () {
    MockRealtimeWebSocket::reset();
});

afterEach(function () {
    MockRealtimeWebSocket::reset();
});

it('requires grok-sdk-php 0.2.17', function () {
    $composer = json_decode((string) file_get_contents(dirname(__DIR__).'/composer.json'), true, 512, JSON_THROW_ON_ERROR);

    expect($composer['require']['tibor-src/grok-sdk-php'])->toBe('^0.2.17')
        ->and(version_compare(\TiborSrc\GrokSdkPhp\SDK_VERSION, '0.2.17', '>='))->toBeTrue()
        ->and(version_compare(\TiborSrc\GrokSdkPhp\SDK_VERSION, '0.3.0', '<'))->toBeTrue()
        ->and(\TiborSrc\GrokSdkPhp\SDK_VERSION)->toBe('0.2.17')
        ->and(\TiborSrc\GrokSdkPhp\SDK_USER_AGENT)->toBe('grok-sdk/0.2.17 (php)');
});

it('defaults the container client to https://api.grok.com/v1', function () {
    $client = $this->app->make(Grok::class);

    expect(Transport::DEFAULT_BASE_URL)->toBe('https://api.grok.com/v1')
        ->and($client->baseURL)->toBe('https://api.grok.com/v1')
        ->and(buildRealtimeURL($client->baseURL))->toBe('wss://api.grok.com/v1/realtime');
});

it('keeps an explicit https://api.x.ai/v1 base_url working', function () {
    config(['grok.base_url' => 'https://api.x.ai/v1']);

    $client = $this->app->make(Grok::class);

    expect($client->baseURL)->toBe('https://api.x.ai/v1')
        ->and(buildRealtimeURL($client->baseURL))->toBe('wss://api.x.ai/v1/realtime');
});

it('sends the 0.2.17 sdk headers from the resolved Grok client', function () {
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
        ->and($request->url)->toBe('https://api.grok.com/v1/responses')
        ->and($request->headers->get('user-agent'))->toBe('grok-sdk/0.2.17 (php)')
        ->and($request->headers->get('xai-sdk-version'))->toBe('php/0.2.17');
});

it('keeps a configured user agent and still stamps the 0.2.17 php sdk version', function () {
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
        ->and($request->headers->get('xai-sdk-version'))->toBe('php/0.2.17');
});

it('opens a default realtime websocket on wss://api.grok.com/v1/realtime', function () {
    $client = GrokFacade::getFacadeRoot();
    assert($client instanceof Grok);

    $connection = $client->voice->realtime->connect([
        'model' => 'grok-voice-latest',
        'call_id' => 'call_abc',
        'WebSocket' => MockRealtimeWebSocket::class,
    ]);

    expect($connection)->toBeInstanceOf(RealtimeConnection::class);

    $ws = MockRealtimeWebSocket::$instances[0] ?? null;
    assert($ws instanceof MockRealtimeWebSocket);

    expect($ws->url)->toBe('wss://api.grok.com/v1/realtime?model=grok-voice-latest&call_id=call_abc')
        ->and($ws->init['headers']['user-agent'])->toBe('grok-sdk/0.2.17 (php)')
        ->and($ws->init['headers']['xai-sdk-version'])->toBe('php/0.2.17');

    $connection->close();
    $connection->waitClosed();
});

it('opens a realtime websocket on api.x.ai when base_url is set', function () {
    config(['grok.base_url' => 'https://api.x.ai/v1']);

    $client = GrokFacade::getFacadeRoot();
    assert($client instanceof Grok);

    $connection = $client->voice->realtime->connect([
        'model' => 'grok-voice-latest',
        'WebSocket' => MockRealtimeWebSocket::class,
    ]);

    $ws = MockRealtimeWebSocket::$instances[0] ?? null;
    assert($ws instanceof MockRealtimeWebSocket);

    expect($client->baseURL)->toBe('https://api.x.ai/v1')
        ->and($ws->url)->toBe('wss://api.x.ai/v1/realtime?model=grok-voice-latest');

    $connection->close();
    $connection->waitClosed();
});
