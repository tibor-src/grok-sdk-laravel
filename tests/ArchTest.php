<?php

declare(strict_types=1);

use TiborSrc\GrokSdkLaravel\Facades\Grok;

arch()->preset()->php();

arch()->preset()->security();

// Laravel's Facade contract requires a protected getFacadeAccessor().
arch()->preset()->strict()->ignoring([
    Grok::class,
]);

arch('package')
    ->expect('TiborSrc\GrokSdkLaravel')
    ->toUseStrictTypes()
    ->not->toUse(['dd', 'ddd', 'dump', 'env', 'exit', 'ray']);
