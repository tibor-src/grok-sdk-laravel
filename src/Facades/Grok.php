<?php

declare(strict_types=1);

namespace TiborSrc\GrokSdkLaravel\Facades;

use Illuminate\Support\Facades\Facade;
use TiborSrc\GrokSdkPhp\Grok as GrokClient;

/**
 * @see GrokClient
 */
final class Grok extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return GrokClient::class;
    }
}
