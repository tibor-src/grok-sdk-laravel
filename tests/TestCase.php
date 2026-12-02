<?php

declare(strict_types=1);

namespace TiborSrc\GrokSdkLaravel\Tests;

use Illuminate\Foundation\Application;
use Orchestra\Testbench\TestCase as Orchestra;
use TiborSrc\GrokSdkLaravel\GrokSdkLaravelServiceProvider;

abstract class TestCase extends Orchestra
{
    /**
     * @param  Application  $app
     * @return array<int, class-string>
     */
    protected function getPackageProviders($app): array
    {
        return [GrokSdkLaravelServiceProvider::class];
    }

    /**
     * @param  Application  $app
     */
    protected function defineEnvironment($app): void
    {
        $app['config']->set('grok.api_key', 'test-key');
    }
}
