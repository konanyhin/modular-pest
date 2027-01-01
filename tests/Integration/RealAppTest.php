<?php

declare(strict_types=1);

use Illuminate\Filesystem\Filesystem;
use Symfony\Component\Process\Process;

/**
 * Installs the package in a new Laravel app, once for the whole file.
 */
function realApp(): string
{
    static $app = null;

    if (is_string($app)) {
        return $app;
    }

    $app = sys_get_temp_dir().'/modular-pest-app-'.bin2hex(random_bytes(6));
    register_shutdown_function(static fn (): bool => (new Filesystem)->deleteDirectory($app));

    $run = static fn (array $command, ?string $directory = null): Process => (new Process($command, $directory, timeout: 300))->mustRun();

    $run(['composer', 'create-project', 'laravel/laravel:'.(getenv('LARAVEL_VERSION') ?: '13.*'), $app, '--no-install', '--no-scripts', '--no-interaction']);

    $composer = json_decode((string) file_get_contents($app.'/composer.json'), true);
    unset($composer['require-dev']['phpunit/phpunit']);
    $composer['require']['internachi/modular'] = '^3.0';
    $composer['require-dev']['konanyhin/modular-pest'] = '*';
    $composer['require-dev']['pestphp/pest-plugin-laravel'] = '*';
    $composer['config']['allow-plugins']['pestphp/pest-plugin'] = true;
    $composer['repositories'] = [
        ['type' => 'path', 'url' => dirname(__DIR__, 2), 'options' => ['symlink' => false, 'versions' => ['konanyhin/modular-pest' => '1.0.0']]],
        ['type' => 'path', 'url' => 'app-modules/*'],
    ];
    $composer['require'] += ['modules/billing' => '*', 'modules/orders' => '*'];
    file_put_contents($app.'/composer.json', json_encode($composer, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

    $files = [
        'app-modules/orders/composer.json' => '{"name": "modules/orders", "version": "1.0", "require": {}, "autoload": {"psr-4": {"Modules\\\\Orders\\\\": "src/"}}}',
        'app-modules/orders/src/Contracts/Orders.php' => '<?php namespace Modules\Orders\Contracts; interface Orders {}',
        'app-modules/orders/tests/Feature/OrdersTest.php' => "<?php it('tests orders', fn () => expect(app()->isBooted())->toBeTrue());",
        'app-modules/billing/composer.json' => '{"name": "modules/billing", "version": "1.0", "require": {}, "autoload": {"psr-4": {"Modules\\\\Billing\\\\": "src/"}}}',
        'app-modules/billing/src/Actions/Charge.php' => '<?php namespace Modules\Billing\Actions; class Charge { public function handle(\Modules\Orders\Contracts\Orders $orders) {} }',
        'app-modules/billing/tests/Feature/BillingTest.php' => "<?php it('tests billing', fn () => expect(app()->isBooted())->toBeTrue());",
        'tests/Pest.php' => "<?php pest()->extend(Tests\\TestCase::class)->in('Feature', '../app-modules/*/tests');",
        'tests/ArchTest.php' => '<?php Konanyhin\ModularPest\boundaries();',
        '.env' => 'APP_KEY=base64:'.base64_encode(random_bytes(32))."\n",
    ];

    foreach ($files as $path => $contents) {
        (new Filesystem)->ensureDirectoryExists(dirname("{$app}/{$path}"));
        file_put_contents("{$app}/{$path}", $contents);
    }

    $run(['composer', 'update', '--no-interaction', '--no-progress', '--prefer-dist'], $app);
    // Composer skips its plugins when it runs as root without a terminal.
    $run(['composer', 'pest:dump-plugins', '--no-interaction'], $app);

    return $app;
}

/**
 * @return array{int, string}
 */
function runInRealApp(string ...$command): array
{
    // Pest's own variables must not leak into the other Pest process, and PAO shortens the output for agents.
    $process = new Process([PHP_BINARY, ...$command], realApp(), ['PAO_DISABLE' => '1', 'PEST_PARALLEL' => false, 'XDEBUG_MODE' => 'off'], timeout: 120);
    $process->run();

    return [(int) $process->getExitCode(), $process->getOutput().$process->getErrorOutput()];
}

it('runs the tests of one module only', function (): void {
    // Act
    [$exitCode, $output] = runInRealApp('vendor/bin/pest', '--module=billing');

    // Assert
    expect($exitCode)->toBe(0, $output)
        ->and($output)->toContain('tests billing')
        ->not->toContain('tests orders');
});

it('runs the tests of several modules', function (): void {
    // Act
    [$exitCode, $output] = runInRealApp('vendor/bin/pest', '--module=billing,orders');

    // Assert
    expect($exitCode)->toBe(0, $output)
        ->and($output)->toContain('2 passed');
});

it('runs the tests of one module in parallel', function (): void {
    // Act
    [$exitCode, $output] = runInRealApp('vendor/bin/pest', '--module=billing', '--parallel');

    // Assert
    expect($exitCode)->toBe(0, $output)
        ->and($output)->toContain('1 passed');
});

it('stops with a clear message for an unknown module', function (): void {
    // Act
    [$exitCode, $output] = runInRealApp('vendor/bin/pest', '--module=nope');

    // Assert
    expect($exitCode)->not->toBe(0)
        ->and($output)->toContain('Module [nope] does not exist. Modules found: billing, orders.');
});

it('reports a broken boundary, and passes after modules:sync-requires', function (): void {
    // Act
    [$exitCodeBefore, $before] = runInRealApp('vendor/bin/pest', 'tests/ArchTest.php', '--fail-on-risky');
    [$exitCodeSync, $sync] = runInRealApp('artisan', 'modules:sync-requires');
    [$exitCodeAfter, $after] = runInRealApp('vendor/bin/pest', 'tests/ArchTest.php', '--fail-on-risky');

    // Assert
    expect($exitCodeBefore)->not->toBe(0)
        ->and($before)->toContain('billing may not depend on orders')
        ->and($exitCodeSync)->toBe(0, $sync)
        ->and($sync)->toContain('billing now requires orders')
        ->and($exitCodeAfter)->toBe(0, $after)
        ->and($after)->toContain('3 passed');
});
