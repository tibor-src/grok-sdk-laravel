<?php

declare(strict_types=1);

it('requires laravel 12 or 13 and drops laravel 11 from composer', function () {
    $composer = json_decode((string) file_get_contents(dirname(__DIR__).'/composer.json'), true, 512, JSON_THROW_ON_ERROR);
    $testbench = $composer['require-dev']['orchestra/testbench'];

    expect($composer['require']['illuminate/support'])->toBe('^12.56.0 || ^13.23.0')
        ->and($composer['conflict']['laravel/framework'])->toBe('<12.56.0 || >=14.0.0')
        ->and($testbench)->not->toContain('^9.');
});

it('does not run laravel 11 in the tests workflow', function () {
    $workflow = (string) file_get_contents(dirname(__DIR__).'/.github/workflows/tests.yml');

    expect($workflow)->toContain("laravel: ['12.69', '13.32']")
        ->and($workflow)->not->toContain('11.56')
        ->and($workflow)->not->toContain('11.*) testbench');
});
