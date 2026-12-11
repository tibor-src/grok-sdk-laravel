<?php

declare(strict_types=1);

use TiborSrc\GrokSdkLaravel\Facades\Grok as GrokFacade;
use TiborSrc\GrokSdkPhp\Grok;
use TiborSrc\GrokSdkPhp\Http\HttpRequest;
use TiborSrc\GrokSdkPhp\Http\HttpResponse;

it('loads grok-sdk-php 0.2.13', function () {
    expect(version_compare(\TiborSrc\GrokSdkPhp\SDK_VERSION, '0.2.13', '>='))->toBeTrue()
        ->and(version_compare(\TiborSrc\GrokSdkPhp\SDK_VERSION, '0.3.0', '<'))->toBeTrue()
        ->and(\TiborSrc\GrokSdkPhp\SDK_USER_AGENT)->toBe('grok-sdk/'.\TiborSrc\GrokSdkPhp\SDK_VERSION.' (php)');
});

it('sends the 0.2.13 sdk headers from the resolved Grok client', function () {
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

it('keeps a configured user agent and still stamps the 0.2.13 php sdk version', function () {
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

it('resolves the README Grok example to the Grok binding', function () {
    /** @var list<HttpRequest> $requests */
    $requests = [];

    config(['grok.fetch' => fakeFetch($requests)]);

    $resolved = GrokFacade::getFacadeRoot();
    assert($resolved instanceof Grok);

    $response = $resolved->responses->create([
        'model' => 'grok-4.7',
        'input' => 'Explain why the sky is blue in one sentence.',
        'stream' => false,
    ]);

    expect($response->toText())->toBe('Hello world')
        ->and(GrokFacade::getFacadeRoot())->toBe($this->app->make(Grok::class))
        ->and($resolved)->toBe($this->app->make(Grok::class));
});
