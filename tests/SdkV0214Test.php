<?php

declare(strict_types=1);

use TiborSrc\GrokSdkLaravel\Facades\Grok as GrokFacade;
use TiborSrc\GrokSdkPhp\Grok;
use TiborSrc\GrokSdkPhp\Http\HttpRequest;
use TiborSrc\GrokSdkPhp\Http\HttpResponse;
use TiborSrc\GrokSdkPhp\RealtimeConnection;
use TiborSrc\GrokSdkPhp\RealtimeWebSocket;

use function TiborSrc\GrokSdkPhp\connectRealtime;
use function TiborSrc\GrokSdkPhp\isKnownRealtimeServerEventType;

beforeEach(function () {
    MockRealtimeWebSocket::reset();
});

afterEach(function () {
    MockRealtimeWebSocket::reset();
});

it('loads grok-sdk-php 0.2.14', function () {
    expect(version_compare(\TiborSrc\GrokSdkPhp\SDK_VERSION, '0.2.14', '>='))->toBeTrue()
        ->and(version_compare(\TiborSrc\GrokSdkPhp\SDK_VERSION, '0.3.0', '<'))->toBeTrue()
        ->and(\TiborSrc\GrokSdkPhp\SDK_USER_AGENT)->toBe('grok-sdk/'.\TiborSrc\GrokSdkPhp\SDK_VERSION.' (php)');
});

it('sends the 0.2.14 sdk headers from the resolved Grok client', function () {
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

it('keeps a configured user agent and still stamps the 0.2.14 php sdk version', function () {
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

it('lists known realtime server event types including ping', function () {
    expect(\TiborSrc\GrokSdkPhp\KNOWN_REALTIME_SERVER_EVENT_TYPES)->toContain('session.created')
        ->and(\TiborSrc\GrokSdkPhp\KNOWN_REALTIME_SERVER_EVENT_TYPES)->toContain('ping')
        ->and(\TiborSrc\GrokSdkPhp\KNOWN_REALTIME_SERVER_EVENT_TYPES)->toContain('error')
        ->and(isKnownRealtimeServerEventType('ping'))->toBeTrue()
        ->and(isKnownRealtimeServerEventType('not-an-event'))->toBeFalse();
});

it('opens a realtime websocket from the laravel Grok facade with the api key', function () {
    $client = GrokFacade::getFacadeRoot();
    assert($client instanceof Grok);

    $connection = $client->voice->realtime->connect([
        'model' => 'grok-voice-latest',
        'call_id' => 'call_abc',
        'WebSocket' => MockRealtimeWebSocket::class,
    ]);

    expect($connection)->toBeInstanceOf(RealtimeConnection::class)
        ->and($connection->isOpen)->toBeTrue()
        ->and($client)->toBe($this->app->make(Grok::class));

    $ws = MockRealtimeWebSocket::$instances[0] ?? null;
    assert($ws instanceof MockRealtimeWebSocket);

    expect($ws->url)->toBe('wss://api.grok.com/v1/realtime?model=grok-voice-latest&call_id=call_abc')
        ->and($ws->init['headers']['authorization'])->toBe('Bearer test-key')
        ->and($ws->init['headers']['user-agent'])->toBe(\TiborSrc\GrokSdkPhp\SDK_USER_AGENT)
        ->and($ws->init['headers']['xai-sdk-version'])->toBe('php/'.\TiborSrc\GrokSdkPhp\SDK_VERSION);

    $connection->send([
        'type' => 'session.update',
        'session' => ['voice' => 'eve'],
    ]);

    expect($ws->sent)->toHaveCount(1)
        ->and(json_decode($ws->sent[0], true, 512, JSON_THROW_ON_ERROR)['type'])->toBe('session.update');

    $connection->close();
    $connection->waitClosed();
});

it('connects realtime with a client secret minted through the laravel client', function () {
    /** @var list<HttpRequest> $requests */
    $requests = [];

    config(['grok.fetch' => function (HttpRequest $request) use (&$requests): HttpResponse {
        $requests[] = $request;

        return jsonResponse(['value' => 'ephemeral-tok', 'expires_at' => 1_750_000_000]);
    }]);

    $secret = $this->app->make(Grok::class)->voice->clientSecrets->create([
        'expires_after' => ['seconds' => 300],
    ]);

    $connection = connectRealtime([
        'clientSecret' => $secret,
        'model' => 'grok-voice-latest',
        'WebSocket' => MockRealtimeWebSocket::class,
    ]);

    $request = $requests[0] ?? null;
    assert($request instanceof HttpRequest);
    $ws = MockRealtimeWebSocket::$instances[0] ?? null;
    assert($ws instanceof MockRealtimeWebSocket);

    expect($request->url)->toBe('https://api.grok.com/v1/realtime/client_secrets')
        ->and($request->json())->toBe(['expires_after' => ['seconds' => 300]])
        ->and($ws->url)->toBe('wss://api.grok.com/v1/realtime?model=grok-voice-latest')
        ->and($ws->init)->toBe(['xai-client-secret.ephemeral-tok'])
        ->and($connection->isOpen)->toBeTrue();

    $connection->close();
    $connection->waitClosed();
});

it('refuses an api key on connectRealtime', function () {
    expect(fn () => connectRealtime([
        'clientSecret' => 'sec',
        'apiKey' => 'xai-secret-key',
        'WebSocket' => MockRealtimeWebSocket::class,
    ]))->toThrow(RuntimeException::class, 'connectRealtime() authenticates with a clientSecret');
    expect(MockRealtimeWebSocket::$instances)->toHaveCount(0);
});

it('hangs up and refers sip calls through the laravel client', function () {
    /** @var list<HttpRequest> $requests */
    $requests = [];

    config(['grok.fetch' => function (HttpRequest $request) use (&$requests): HttpResponse {
        $requests[] = $request;

        return jsonResponse([]);
    }]);

    $client = $this->app->make(Grok::class);
    $hungUp = $client->voice->calls->hangup('call_123');
    $referred = $client->voice->calls->refer('call/456', [
        'target_uri' => 'sip:agent@example.com',
    ]);

    expect($requests)->toHaveCount(2)
        ->and($requests[0]->method)->toBe('POST')
        ->and($requests[0]->url)->toBe('https://api.grok.com/v1/realtime/calls/call_123/hangup')
        ->and($requests[0]->body)->toBeNull()
        ->and($requests[1]->method)->toBe('POST')
        ->and($requests[1]->url)->toBe('https://api.grok.com/v1/realtime/calls/call%2F456/refer')
        ->and($requests[1]->json())->toBe(['target_uri' => 'sip:agent@example.com'])
        ->and($hungUp->http->requestId)->toBe('req_test')
        ->and($referred->http->requestId)->toBe('req_test');
});

final class MockRealtimeWebSocket implements RealtimeWebSocket
{
    /** @var list<self> */
    public static array $instances = [];

    public readonly string $url;

    public mixed $init;

    public int $readyState = 1;

    public string $binaryType = 'blob';

    /** @var list<string> */
    public array $sent = [];

    /** @var array<string, list<callable(mixed): void>> */
    public array $listeners = [];

    public function __construct(string $url, mixed $init = null)
    {
        $this->url = $url;
        $this->init = $init;
        self::$instances[] = $this;
    }

    public function readyState(): int
    {
        return $this->readyState;
    }

    public function send(string $data): void
    {
        $this->sent[] = $data;
    }

    public function close(?int $code = null, ?string $reason = null): void
    {
        if ($this->readyState === self::CLOSED) {
            return;
        }

        $this->readyState = self::CLOSED;
        $this->dispatch('close', [
            'code' => $code ?? 1000,
            'reason' => $reason ?? '',
            'wasClean' => true,
        ]);
    }

    public function emitMessage(mixed $data): void
    {
        $this->dispatch('message', ['data' => $data]);
    }

    public function emitJson(mixed $payload): void
    {
        $this->emitMessage(json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
    }

    public function addEventListener(string $type, callable $listener): void
    {
        $this->listeners[$type][] = $listener;
    }

    public function removeEventListener(string $type, callable $listener): void
    {
        if (! isset($this->listeners[$type])) {
            return;
        }

        $this->listeners[$type] = array_values(array_filter(
            $this->listeners[$type],
            static fn (callable $existing): bool => $existing !== $listener,
        ));
    }

    public static function reset(): void
    {
        self::$instances = [];
    }

    private function dispatch(string $type, mixed $event): void
    {
        foreach ($this->listeners[$type] ?? [] as $listener) {
            $listener($event);
        }
    }
}
