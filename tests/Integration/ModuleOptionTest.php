<?php

declare(strict_types=1);

use Konanyhin\ModularPest\Tests\Integration\ShopApp;

beforeEach(function (): void {
    $this->shop = ShopApp::fresh();
});

it('runs every test of the shop without --module', function (): void {
    // Act
    $result = $this->shop->pest('app-modules');

    // Assert
    expect($result->exitCode)->toBe(0, $result->output)
        ->and($result->output)->toContain('billing: ', 'catalog: ', 'orders: ', 'shared: ');
});

it('runs only the tests of the named module', function (string $module): void {
    // Act
    $result = $this->shop->pest('--module='.$module);

    // Assert
    $others = array_diff(['billing', 'catalog', 'orders', 'shared'], [$module]);
    expect($result->exitCode)->toBe(0, $result->output)
        ->and($result->output)->toContain($module.': ', '1 passed');

    foreach ($others as $other) {
        expect($result->output)->not->toContain($other.': ');
    }
})->with(['billing', 'catalog', 'orders', 'shared']);

it('runs several modules', function (): void {
    // Act
    $result = $this->shop->pest('--module=billing,orders');

    // Assert
    expect($result->exitCode)->toBe(0, $result->output)
        ->and($result->output)->toContain('billing: ', 'orders: ', '2 passed');
});

it('combines with --filter', function (): void {
    // Act
    $result = $this->shop->pest('--module=billing,orders', '--filter=places an order');

    // Assert
    expect($result->exitCode)->toBe(0, $result->output)
        ->and($result->output)->toContain('orders: ', '1 passed')
        ->not->toContain('billing: ');
});

it('runs one module in parallel', function (): void {
    // Act
    $result = $this->shop->pest('--module=billing', '--parallel');

    // Assert
    expect($result->exitCode)->toBe(0, $result->output)
        ->and($result->output)->toContain('1 passed');
});

it('fails when a test of the module fails', function (): void {
    // Arrange
    $this->shop->write('app-modules/billing/tests/Feature/BrokenTest.php', "<?php it('is broken', fn () => expect(1)->toBe(2));");

    // Act
    $billing = $this->shop->pest('--module=billing');
    $orders = $this->shop->pest('--module=orders');

    // Assert
    expect($billing->exitCode)->not->toBe(0)
        ->and($billing->output)->toContain('is broken')
        ->and($orders->exitCode)->toBe(0, $orders->output);
});

it('explains a wrong option', function (array $arguments, string $message): void {
    // Act
    $result = $this->shop->pest(...$arguments);

    // Assert
    expect($result->exitCode)->not->toBe(0)
        ->and($result->output)->toContain($message);
})->with([
    'unknown module' => [['--module=nope'], 'Module [nope] does not exist. Modules found: billing, catalog, orders, shared.'],
    'no value' => [['--module'], '--module needs the name of a module'],
    'several in parallel' => [['--module=billing,orders', '--parallel'], '--parallel can run one module at a time'],
]);

it('works with a module directory from an env() value', function (): void {
    // Arrange
    rename($this->shop->path.'/app-modules', $this->shop->path.'/modules');
    $this->shop->write('config/app-modules.php', "<?php return ['modules_directory' => env('MODULES_DIRECTORY', 'modules')];");

    // Act
    $result = $this->shop->pest('--module=nope');

    // Assert
    expect($result->output)->toContain('Modules found: billing, catalog, orders, shared.');
});

it('works with a module that make:module creates', function (): void {
    // Arrange
    $composer = file_get_contents($this->shop->path.'/composer.json');
    $made = $this->shop->artisan('make:module', 'inventory', '--accept-default-namespace');
    file_put_contents($this->shop->path.'/composer.json', $composer);
    $this->shop->write('app-modules/inventory/tests/Feature/StockTest.php', "<?php it('inventory: has stock', fn () => expect(app()->isBooted())->toBeTrue());");

    // Act
    $module = $this->shop->pest('--module=inventory');
    $arch = $this->shop->pest('tests/ArchTest.php');

    // Assert
    expect($made->exitCode)->toBe(0, $made->output)
        ->and($module->exitCode)->toBe(0, $module->output)
        ->and($module->output)->toContain('inventory: has stock')
        ->and($arch->exitCode)->toBe(0, $arch->output)
        ->and($arch->output)->toContain('inventory uses only the modules in its composer.json');
});

it('reads a config/app-modules.php that uses the helpers of Laravel', function (string ...$arguments): void {
    // Arrange
    $shop = ShopApp::fresh();
    $shop->write('config/app-modules.php', "<?php return ['modules_directory' => 'app-modules', 'stubs' => ['tests/Pest.php' => base_path('stubs/Pest.php')]];");

    // Act
    $result = $shop->pest(...$arguments);

    // Assert
    expect($result->exitCode)->toBe(0, $result->output);
})->with([
    'module option' => ['--module=billing'],
    'boundaries' => ['tests/ArchTest.php'],
]);
