# tibor-src/grok-sdk-laravel

Unofficial Laravel package for [tibor-src/grok-sdk-php](https://github.com/tibor-src/grok-sdk-php).

This package succeeds [`tibor-src/xai-sdk-laravel`](https://github.com/tibor-src/xai-sdk-laravel). See [UPGRADE.md](./UPGRADE.md) for the composer name, namespace, service provider, facade, and config mapping.

This package is not published or maintained by xAI. It registers that PHP client's `Grok` class in the Laravel container. `SpaceXSI` and `SpaceXAI` facades and container aliases are not defined. Request and response behavior comes from `tibor-src/grok-sdk-php`.

## Install

```bash
composer require tibor-src/grok-sdk-laravel
```

Requires PHP 8.2 or newer, Laravel 12 or 13, and `tibor-src/grok-sdk-php` 0.2.17 or newer. Laravel 11 is not supported. Set `XAI_API_KEY` or `GROK_API_KEY` in the environment (`XAI_API_KEY` is used when both are set), then publish the config if you want to override the client's constructor options:

```bash
php artisan vendor:publish --tag=grok-config
```

The published `config/grok.php` reads `XAI_API_KEY`, then `GROK_API_KEY` if `XAI_API_KEY` is unset or empty. Leave the other values `null` to keep the PHP client's defaults. When `api_key` is empty, the PHP client still reads those two variables itself, with the same order.

## Usage

```php
use TiborSrc\GrokSdkPhp\Grok;

$client = app(Grok::class);

$response = $client->responses->create([
    'model' => 'grok-4.7',
    'input' => 'Explain why the sky is blue in one sentence.',
]);

echo $response->toText();
```

The client sends `store` as `false` unless you opt in. That differs from the API wire default. With storage disabled, it requests encrypted reasoning content so `$response->toInput()` can preserve context between turns. A create call that omits `stream` is sent as a stream and returned as the finished response. Pass `'stream' => false` for one JSON response, or `'stream' => true` for a `ResponseStream`.

`TiborSrc\GrokSdkLaravel\Facades\Grok` resolves that same container binding. Resources are public properties on the client, so call them on the resolved instance: `Grok::getFacadeRoot()->responses->create(...)`.

`config/grok.php` passes `timeout` and `idle_timeout` through to the PHP client. Null keeps the client's default. `0`, a negative value, or anything longer than 24 hours becomes 24 hours. The same 24-hour cap applies to `videos->wait()` and `batches->wait()`: a `timeout` or `interval` longer than 24 hours means 24 hours. A `wait()` `timeout` of `0` or less still expires at once, and an `interval` of `0` or less still polls again without a pause.

`retry_before_output` still defaults to off. When it is true, the PHP client retries a dropped connection before the first response byte. That includes a streamed `responses->create()` whose connection drops after the `200` headers and before the first byte of the event stream.

## Resources

The binding is the PHP client. It exposes:

- `responses` (`create`, `compact`, `get`, `delete`, `inputItems->list`)
- `models` (`list`, `get`, plus `language`, `image`, and `video`)
- `images` (`generate`, `edit`)
- `videos` (`generate`, `edit`, `extend`, `get`, `wait`)
- `files` (`upload`, `list`, `get`, `delete`, `content`, `createPublicUrl`, `revokePublicUrl`)
- `batches` (`create`, `list`, `get`, `cancel`, `results`, `wait`, `requests`)
- `voice` (`speak`, `transcribe`, `list`, `get`, `custom`, `clientSecrets`, `realtime`, `calls`)
- `tokenizer` (`encode`)
- `account` (`apiKey`)

## grok-sdk-php 0.2.17

The resolved client uses `tibor-src/grok-sdk-php` 0.2.17 (`@grok/sdk` 0.2.17). This package requires `^0.2.17`. `@xai-official/sdk` is deprecated on npm; its last version is 0.2.14. The facade and service provider are unchanged. `grok-sdk-php` 0.2.17 adds no constructor options. Leave `config/grok.php` `base_url` null to use the PHP client's default. SpaceXSI API docs are at [docs.grok.com](https://docs.grok.com).

- **Behavior change:** The default `baseURL` is now `https://api.grok.com/v1`. HTTP from a container client with no `base_url` goes to `api.grok.com`, and the realtime WebSocket connects to `wss://api.grok.com/v1/realtime`. `https://api.x.ai/v1` keeps working if you set `base_url`. If a firewall allowlist, proxy, or test mock names `api.x.ai`, add `api.grok.com` or set `base_url` to `https://api.x.ai/v1`.
- A request sends `user-agent: grok-sdk/0.2.17 (php)` unless `default_headers` already sets `user-agent`.
- `xai-sdk-version` is `php/0.2.17` on every request. A value set in `default_headers` is replaced with that.

```php
use TiborSrc\GrokSdkLaravel\Facades\Grok;
use TiborSrc\GrokSdkPhp\Transport;

$client = Grok::getFacadeRoot();

// Null config `base_url` uses the PHP client's default.
$client->baseURL === Transport::DEFAULT_BASE_URL; // https://api.grok.com/v1
```

To keep the previous host:

```php
// config/grok.php
'base_url' => 'https://api.x.ai/v1',
```

## grok-sdk-php 0.2.16

The resolved client uses `tibor-src/grok-sdk-php` 0.2.16 (`@grok/sdk` 0.2.16). This package requires `^0.2.17`. `@xai-official/sdk` is deprecated on npm; its last version is 0.2.14. Config, the facade, and the service provider are unchanged. SIP buffer events and compaction `type` are PHP-client behavior, not `config/grok.php` keys.

- SIP calls send `output_audio_buffer.started`, `output_audio_buffer.stopped`, and `output_audio_buffer.cleared` server events (`response_id`, optional `event_id`). Direct WebSocket connections do not send those events. A response that starts while audio is still playing does not send another `output_audio_buffer.started`. `output_audio_buffer.cleared` means assistant audio still playing to the caller was cut off, for example by a barge-in or `response.cancel`.
- Compacted conversation items (`responses->compact()` `output` entries) have `type` `"compaction"` (and `encrypted_content`). Pass `$compacted->output` unchanged and add new turns after it.
- A request sends `user-agent: grok-sdk/0.2.17 (php)` unless `default_headers` already sets `user-agent`.
- `xai-sdk-version` is `php/0.2.17` on every request. A value set in `default_headers` is replaced with that.

```php
use TiborSrc\GrokSdkLaravel\Facades\Grok;

$client = Grok::getFacadeRoot();

$connection = $client->voice->realtime->connect([
    'model' => 'grok-voice-latest',
    'call_id' => 'call_123',
]);

$connection->on('output_audio_buffer.started', function (array $event): void {
    // $event['response_id'], optional $event['event_id']
});

$compacted = $client->responses->compact([
    'model' => 'grok-4.7',
    'input' => [
        ['role' => 'user', 'content' => 'Hello'],
    ],
]);

$client->responses->create([
    'model' => 'grok-4.7',
    'input' => [
        ...$compacted->output,
        ['role' => 'user', 'content' => 'Spell my name backwards.'],
    ],
    'stream' => false,
]);
```

## grok-sdk-php 0.2.15

The resolved client includes `tibor-src/grok-sdk-php` behavior from 0.2.15 (`@grok/sdk` 0.2.15, also published as `@xai-official/sdk`). Config, the facade, and the service provider are unchanged. `ptime_ms` is a realtime `session.update` payload field, not a `config/grok.php` key.

- `$connection->on()` / `onAudio()` / `onError()` return an unsubscribe function. Calling that function a second time is a no-op and does not drop listeners added later for the same event.
- When the output format is `audio/opus`, set `ptime_ms` to `10` or `20` on `session.audio.output.format` to choose the output packet duration in milliseconds. The server default is `10`.
- A request sends `user-agent: grok-sdk/0.2.17 (php)` unless `default_headers` already sets `user-agent`.
- `xai-sdk-version` is `php/0.2.17` on every request. A value set in `default_headers` is replaced with that.

```php
use TiborSrc\GrokSdkLaravel\Facades\Grok;

$connection = Grok::getFacadeRoot()->voice->realtime->connect([
    'model' => 'grok-voice-latest',
]);

$off = $connection->on('input_audio_buffer.cleared', function (array $event): void {
    // ...
});
$off();
$off();

$connection->send([
    'type' => 'session.update',
    'session' => [
        'audio' => [
            'output' => [
                'format' => ['type' => 'audio/opus', 'ptime_ms' => 20],
                'transport' => 'binary',
            ],
        ],
    ],
]);
```

## grok-sdk-php 0.2.14

The resolved client includes `tibor-src/grok-sdk-php` behavior from 0.2.14 (`@grok/sdk` 0.2.14, also published as `@xai-official/sdk`). Config, the facade, and the service provider are unchanged. Realtime connect timeout and event-buffer size are per-connect options on the PHP client, not `config/grok.php` keys.

- README examples use the `Grok` client. `SpaceXSI` and `SpaceXAI` are not aliases in this package or in `tibor-src/grok-sdk-php`.
- `$client->voice->realtime->connect()` opens a server-side Speech to Speech WebSocket and authenticates with the container client's API key via the `Authorization` header. Pass a `WebSocket` option to inject another implementation (for tests).
- Mint an ephemeral token with `$client->voice->clientSecrets->create()` and connect with `connectRealtime(['clientSecret' => $secret])`, which authenticates through the `xai-client-secret.<value>` WebSocket subprotocol. `connectRealtime()` refuses an `apiKey`.
- SIP: `$client->voice->calls->hangup($callId)` and `$client->voice->calls->refer($callId, ['target_uri' => $uri])`.
- `TiborSrc\GrokSdkPhp\KNOWN_REALTIME_SERVER_EVENT_TYPES` and `isKnownRealtimeServerEventType()` list documented Realtime server events, including `"ping"`.
- A request sends `user-agent: grok-sdk/0.2.17 (php)` unless `default_headers` already sets `user-agent`.
- `xai-sdk-version` is `php/0.2.17` on every request. A value set in `default_headers` is replaced with that.

```php
use TiborSrc\GrokSdkLaravel\Facades\Grok;
use TiborSrc\GrokSdkPhp\Grok as GrokClient;

use function TiborSrc\GrokSdkPhp\connectRealtime;

$client = app(GrokClient::class);
$connection = Grok::getFacadeRoot()->voice->realtime->connect([
    'model' => 'grok-voice-latest',
]);

$connection->send([
    'type' => 'session.update',
    'session' => [
        'voice' => 'eve',
        'instructions' => 'You are a helpful voice assistant.',
        'turn_detection' => ['type' => 'server_vad'],
    ],
]);

$secret = $client->voice->clientSecrets->create([
    'expires_after' => ['seconds' => 300],
]);
$ephemeral = connectRealtime([
    'clientSecret' => $secret,
    'model' => 'grok-voice-latest',
]);

$client->voice->calls->refer('call_123', ['target_uri' => 'tel:+14155552671']);
$client->voice->calls->hangup('call_123');
```

## grok-sdk-php 0.2.13

The resolved client includes `tibor-src/grok-sdk-php` behavior from 0.2.13 (`@grok/sdk` 0.2.13, also published as `@xai-official/sdk`).

- README examples use the `Grok` client. `SpaceXSI` and `SpaceXAI` are not aliases in this package or in `tibor-src/grok-sdk-php`.
- A request sends `user-agent: grok-sdk/0.2.17 (php)` unless `default_headers` already sets `user-agent`.
- `xai-sdk-version` is `php/0.2.17` on every request. A value set in `default_headers` is replaced with that.

```php
use TiborSrc\GrokSdkLaravel\Facades\Grok;
use TiborSrc\GrokSdkPhp\Grok as GrokClient;

$client = app(GrokClient::class);

echo Grok::getFacadeRoot() === $client ? 'same client' : 'different';
```

Releases of this Laravel integration through 0.2.13 were published as `tibor-src/xai-sdk-laravel`. The notes below describe PHP client behavior that is still available on the resolved `Grok` instance.

## grok-sdk-php 0.2.12

The resolved client includes `tibor-src/grok-sdk-php` behavior from 0.2.12 (`@xai-official/sdk` 0.2.12).

- `TiborSrc\GrokSdkPhp\Grok` is the client class. The container binds one client under that class. `TiborSrc\GrokSdkLaravel\Facades\Grok` resolves that same instance.
- `config/grok.php` reads `XAI_API_KEY`, then `GROK_API_KEY` if `XAI_API_KEY` is unset or empty. When `api_key` is empty, the PHP client reads those two variables in the same order. `XAI_API_KEY` is used when both are set. A non-empty `api_key` still overrides both. The missing-key error names both variables.
- A request sends `user-agent: grok-sdk/0.2.17 (php)` unless `default_headers` already sets `user-agent`.
- `xai-sdk-version` is `php/0.2.17` on every request. A value set in `default_headers` is replaced with that.

```php
use TiborSrc\GrokSdkLaravel\Facades\Grok;
use TiborSrc\GrokSdkPhp\Grok as GrokClient;

$client = app(GrokClient::class);

echo Grok::getFacadeRoot() === $client ? 'same client' : 'different';
```

## grok-sdk-php 0.2.11.1

The resolved client includes the installable 0.2.11 port (`@xai-official/sdk` 0.2.11). Packagist locked published `0.2.11` to an earlier commit, so that PHP line used `0.2.11.1`.

- `voice->transcribe()` takes `redact` and `show_redacted_text`. `redact` is a list of groups (`pii`, `pci`, `phi`) or single types such as `ssn`, each sent as its own `redact` field. With `show_redacted_text` set to `true`, each redacted word has the original words in `redacted_text`. `TiborSrc\GrokSdkPhp\KNOWN_TRANSCRIPTION_REDACTIONS` lists the groups this release names; any other string is still sent.
- `TiborSrc\GrokSdkPhp\KNOWN_MODEL_IDS` no longer lists `grok-build-0.1`. It reached end of life on November 19, 2026. `responses->create()` still sends whatever model id you pass. The API no longer serves this model.
- Resource methods that take an id throw a `TypeError` for an empty id, `"."`, or `".."` instead of sending the request.
- `responses->create()` without `stream`, and `$stream->done()`, keep the completed response when the connection fails after the terminal event. Later events are not delivered.

```php
use TiborSrc\GrokSdkPhp\Http\Blob;
use TiborSrc\GrokSdkPhp\Grok;

$redacted = app(Grok::class)->voice->transcribe([
    'file' => new Blob(file_get_contents('./call.mp3'), 'audio/mpeg'),
    'language' => 'en',
    'redact' => ['pii', 'pci'],
    'show_redacted_text' => true,
]);

echo $redacted->text;
```

## grok-sdk-php 0.2.10

The resolved client includes 0.2.10 PHP client behavior. Config, the facade, and the service provider are unchanged from this package's 0.2.13 naming.

## grok-sdk-php 0.2.9

The resolved client includes 0.2.9 PHP client behavior.

- Streamed responses keep one event's `event:` and `data:` lines together when the server ends lines with `\r\n`, including when a chunk splits that line break. `\r` followed by `\r\n`, and `\n` followed by `\r\n`, still end an event. Bare `\r` and `\n` line endings are unchanged.
- `TiborSrc\GrokSdkPhp\KNOWN_IMAGE_MODEL_IDS` lists `grok-imagine-image` and `grok-imagine-image-2.0`. `grok-imagine-image-quality` was retired on November 2, 2026. `images->generate()` still sends whatever model id you pass. Use `grok-imagine-image-2.0` for new work.

```php
use TiborSrc\GrokSdkPhp\Grok;

$image = app(Grok::class)->images->generate([
    'model' => 'grok-imagine-image-2.0',
    'prompt' => 'A red cube on a white table',
]);
```

## grok-sdk-php 0.2.8

The resolved client forwards request bodies to `tibor-src/grok-sdk-php`. This package does not validate aspect ratios, guidelines, model ids, or transcription formats.

- `responses->create()` accepts `guidelines`. Each entry is `['type' => 'policy', 'category' => ..., 'behavior' => ...]`. `category` is `nsfw`, `violence`, `profanity`, or `cyber`. `behavior` is `decline` for `nsfw`, `violence`, and `profanity`, and `allow` for `cyber` only. The API rejects other pairs with `400`, and it rejects the old `sexual`, `self_harm`, `illicit`, and `offer_support` values with `422`. `cyber` must be enabled for the API key. Each category may appear at most once.
- `$response->watermarked` and `$stream->watermarked` are true when the response has the header `x-watermark: true`. Watermarking is on by default for supported models from November 7, 2026.
- `incomplete_details.reason` can be `content_filter`. `temperature` and `top_p` are sent as given. The API samples `temperature` above 1 at 1, and `top_p` above the model's default at that default.
- `voice->transcribe()` accepts `audio_format` `webm`, `avi`, and `mov`. A `Blob` without a name is sent as `audio.webm`, `audio.avi`, or `audio.mov` when its MIME type or first bytes say so.
- `videos->generate()` accepts `aspect_ratio` `21:9` and `5:2`, along with `1:1`, `16:9`, `9:16`, `4:3`, `3:4`, `3:2`, and `2:3`.
- `voice->clientSecrets->create()` accepts the realtime models in `TiborSrc\GrokSdkPhp\KNOWN_REALTIME_MODEL_IDS`: `grok-voice-latest` (which points to `grok-voice-3.0`), `grok-voice-3.0`, `grok-voice-2.0`, and `grok-voice-think-fast-2.0`. A session that asks for `grok-voice-think-fast-2.0` reports `grok-voice-2.0`.
- Live search is removed. The API returns HTTP 410 for `search_parameters` and rejects a tool with `type` `live_search`. Use `webSearch()` and `xSearch()`. `web_search_options` is the chat-completions form of that removal; this client has no chat-completions resource.
- A request may include up to 1000 tools. `xSearch()` `allowed_x_handles` and `excluded_x_handles` each take up to 20 handles. The client does not enforce either limit.

```php
use TiborSrc\GrokSdkPhp\Grok;

use function TiborSrc\GrokSdkPhp\webSearch;
use function TiborSrc\GrokSdkPhp\xSearch;

$response = app(Grok::class)->responses->create([
    'model' => 'grok-4.7',
    'input' => 'Hello',
    'guidelines' => [
        ['type' => 'policy', 'category' => 'violence', 'behavior' => 'decline'],
        ['type' => 'policy', 'category' => 'cyber', 'behavior' => 'allow'],
    ],
    'tools' => [webSearch(), xSearch()],
]);
```

## Tests

```bash
composer test
```

That runs Pint, PHPStan at the maximum level, Pest's type coverage at 100%, and the test suite. Tests mock the PHP client's HTTP layer and do not call the live API.

## License

Apache License 2.0. See `LICENSE` and `NOTICE`.
