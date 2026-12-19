# Upgrade from tibor-src/xai-sdk-laravel

`tibor-src/grok-sdk-laravel` is the successor to `tibor-src/xai-sdk-laravel`. Version numbers still follow `@grok/sdk` (`xai-org/xai-sdk-ts`). This first release is **v0.2.13**, matching `tibor-src/xai-sdk-laravel` v0.2.13 and `tibor-src/grok-sdk-php` v0.2.13.

The old GitHub repository and Composer package are not renamed. Install this package and switch your imports.

For the PHP client class and namespace mapping, see [`tibor-src/grok-sdk-php` UPGRADE.md](https://github.com/tibor-src/grok-sdk-php/blob/v0.2.13/UPGRADE.md).

## Install

```bash
composer require tibor-src/grok-sdk-laravel
composer remove tibor-src/xai-sdk-laravel
```

This package requires `tibor-src/grok-sdk-php` `^0.2.17`. Remove `tibor-src/xai-sdk-php` if Composer still has it after the swap.

## Mapping

| Old (`tibor-src/xai-sdk-laravel`) | New (`tibor-src/grok-sdk-laravel`) |
| --- | --- |
| Composer name `tibor-src/xai-sdk-laravel` | `tibor-src/grok-sdk-laravel` |
| Requires `tibor-src/xai-sdk-php` `^0.2.13` | Requires `tibor-src/grok-sdk-php` `^0.2.17` |
| Namespace `TiborSrc\XaiSdkLaravel` | `TiborSrc\GrokSdkLaravel` |
| `TiborSrc\XaiSdkLaravel\XaiSdkLaravelServiceProvider` | `TiborSrc\GrokSdkLaravel\GrokSdkLaravelServiceProvider` |
| `TiborSrc\XaiSdkLaravel\Facades\Grok` | `TiborSrc\GrokSdkLaravel\Facades\Grok` |
| `TiborSrc\XaiSdkLaravel\Facades\SpaceXSI` | **Not present.** Use `Facades\Grok`. |
| `TiborSrc\XaiSdkLaravel\Facades\SpaceXAI` (deprecated) | **Not present.** Use `Facades\Grok`. |
| Container binding `TiborSrc\XaiSdkPhp\SpaceXSI` (aliases `Grok`, `SpaceXAI`) | Container binding `TiborSrc\GrokSdkPhp\Grok` only |
| Config file `config/xai.php` | `config/grok.php` |
| Config key `xai` | `grok` |
| Publish tag `xai-config` | `grok-config` |
| Env `XAI_API_KEY` then `GROK_API_KEY` | Unchanged: `XAI_API_KEY` then `GROK_API_KEY` |

`SpaceXSI` and `SpaceXAI` facades and container aliases are **not** defined in this package. Resolve `TiborSrc\GrokSdkPhp\Grok` or `TiborSrc\GrokSdkLaravel\Facades\Grok`.

If you already published `config/xai.php`, publish the new file and copy any overrides:

```bash
php artisan vendor:publish --tag=grok-config
```

Then move values from `config/xai.php` into `config/grok.php` and delete the old file. `config('grok.api_key')` replaces `config('xai.api_key')`.

## Unchanged

- Env still reads `XAI_API_KEY` first, then `GROK_API_KEY`
- A non-empty `api_key` still overrides both environment variables
- The PHP client's default base URL is `https://api.grok.com/v1` from grok-sdk-php v0.2.17 (it was `https://api.x.ai/v1` through v0.2.16). Leave `config/grok.php` `base_url` null to use that default. Set `base_url` to `https://api.x.ai/v1` if you need the previous host. The realtime WebSocket then uses `wss://api.grok.com/v1/realtime` unless you override `base_url`.
- Request headers `xai-sdk-version` and `xai-sdk-language` keep those names, because the API expects them
