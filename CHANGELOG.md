# Changelog

Releases of this Laravel integration through 0.2.13 were published as `tibor-src/xai-sdk-laravel`. This package continues that line as `tibor-src/grok-sdk-laravel`. Version numbers follow `@grok/sdk` (also published as `@xai-official/sdk`). See [UPGRADE.md](./UPGRADE.md).

## [0.2.17] - 2026-12-19

Require `tibor-src/grok-sdk-php` `^0.2.17`, matching `@grok/sdk` 0.2.17. The previous Laravel release (`v0.2.16`) allowed `^0.2.16`.

**Behavior change:** With `config/grok.php` `base_url` left `null` (the published default), the resolved client now uses `https://api.grok.com/v1`, so HTTP goes to `api.grok.com` and the realtime WebSocket connects to `wss://api.grok.com/v1/realtime`. `https://api.x.ai/v1` keeps working if you set `base_url` (or the PHP client's `baseURL`). If a firewall allowlist, proxy, or test mock names `api.x.ai`, add `api.grok.com` or set `base_url` to `https://api.x.ai/v1`.

The facade and service provider are unchanged. `grok-sdk-php` 0.2.17 adds no constructor options. These 0.2.17 behaviors are available on the resolved client:

- Default `baseURL` is `https://api.grok.com/v1`. An explicit `https://api.x.ai/v1` still works.
- Documentation links in the PHP client point to `docs.grok.com`. This Laravel README had no `docs.x.ai` links to rewrite; the 0.2.17 notes point at [docs.grok.com](https://docs.grok.com).
- A request sends `user-agent: grok-sdk/0.2.17 (php)` unless `default_headers` already sets `user-agent`.
- `xai-sdk-version` is `php/0.2.17` on every request. A value set in `default_headers` is replaced with that.

Not part of the Laravel layer:

- `Transport::DEFAULT_BASE_URL`, realtime URL derivation, `SDK_VERSION`, and PHP README/docs links live in `grok-sdk-php`. This package still omits `baseURL` when `base_url` is null.
- The TypeScript release also parses the updated voice docs table in `generate:voice` (PR #75), points generator source comments at `docs.grok.com` / `api.grok.com`, and bumps `package.json` / `src/version.ts`. Those generator scripts and npm versioning do not apply here. Composer versions this package from git tags (`composer.json` has no `version` field). Pest covers the default host through the Laravel container and that an explicit `https://api.x.ai/v1` `base_url` still works.

## [0.2.16] - 2026-12-18

Require `tibor-src/grok-sdk-php` `^0.2.16`, matching `@grok/sdk` 0.2.16. The previous Laravel release (`v0.2.15`) allowed `^0.2.15`.

Config, the facade, and the service provider are unchanged. `grok-sdk-php` 0.2.16 adds no constructor options. These 0.2.16 behaviors are available on the resolved client:

- SIP-only Realtime server events `output_audio_buffer.started`, `output_audio_buffer.stopped`, and `output_audio_buffer.cleared` on `KNOWN_REALTIME_SERVER_EVENT_TYPES`, `isKnownRealtimeServerEventType()`, and `RealtimeConnection::on()`. Each event has `response_id` and optional `event_id`. Direct WebSocket connections do not send them. PHP has no `RealtimeOutputAudioBuffer*Event` types; events are associative arrays.
- Compacted conversation items (`responses->compact()` `output` entries) have `type` `"compaction"`. PHP has no `CompactionOutputItem` type; the field is a string on the output array. Passing `$compacted->output` back unchanged still works. Building an item yourself should set `type` to `"compaction"`.
- A request sends `user-agent: grok-sdk/0.2.16 (php)` unless `default_headers` already sets `user-agent`.
- `xai-sdk-version` is `php/0.2.16` on every request. A value set in `default_headers` is replaced with that.

Not part of the Laravel layer:

- The event-type registry, SIP buffer events, compaction `type`, and `SDK_VERSION` live in `grok-sdk-php`. This package does not open sockets or keep its own event list.
- The TypeScript release also stops publishing the `@xai-official/sdk` npm mirror (last version 0.2.14), overrides vite to 7.3.8 and updates semver for security advisories, regenerates OpenAPI types (including an unused `InputAudio` schema), and adds TypeScript compile fixtures (`realtime.compile.ts`, `responses-compact.compile.ts`). Those npm/CI/OpenAPI-generator changes do not apply here. Composer versions this package from git tags (`composer.json` has no `version` field). Pest covers the SIP buffer events and compaction `type` `"compaction"` through the Laravel facade.

## [0.2.15] - 2026-12-18

Require `tibor-src/grok-sdk-php` `^0.2.15`, matching `@grok/sdk` 0.2.15. The previous Laravel release (`v0.2.14`) allowed `^0.2.14`.

Config, the facade, and the service provider are unchanged. `grok-sdk-php` 0.2.15 adds no constructor options. `ptime_ms` is a realtime `session.update` payload field, not a `config/grok.php` key. These 0.2.15 behaviors are available on the resolved client:

- Realtime `session.update` audio format arrays accept `ptime_ms` (`10` or `20`) on `audio/opus` output. It sets the output packet duration in milliseconds. The server default is `10`. PHP has no `RealtimeAudioFormat` type; send the field on the session payload array.
- Calling an unsubscribe function returned by `RealtimeConnection::on()` a second time no longer removes listeners that were added for the same event type after the first call. The same slot identity applies to `onAudio()` and `onError()`.
- A request sends `user-agent: grok-sdk/0.2.15 (php)` unless `default_headers` already sets `user-agent`.
- `xai-sdk-version` is `php/0.2.15` on every request. A value set in `default_headers` is replaced with that.

Not part of the Laravel layer:

- The unsubscribe slot map, `ptime_ms` payload, and `SDK_VERSION` live in `grok-sdk-php`. This package does not open sockets or keep its own event list.
- The TypeScript release also bumps `package.json` / `src/version.ts` and the `realtime.compile.ts` fixture that types `ptime_ms: 20` on opus output. `package.json` versioning does not apply here (Composer versions this package from git tags). `realtime.compile.ts` is TypeScript-only; Pest covers the same payload and the repeated-unsubscribe behaviour through the Laravel facade.

## [0.2.14] - 2026-12-11

Require `tibor-src/grok-sdk-php` `^0.2.14`, matching `@grok/sdk` 0.2.14. The previous Laravel release (`v0.2.13.1`) allowed `^0.2.13`.

Config, the facade, and the service provider are unchanged. `grok-sdk-php` 0.2.14 adds no constructor options. Realtime connect timeout and event-buffer size are per-connect options on the PHP client, not `config/grok.php` keys. These 0.2.14 behaviors are available on the resolved client:

- Realtime voice (Speech to Speech) WebSocket: `$client->voice->realtime->connect()` authenticates with the container client's API key via the `Authorization` header. Standalone `connectRealtime(['clientSecret' => $secret])` authenticates with an ephemeral token via the `xai-client-secret.<token>` subprotocol. Pass a `WebSocket` option to inject another implementation (for tests).
- `RealtimeConnection` with `send()`, binary `sendAudio()` and `onAudio()`, typed `on()` / `on('*')` listeners, `onError()`, bounded `foreach` iteration, `close()`, and `waitClosed()`.
- `KNOWN_REALTIME_SERVER_EVENT_TYPES` and `isKnownRealtimeServerEventType()`, including `"ping"` keepalive events.
- SIP call control: `$client->voice->calls->hangup()` (`POST /v1/realtime/calls/{call_id}/hangup`) and `$client->voice->calls->refer()` (`POST /v1/realtime/calls/{call_id}/refer`).
- A request sends `user-agent: grok-sdk/0.2.14 (php)` unless `default_headers` already sets `user-agent`.
- `xai-sdk-version` is `php/0.2.14` on every request. A value set in `default_headers` is replaced with that.

Not part of the Laravel layer:

- The WebSocket client, `RealtimeConnection`, event-type registry, SIP path encoding, and `SDK_VERSION` live in `grok-sdk-php`. This package does not open sockets or keep its own event list.
- The TypeScript release also overrides `minimatch` to 11.0.10 (`package.json`, `pnpm-lock.yaml`, `pnpm-workspace.yaml`), updates `scripts/test-package.mjs` and `vitest.config.ts`, and adds `.gitleaksignore`. Those are JavaScript tooling.
- `realtime.compile.ts` is TypeScript-only compile checks. PHP covers the event-type registry in Pest tests.
- PHP has no browser or Worker runtime, so the TypeScript guard that refuses `$client->voice->realtime->connect()` in browsers is not ported. `connectRealtime()` still refuses an `apiKey`.
- Node 22 `globalThis.WebSocket` / `unref()` timers and async Blob frame ordering are TypeScript-only. PHP ships a stream client; `Blob` audio frames are already buffered bytes.

## [0.2.13.1] - 2026-12-03

Drop Laravel 11 support. Laravel 11 is end of life (bug fixes ended 3 Sep 2025, security fixes ended 12 Mar 2026). Composer and CI now require Laravel 12 or 13.

## [0.2.13] - 2026-12-02

First release of `tibor-src/grok-sdk-laravel`. Requires `tibor-src/grok-sdk-php` `^0.2.13`, matching `@grok/sdk` 0.2.13 (also published as `@xai-official/sdk`). API behavior matches `tibor-src/xai-sdk-laravel` v0.2.13.

- Composer package is `tibor-src/grok-sdk-laravel`. Namespace is `TiborSrc\GrokSdkLaravel`.
- Service provider is `TiborSrc\GrokSdkLaravel\GrokSdkLaravelServiceProvider`.
- The container binds `TiborSrc\GrokSdkPhp\Grok`. The Laravel facade is `TiborSrc\GrokSdkLaravel\Facades\Grok`.
- `SpaceXSI` and `SpaceXAI` facades and container aliases are not defined.
- Config file is `config/grok.php`, merged as config key `grok`, published with tag `grok-config`.
- Env still reads `XAI_API_KEY`, then `GROK_API_KEY` if `XAI_API_KEY` is unset or empty.
- A request sends `user-agent: grok-sdk/0.2.13 (php)` unless `default_headers` already sets `user-agent`.
- `xai-sdk-version` is `php/0.2.13` on every request. A value set in `default_headers` is replaced with that.

The TypeScript release also makes `@grok/sdk` the main npm package name and keeps `@xai-official/sdk` as a mirror with the same build and version (`package.json`, `scripts/prepare.mjs`, `scripts/rename-artifact.mjs`). This package has one Composer package, `tibor-src/grok-sdk-laravel`, so those publish scripts do not apply here.

Not part of the Laravel layer:

- `SDK_VERSION` lives in `grok-sdk-php`. This package does not set the version string.
- `Env::apiKey()` and the missing-key error live in `grok-sdk-php`. Laravel only forwards a non-empty `api_key` and otherwise lets the PHP client read the environment.
- Dual npm name `@grok/sdk` is TypeScript-only.
- Browser missing-key wording is TypeScript-only. PHP has no browser path.

## [0.2.12] - 2026-12-01

Require `tibor-src/xai-sdk-php` `^0.2.12`, in line with `@xai-official/sdk` 0.2.12. The previous Laravel release (`v0.2.11.1`) allowed `^0.2.11.1`. Use `v0.2.12`, not `0.2.11.1`. Published as `tibor-src/xai-sdk-laravel`.

- `TiborSrc\XaiSdkPhp\Grok` is an alias of `SpaceXSI`. The container binds one client under `SpaceXSI`, `Grok`, and the deprecated `SpaceXAI` keys. `TiborSrc\XaiSdkLaravel\Facades\Grok` resolves that same instance. `Grok` is not deprecated.
- `config/xai.php` reads `XAI_API_KEY`, then `GROK_API_KEY` if `XAI_API_KEY` is unset or empty. When `api_key` is empty, the PHP client reads those two variables in the same order. `XAI_API_KEY` is used when both are set. A non-empty `api_key` still overrides both. The missing-key error names both variables.
- A request sends `user-agent: xai-sdk/0.2.12 (php)` unless `default_headers` already sets `user-agent`.
- `xai-sdk-version` is `php/0.2.12` on every request. A value set in `default_headers` is replaced with that.

Not part of the Laravel layer:

- `SDK_VERSION` lives in `xai-sdk-php`. This package does not set the version string.
- `Env::apiKey()` and the missing-key error live in `xai-sdk-php`. Laravel only forwards a non-empty `api_key` and otherwise lets the PHP client read the environment.
- The TypeScript `Grok` export, `src/index.ts` re-export, and ESM/CJS package smoke (`scripts/test-package.mjs`) are Node packaging. This package is the Composer package `tibor-src/xai-sdk-laravel`. The PHP `class_alias`, the container alias, and the Laravel facade cover `Grok`.
- Dual npm name `@grok/sdk` is TypeScript-only. This package remains `tibor-src/xai-sdk-laravel`.
- Browser missing-key wording is TypeScript-only. PHP has no browser path.

## [0.2.11.1] - 2026-11-26

Require `tibor-src/xai-sdk-php` `^0.2.11.1`, in line with `@xai-official/sdk` 0.2.11. Packagist locked published `0.2.11` to the v0.2.10 commit, so this package requires the 0.2.11.1 subversion (the installable 0.2.11 port). The previous Laravel release (`v0.2.10`) allowed `^0.2.10`. `^0.2.11` is not used because it would allow that locked Packagist 0.2.11.

Config, the facades, and the service provider are unchanged. `xai-sdk-php` 0.2.11.1 adds no constructor options. These 0.2.11 behaviors are available on the resolved client:

- A request sends `user-agent: xai-sdk/0.2.11.1 (php)` unless `default_headers` already sets `user-agent`.
- `xai-sdk-version` is `php/0.2.11.1` on every request. A value set in `default_headers` is replaced with that.
- `voice->transcribe()` takes `redact` and `show_redacted_text`. `redact` is a list of groups (`pii`, `pci`, `phi`) or single types such as `ssn`, each sent as its own `redact` field. With `show_redacted_text` set to `true`, each redacted word has the original words in `redacted_text`. `KNOWN_TRANSCRIPTION_REDACTIONS` lists the groups this release names.
- `KNOWN_MODEL_IDS` no longer lists `grok-build-0.1`. It reached end of life on November 19, 2026. Any other string is still accepted as a model id.
- Resource methods that take an id (`files`, `batches`, `models`, `responses`, `videos`, and `voice`) throw a `TypeError` for an empty id, `"."`, or `".."` instead of sending the request.
- `responses->create()` without `stream`, and `$stream->done()` on a streaming response, return the completed response when the connection fails or is held open after the terminal event (`response.completed`, `response.failed`, or `response.incomplete`). Later events are not delivered.

Not part of the Laravel layer:

- `SDK_VERSION` lives in `xai-sdk-php`. This package does not set the version string. It is `0.2.11.1` so the installable port is distinct from Packagist's locked 0.2.11.
- Path-parameter validation, transcription redaction encoding, stream tail drain, `KNOWN_MODEL_IDS`, and `KNOWN_TRANSCRIPTION_REDACTIONS` live in `xai-sdk-php`. This package does not parse paths, form fields, or event streams and does not keep its own model list.
- The TypeScript release also stops request timeout and idle timers from keeping a Node.js process alive (`unref()`). PHP has no event loop, and curl timeouts do not keep a CLI process running after a request fails, so that change does not apply here.

## [0.2.10] - 2026-11-21

Require `tibor-src/xai-sdk-php` `^0.2.10`, in line with `@xai-official/sdk` 0.2.10. The previous Laravel release (`v0.2.9`) allowed `^0.2.9`.

Config, the facades, and the service provider are unchanged. `xai-sdk-php` 0.2.10 adds no constructor options. These 0.2.10 behaviors are available on the resolved client:

- A request sends `user-agent: xai-sdk/0.2.10 (php)` unless `default_headers` already sets `user-agent`.
- `xai-sdk-version` is `php/0.2.10` on every request. A value set in `default_headers` is replaced with that.

Not part of the Laravel layer:

- `SDK_VERSION` lives in `xai-sdk-php`. This package does not set the version string.
- The npm package `@grok/sdk`, its release workflow, artifact rename, and package smoke under both names are specific to the TypeScript release. This package is the Composer package `tibor-src/xai-sdk-laravel`.
- The Node.js version error no longer names the package. This package has no runtime version error. Composer enforces `php: ^8.2.0` before the library loads.

## [0.2.9] - 2026-11-20

Require `tibor-src/xai-sdk-php` `^0.2.9`, in line with `@xai-official/sdk` 0.2.9. The previous Laravel release (`v0.2.8`) allowed `^0.2.8`.

Config, the facades, and the service provider are unchanged. `xai-sdk-php` 0.2.9 adds no constructor options. These 0.2.9 behaviors are available on the resolved client:

- A streamed response keeps the fields of one SSE event together when the server ends lines with `\r\n`. A single `\r\n` is a line break, including when a chunk splits that `\r\n`. `\r` followed by `\r\n`, and `\n` followed by `\r\n`, still end an event. Bare `\r` and `\n` line endings are unchanged.
- `KNOWN_IMAGE_MODEL_IDS` lists `grok-imagine-image` and `grok-imagine-image-2.0`. `grok-imagine-image-quality` was retired on November 2, 2026 and is no longer in that list. Any other string is still accepted as an image model id. Use `grok-imagine-image-2.0` for new work.

Not part of the Laravel layer:

- The SSE parser and `KNOWN_IMAGE_MODEL_IDS` live in `xai-sdk-php`. This package does not parse event streams and does not keep its own model list.
- This package has no validation rules. `images->generate()` forwards the model id as given, including an id that is no longer in the known list.
- `KnownImageModelId` is a TypeScript union. The PHP client accepts any string at runtime, and the Laravel binding does the same.

## [0.2.8] - 2026-11-04

Require `tibor-src/xai-sdk-php` `^0.2.8`, in line with `@xai-official/sdk` 0.2.5 through 0.2.8. The previous Laravel release (`v0.2.4`) allowed `^0.2.4`.

The container now binds `TiborSrc\XaiSdkPhp\SpaceXSI`. `SpaceXAI` stays registered as an alias of that same instance, and `TiborSrc\XaiSdkLaravel\Facades\SpaceXAI` still resolves it. Prefer `SpaceXSI` and `TiborSrc\XaiSdkLaravel\Facades\SpaceXSI`. Client error messages start with `SpaceXSI:`.

These 0.2.5 to 0.2.8 behaviors are available on the resolved client:

- `responses->create()` `guidelines` use `nsfw`, `violence`, `profanity`, and `cyber`. `behavior` is `decline` for the first three and `allow` for `cyber` only. `sexual` is now `nsfw`. `self_harm`, `illicit`, and `offer_support` are gone; the API rejects them with `422`.
- `timeout` and `idle_timeout` from `config/xai.php`, and the `timeout` and `interval` of `videos->wait()` and `batches->wait()`, are capped at 24 hours. `0` or less for `timeout` or `idle_timeout` means 24 hours. A `wait()` timeout of `0` or less still expires at once.
- With `retry_before_output` set, a streamed response that drops after the `200` and before the first event byte is retried. The default remains off.
- `$response->watermarked` and `$stream->watermarked` follow the `x-watermark` header.
- `voice->transcribe()` accepts `webm`, `avi`, and `mov`.
- `incomplete_details.reason` can be `content_filter`. `temperature` and `top_p` are still sent as given.
- `xSearch()` handle lists accept up to 20 handles.

Not part of the Laravel layer:

- This package has no validation rules. The PHP client forwards guidelines, aspect ratios, model ids, transcription formats, sampling values, and handle lists as given.
- The retry itself, the 24-hour cap, watermark detection, and audio-format sniffing live in `xai-sdk-php`. Laravel only forwards `timeout`, `idle_timeout`, and `retry_before_output`.
- `ImageBackground` is in the API spec and no endpoint uses it, so no request or response changed.
- The minimatch pin in the TypeScript SDK is a Node dependency. It does not apply here.
- `web_search_options` is the chat-completions form of the live-search removal. The PHP client has no chat-completions resource, so the Laravel binding does not either.
- The 1000-tool limit and the 20-handle limit are API limits. Neither client enforces them.

## [0.2.4] - 2026-10-17

Require `tibor-src/xai-sdk-php` `^0.2.4`, in line with `@xai-official/sdk` 0.2.4. The previous Laravel release (`v0.2.1.1`) allowed `^0.2.1`.

The container binding still forwards request bodies to the PHP client. These 0.2.4 behaviors are available on the resolved `SpaceXAI` instance:

- `videos->generate()` `aspect_ratio` accepts `21:9` and `5:2`.
- `KNOWN_REALTIME_MODEL_IDS` includes `grok-voice-3.0` and `grok-voice-2.0`. `grok-voice-latest` points to `grok-voice-3.0`. `grok-voice-think-fast-2.0` is still accepted; a session that asks for it reports `grok-voice-2.0`.
- `responses->create()` accepts `guidelines`: per-category instructions for model output. Each entry is `['type' => 'policy', 'category' => ..., 'behavior' => ...]`, where `category` is `sexual`, `violence`, `self_harm`, `illicit`, or `profanity` and `behavior` is `decline` (any category) or `offer_support` (`self_harm` only). Each category may appear at most once.
- Live search is removed at the API. `search_parameters` fails with HTTP 410, and a tool with `type` `live_search` is rejected. Use `webSearch()` and `xSearch()`.
- A request may include up to 1000 tools.

Not part of the Laravel layer:

- Config, the facade, and the service provider are unchanged. `xai-sdk-php` 0.2.4 adds no constructor options.
- This package has no validation rules. The PHP client forwards aspect ratios, guidelines, and model ids as given.
- `web_search_options` is the chat-completions form of the live-search removal. The PHP client has no chat-completions resource, so the Laravel binding does not either.
- The 1000-tool limit is an API limit. Neither client enforces it.
