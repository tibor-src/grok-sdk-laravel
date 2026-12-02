<?php

declare(strict_types=1);

use TiborSrc\GrokSdkLaravel\Tests\TestCase;
use TiborSrc\GrokSdkPhp\Http\FormData;
use TiborSrc\GrokSdkPhp\Http\HeaderBag;
use TiborSrc\GrokSdkPhp\Http\HttpRequest;
use TiborSrc\GrokSdkPhp\Http\HttpResponse;
use TiborSrc\GrokSdkPhp\Http\StringSource;

pest()->extend(TestCase::class)->in(__DIR__);

/**
 * @param  array<string, mixed>  $extra
 * @return array<string, mixed>
 */
function completedResponse(array $extra = []): array
{
    return [
        'id' => 'resp_123',
        'object' => 'response',
        'created_at' => 1754475266,
        'model' => 'grok-4.6',
        'status' => 'completed',
        'store' => false,
        'incomplete_details' => null,
        'output' => [
            [
                'type' => 'message',
                'id' => 'msg_1',
                'role' => 'assistant',
                'status' => 'completed',
                'content' => [['type' => 'output_text', 'text' => 'Hello world', 'annotations' => []]],
            ],
        ],
        'usage' => [
            'input_tokens' => 32,
            'output_tokens' => 9,
            'total_tokens' => 41,
        ],
        ...$extra,
    ];
}

/**
 * @param  array<string, string>  $headers
 */
function jsonResponse(mixed $body, int $status = 200, array $headers = []): HttpResponse
{
    $encoded = json_encode($body, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);

    return new HttpResponse(
        $status,
        HeaderBag::from([
            'content-type' => 'application/json',
            'x-request-id' => 'req_test',
            ...$headers,
        ]),
        '',
        new StringSource($encoded),
    );
}

/**
 * @param  list<array<string, mixed>>  $events
 * @param  array<string, string>  $headers
 */
function sseResponse(array $events, array $headers = []): HttpResponse
{
    $raw = '';

    foreach ($events as $event) {
        $encoded = json_encode($event, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        $raw .= 'data: '.$encoded."\n\n";
    }

    $raw .= "data: [DONE]\n\n";

    return new HttpResponse(
        200,
        HeaderBag::from([
            'content-type' => 'text/event-stream',
            'x-request-id' => 'req_test',
            ...$headers,
        ]),
        '',
        new StringSource($raw),
    );
}

function formFilename(mixed $body): string
{
    expect($body)->toBeInstanceOf(FormData::class);
    assert($body instanceof FormData);
    expect($body->body())->toMatch('/filename="([^"]*)"/');
    preg_match('/filename="([^"]*)"/', $body->body(), $match);
    assert(isset($match[1]) && is_string($match[1]));

    return $match[1];
}

/**
 * @param  list<HttpRequest>  $requests
 * @return Closure(HttpRequest): HttpResponse
 */
function fakeFetch(array &$requests): Closure
{
    return function (HttpRequest $request) use (&$requests): HttpResponse {
        $requests[] = $request;

        return jsonResponse(completedResponse());
    };
}

/**
 * Sets or clears both API key variables so a key in the shell cannot change a result.
 *
 * @template T
 *
 * @param  array{XAI_API_KEY?: string, GROK_API_KEY?: string}  $keys
 * @param  callable(): T  $callback
 * @return T
 */
function withApiKeys(array $keys, callable $callback): mixed
{
    $names = ['XAI_API_KEY', 'GROK_API_KEY'];
    $previous = [];

    foreach ($names as $name) {
        $getenv = getenv($name);
        $previous[$name] = [
            'getenv' => $getenv === false ? null : $getenv,
            'getenvSet' => $getenv !== false,
            'env' => $_ENV[$name] ?? null,
            'envSet' => array_key_exists($name, $_ENV),
            'server' => $_SERVER[$name] ?? null,
            'serverSet' => array_key_exists($name, $_SERVER),
        ];

        if (array_key_exists($name, $keys)) {
            putenv($name.'='.$keys[$name]);
            $_ENV[$name] = $keys[$name];
            $_SERVER[$name] = $keys[$name];
        } else {
            putenv($name);
            unset($_ENV[$name], $_SERVER[$name]);
        }
    }

    try {
        return $callback();
    } finally {
        foreach ($names as $name) {
            $prev = $previous[$name];

            if ($prev['getenvSet']) {
                putenv($name.'='.$prev['getenv']);
            } else {
                putenv($name);
            }

            if ($prev['envSet']) {
                $_ENV[$name] = $prev['env'];
            } else {
                unset($_ENV[$name]);
            }

            if ($prev['serverSet']) {
                $_SERVER[$name] = $prev['server'];
            } else {
                unset($_SERVER[$name]);
            }
        }
    }
}

/**
 * @template T
 *
 * @param  callable(): T  $callback
 * @return T
 */
function withApiKey(?string $key, callable $callback): mixed
{
    $keys = [];

    if ($key !== null) {
        $keys['XAI_API_KEY'] = $key;
    }

    return withApiKeys($keys, $callback);
}
