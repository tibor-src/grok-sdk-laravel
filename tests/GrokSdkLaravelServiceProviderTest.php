<?php

declare(strict_types=1);

use TiborSrc\GrokSdkLaravel\Facades\Grok as GrokFacade;
use TiborSrc\GrokSdkPhp\Credentials;
use TiborSrc\GrokSdkPhp\Grok;
use TiborSrc\GrokSdkPhp\Http\HttpRequest;
use TiborSrc\GrokSdkPhp\ModelResponse;
use TiborSrc\GrokSdkPhp\SpaceXAI;
use TiborSrc\GrokSdkPhp\SpaceXSI;
use TiborSrc\GrokSdkPhp\Transport;

it('binds one Grok client', function () {
    $first = $this->app->make(Grok::class);
    $second = $this->app->make(Grok::class);

    expect($first)->toBeInstanceOf(Grok::class)
        ->and($second)->toBe($first)
        ->and(Credentials::get($first))->toBe('test-key')
        ->and($first->baseURL)->toBe(Transport::DEFAULT_BASE_URL)
        ->and($first->timeout)->toBe(Transport::DEFAULT_TIMEOUT_MS)
        ->and($first->idleTimeout)->toBe(Transport::DEFAULT_IDLE_TIMEOUT_MS)
        ->and($first->maxRetries)->toBe(Transport::DEFAULT_MAX_RETRIES)
        ->and($first->retryBeforeOutput)->toBeFalse()
        ->and($first->fetch)->toBe([Transport::class, 'curl']);
});

it('does not register SpaceXSI or SpaceXAI container aliases or facades', function () {
    expect($this->app->bound('TiborSrc\\GrokSdkPhp\\SpaceXSI'))->toBeFalse()
        ->and($this->app->bound('TiborSrc\\GrokSdkPhp\\SpaceXAI'))->toBeFalse()
        ->and($this->app->bound('TiborSrc\\XaiSdkPhp\\SpaceXSI'))->toBeFalse()
        ->and($this->app->bound('TiborSrc\\XaiSdkPhp\\SpaceXAI'))->toBeFalse()
        ->and(class_exists(TiborSrc\GrokSdkLaravel\Facades\SpaceXSI::class))->toBeFalse()
        ->and(class_exists(TiborSrc\GrokSdkLaravel\Facades\SpaceXAI::class))->toBeFalse()
        ->and(class_exists(SpaceXSI::class))->toBeFalse()
        ->and(class_exists(SpaceXAI::class))->toBeFalse();
});

it('forwards constructor options and leaves the live transport uncalled', function () {
    $called = false;

    config([
        'grok.base_url' => 'https://example.test/v1/',
        'grok.timeout' => '1500',
        'grok.idle_timeout' => 2500,
        'grok.max_response_body_bytes' => 4096,
        'grok.max_retries' => 0,
        'grok.retry_before_output' => 'true',
        'grok.default_headers' => ['x-test-source' => 'laravel'],
        'grok.fetch' => function () use (&$called): never {
            $called = true;

            throw new RuntimeException('live API must not be called');
        },
    ]);

    $client = $this->app->make(Grok::class);

    expect($called)->toBeFalse()
        ->and($client->baseURL)->toBe('https://example.test/v1')
        ->and($client->timeout)->toBe(1500)
        ->and($client->idleTimeout)->toBe(2500)
        ->and($client->maxResponseBodyBytes)->toBe(4096)
        ->and($client->maxRetries)->toBe(0)
        ->and($client->retryBeforeOutput)->toBeTrue()
        ->and($client->defaultHeaders)->toBe(['x-test-source' => 'laravel']);
});

it('caps a timeout of 0 or past 24 hours at 24 hours', function () {
    config([
        'grok.timeout' => 0,
        'grok.idle_timeout' => '-1',
    ]);

    $zero = $this->app->make(Grok::class);

    expect($zero->timeout)->toBe(Transport::MAX_TIMEOUT_MS)
        ->and($zero->idleTimeout)->toBe(Transport::MAX_TIMEOUT_MS);

    $this->app->forgetInstance(Grok::class);

    config([
        'grok.timeout' => '999999999999',
        'grok.idle_timeout' => 86_400_001,
    ]);

    $capped = $this->app->make(Grok::class);

    expect($capped)->not->toBe($zero)
        ->and($capped->timeout)->toBe(Transport::MAX_TIMEOUT_MS)
        ->and($capped->idleTimeout)->toBe(Transport::MAX_TIMEOUT_MS);
});

it('treats the string false as disabled retry and ignores a non numeric timeout', function () {
    config([
        'grok.timeout' => 'soon',
        'grok.retry_before_output' => 'false',
        'grok.default_headers' => [],
        'grok.fetch' => 'strlen',
    ]);

    $client = $this->app->make(Grok::class);

    expect($client->timeout)->toBe(Transport::DEFAULT_TIMEOUT_MS)
        ->and($client->retryBeforeOutput)->toBeFalse()
        ->and($client->defaultHeaders)->toBe([])
        ->and($client->fetch)->toBe([Transport::class, 'curl']);
});

it('reads XAI_API_KEY when the config value is empty', function () {
    config(['grok.api_key' => null]);

    withApiKey('env-key', function () {
        expect(Credentials::get($this->app->make(Grok::class)))->toBe('env-key');
    });
});

it('reads GROK_API_KEY when the config value is empty and XAI_API_KEY is unset', function () {
    config(['grok.api_key' => null]);

    withApiKeys(['GROK_API_KEY' => 'grok-env-key'], function () {
        expect(Credentials::get($this->app->make(Grok::class)))->toBe('grok-env-key');
    });
});

it('prefers XAI_API_KEY to GROK_API_KEY when the config value is empty', function () {
    config(['grok.api_key' => null]);

    withApiKeys(['XAI_API_KEY' => 'xai-env-key', 'GROK_API_KEY' => 'grok-env-key'], function () {
        expect(Credentials::get($this->app->make(Grok::class)))->toBe('xai-env-key');
    });
});

it('falls back to GROK_API_KEY when the config value is empty and XAI_API_KEY is empty', function () {
    config(['grok.api_key' => null]);

    withApiKeys(['XAI_API_KEY' => '', 'GROK_API_KEY' => 'grok-env-key'], function () {
        expect(Credentials::get($this->app->make(Grok::class)))->toBe('grok-env-key');
    });
});

it('treats an empty GROK_API_KEY as unset when the config value is empty', function () {
    config(['grok.api_key' => '']);

    withApiKeys(['GROK_API_KEY' => ''], function () {
        expect(fn () => $this->app->make(Grok::class))
            ->toThrow(RuntimeException::class, 'Grok: apiKey is missing (set XAI_API_KEY or GROK_API_KEY, or pass apiKey)');
    });
});

it('prefers the configured api_key to both environment variables', function () {
    config(['grok.api_key' => 'option-key']);

    withApiKeys(['XAI_API_KEY' => 'xai-env-key', 'GROK_API_KEY' => 'grok-env-key'], function () {
        expect(Credentials::get($this->app->make(Grok::class)))->toBe('option-key');
    });
});

it('refuses to build a client when the api key is missing', function () {
    $called = false;

    config([
        'grok.api_key' => '',
        'grok.fetch' => function () use (&$called): never {
            $called = true;

            throw new RuntimeException('live API must not be called');
        },
    ]);

    withApiKey(null, function () use (&$called) {
        expect(fn () => $this->app->make(Grok::class))
            ->toThrow(RuntimeException::class, 'Grok: apiKey is missing (set XAI_API_KEY or GROK_API_KEY, or pass apiKey)');
        expect($called)->toBeFalse();
    });
});

it('rejects config that is not a string keyed array', function () {
    config(['grok' => 'test-key']);

    expect(fn () => $this->app->make(Grok::class))
        ->toThrow(UnexpectedValueException::class, 'The [grok] config must be an array.');

    config(['grok' => ['api_key' => 'test-key', 0 => 'bad']]);

    expect(fn () => $this->app->make(Grok::class))
        ->toThrow(UnexpectedValueException::class, 'The [grok] config keys must be strings.');
});

it('creates a response through the mocked client and defaults store to false', function () {
    /** @var list<HttpRequest> $requests */
    $requests = [];

    config(['grok.fetch' => fakeFetch($requests)]);

    $response = $this->app->make(Grok::class)->responses->create([
        'model' => 'grok-4.7',
        'input' => 'Explain why the sky is blue in one sentence.',
    ]);

    $request = $requests[0] ?? null;
    assert($request instanceof HttpRequest);

    /** @var array<string, mixed> $payload */
    $payload = $request->json();

    expect($response)->toBeInstanceOf(ModelResponse::class)
        ->and($response->toText())->toBe('Hello world')
        ->and($requests)->toHaveCount(1)
        ->and($request->method)->toBe('POST')
        ->and($request->url)->toBe('https://api.grok.com/v1/responses')
        ->and($payload['store'])->toBeFalse()
        ->and($payload['stream'])->toBeTrue()
        ->and($payload['include'])->toBe(['reasoning.encrypted_content'])
        ->and($request->headers->get('authorization'))->toBe('Bearer test-key');
});

it('resolves the Grok facade to the same mocked client', function () {
    /** @var list<HttpRequest> $requests */
    $requests = [];

    config(['grok.fetch' => fakeFetch($requests)]);

    $resolved = GrokFacade::getFacadeRoot();
    assert($resolved instanceof Grok);

    $response = $resolved->responses->create([
        'model' => 'grok-4.7',
        'input' => 'Explain why the sky is blue in one sentence.',
        'store' => true,
        'stream' => false,
    ]);

    $request = $requests[0] ?? null;
    assert($request instanceof HttpRequest);

    /** @var array<string, mixed> $payload */
    $payload = $request->json();

    expect($response)->toBeInstanceOf(ModelResponse::class)
        ->and($response->toText())->toBe('Hello world')
        ->and(GrokFacade::getFacadeRoot())->toBe($this->app->make(Grok::class))
        ->and($payload['store'])->toBeTrue()
        ->and($payload)->not->toHaveKey('include');
});

it('publishes config that reads XAI_API_KEY then GROK_API_KEY', function () {
    $target = config_path('grok.php');

    if (is_file($target)) {
        unlink($target);
    }

    $this->artisan('vendor:publish', [
        '--tag' => 'grok-config',
        '--no-interaction' => true,
    ])->assertSuccessful();

    $contents = file_get_contents($target);
    assert(is_string($contents));

    expect($contents)->toContain("env('XAI_API_KEY') ?: env('GROK_API_KEY')")
        ->and($contents)->toContain('Grok')
        ->and($contents)->toContain('GROK_API_KEY')
        ->and($contents)->toContain('24 hours')
        ->and($contents)->not->toContain('SpaceXSI');

    unlink($target);
});
