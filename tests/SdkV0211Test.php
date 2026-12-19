<?php

declare(strict_types=1);

use TiborSrc\GrokSdkPhp\Grok;
use TiborSrc\GrokSdkPhp\Http\ChunkSource;
use TiborSrc\GrokSdkPhp\Http\FormData;
use TiborSrc\GrokSdkPhp\Http\HeaderBag;
use TiborSrc\GrokSdkPhp\Http\HttpRequest;
use TiborSrc\GrokSdkPhp\Http\HttpResponse;
use TiborSrc\GrokSdkPhp\ResponseStream;

it('loads grok-sdk-php 0.2.11.1 without grok-build-0.1', function () {
    expect(version_compare(\TiborSrc\GrokSdkPhp\SDK_VERSION, '0.2.11.1', '>='))->toBeTrue()
        ->and(version_compare(\TiborSrc\GrokSdkPhp\SDK_VERSION, '0.3.0', '<'))->toBeTrue()
        ->and(\TiborSrc\GrokSdkPhp\SDK_USER_AGENT)->toBe('grok-sdk/'.\TiborSrc\GrokSdkPhp\SDK_VERSION.' (php)')
        ->and(\TiborSrc\GrokSdkPhp\KNOWN_MODEL_IDS)->not->toContain('grok-build-0.1')
        ->and(\TiborSrc\GrokSdkPhp\KNOWN_TRANSCRIPTION_REDACTIONS)->toBe(['pii', 'pci', 'phi']);
});

it('sends the sdk headers from the resolved client', function () {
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

it('keeps a configured user agent and still stamps the php sdk version', function () {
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

it('sends each redact value as its own field from the resolved client', function () {
    /** @var list<HttpRequest> $requests */
    $requests = [];
    $redacted = [
        'text' => 'My name is [NAME_1].',
        'language' => 'en',
        'duration' => 1.8,
        'words' => [
            ['text' => 'My', 'start' => 0.1, 'end' => 0.3],
            ['text' => '[NAME_1]', 'start' => 1.1, 'end' => 1.6, 'redacted_text' => 'Ada Lovelace'],
        ],
    ];

    config(['grok.fetch' => function (HttpRequest $request) use (&$requests, $redacted): HttpResponse {
        $requests[] = $request;

        return jsonResponse($redacted);
    }]);

    $res = $this->app->make(Grok::class)->voice->transcribe([
        'url' => 'https://example.com/call.mp3',
        'language' => 'en',
        'redact' => ['pii', 'pci', 'bank_account'],
        'show_redacted_text' => true,
    ]);

    $request = $requests[0] ?? null;
    assert($request instanceof HttpRequest);
    $body = $request->body;
    expect($body)->toBeInstanceOf(FormData::class);
    assert($body instanceof FormData);

    expect($requests)->toHaveCount(1)
        ->and($request->url)->toBe('https://api.grok.com/v1/stt')
        ->and(array_map(
            static fn ($part): array => [$part->name, $part->value],
            $body->parts,
        ))->toBe([
            ['url', 'https://example.com/call.mp3'],
            ['language', 'en'],
            ['redact', 'pii'],
            ['redact', 'pci'],
            ['redact', 'bank_account'],
            ['show_redacted_text', 'true'],
        ])
        ->and($res->text)->toBe('My name is [NAME_1].')
        ->and($res->words[1]['redacted_text'])->toBe('Ada Lovelace');
});

it('rejects a retargeting id on the resolved client without sending a request', function (callable $call) {
    /** @var list<HttpRequest> $requests */
    $requests = [];

    config(['grok.fetch' => function (HttpRequest $request) use (&$requests): HttpResponse {
        $requests[] = $request;

        return jsonResponse([]);
    }]);

    $client = $this->app->make(Grok::class);

    foreach (['', '.', '..'] as $bad) {
        expect(fn () => $call($client, $bad))
            ->toThrow(TypeError::class, 'Invalid path parameter: '.json_encode($bad));
    }

    expect($requests)->toHaveCount(0);
})->with([
    'files.get' => [static fn (Grok $c, string $id) => $c->files->get($id)],
    'batches.get' => [static fn (Grok $c, string $id) => $c->batches->get($id)],
    'models.get' => [static fn (Grok $c, string $id) => $c->models->get($id)],
    'responses.get' => [static fn (Grok $c, string $id) => $c->responses->get($id)],
    'videos.get' => [static fn (Grok $c, string $id) => $c->videos->get($id)],
    'voice.get' => [static fn (Grok $c, string $id) => $c->voice->get($id)],
]);

it('keeps the completed response when the connection fails after the terminal event', function (array $terminal) {
    $bytes = sseEventBytes([$terminal]);

    config(['grok.fetch' => fn (): HttpResponse => new HttpResponse(
        200,
        sseStreamHeaders(),
        '',
        new ChunkSource([[$bytes, 0]], null, false, new RuntimeException('terminated: other side closed')),
    )]);

    $response = $this->app->make(Grok::class)->responses->create([
        'model' => 'grok-4.6',
        'input' => 'hi',
    ]);

    expect($response->status)->toBe($terminal['response']['status'])
        ->and($response->id)->toBe('resp_123');

    $this->app->forgetInstance(Grok::class);
    config(['grok.fetch' => fn (): HttpResponse => new HttpResponse(
        200,
        sseStreamHeaders(),
        '',
        new ChunkSource([[$bytes, 0]], null, false, new RuntimeException('terminated: other side closed')),
    )]);

    $stream = $this->app->make(Grok::class)->responses->create([
        'model' => 'grok-4.6',
        'input' => 'hi',
        'stream' => true,
    ]);
    assert($stream instanceof ResponseStream);

    $types = [];
    foreach ($stream as $event) {
        $types[] = $event['type'];
    }

    expect($types)->toBe([$terminal['type']])
        ->and($stream->done()->status)->toBe($terminal['response']['status']);
})->with([
    'completed' => [[
        'type' => 'response.completed',
        'response' => completedResponse(),
    ]],
    'failed' => [[
        'type' => 'response.failed',
        'response' => completedResponse(['status' => 'failed', 'output' => [], 'error' => ['code' => 'server_error', 'message' => 'boom']]),
    ]],
    'incomplete' => [[
        'type' => 'response.incomplete',
        'response' => completedResponse(['status' => 'incomplete', 'incomplete_details' => ['reason' => 'max_output_tokens']]),
    ]],
]);

it('does not deliver later events after the terminal event from the resolved client', function () {
    config(['grok.fetch' => fn (): HttpResponse => sseResponse([
        ['type' => 'response.output_text.delta', 'output_index' => 0, 'content_index' => 0, 'delta' => 'Hello'],
        ['type' => 'response.completed', 'response' => completedResponse()],
        ['type' => 'response.output_text.delta', 'output_index' => 0, 'content_index' => 0, 'delta' => ' again'],
        ['type' => 'error', 'code' => 529, 'message' => 'overloaded'],
    ])]);

    $stream = $this->app->make(Grok::class)->responses->create([
        'model' => 'grok-4.6',
        'input' => 'hi',
        'stream' => true,
    ]);
    assert($stream instanceof ResponseStream);

    $heard = [];
    $stream->on('text', function (string $text) use (&$heard): void {
        $heard[] = $text;
    })->on('error', function () use (&$heard): void {
        $heard[] = 'error';
    });

    $types = [];
    foreach ($stream as $event) {
        $types[] = $event['type'];
    }

    expect($types)->toBe(['response.output_text.delta', 'response.completed'])
        ->and($heard)->toBe(['Hello'])
        ->and($stream->done()->status)->toBe('completed');
});

/**
 * @param  list<array<string, mixed>>  $events
 */
function sseEventBytes(array $events): string
{
    $raw = '';
    foreach ($events as $event) {
        $raw .= 'data: '.json_encode($event, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)."\n\n";
    }

    return $raw;
}

function sseStreamHeaders(): HeaderBag
{
    return HeaderBag::from([
        'content-type' => 'text/event-stream',
        'x-request-id' => 'req_test',
    ]);
}
