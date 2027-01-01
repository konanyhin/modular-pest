<?php

declare(strict_types=1);

use Illuminate\Support\ServiceProvider;
use InterNACHI\Modular\Support\ModularServiceProvider;
use Konanyhin\ModularPest\ModularPestServiceProvider;

beforeEach(function (): void {
    $this->app->setBasePath($this->root);
    $this->app->register(ModularServiceProvider::class);
    $this->writeFile('composer.json', '{"name": "acme/shop", "require": {}}');
});

it('leaves make:module as it is', function (): void {
    // Act
    $this->artisan('make:module', ['name' => 'stock', '--accept-default-namespace' => true])->assertSuccessful();

    // Assert
    $tests = $this->root.'/app-modules/stock/tests';
    expect($tests.'/.gitkeep')->toBeFile()
        ->and($tests.'/Pest.php')->not->toBeFile()
        ->and($tests.'/TestCase.php')->not->toBeFile();
});

it('offers its stubs to vendor:publish', function (): void {
    // Act
    $paths = ServiceProvider::pathsToPublish(ModularPestServiceProvider::class, 'modular-pest-stubs');

    // Assert
    expect($paths)->toHaveCount(1)
        ->and(array_key_first($paths).'/Pest.stub')->toBeFile()
        ->and(array_key_first($paths).'/TestCase.stub')->toBeFile()
        ->and(array_values($paths)[0])->toEndWith('/stubs/app-modules');
});

it('has stubs that make:module can use', function (): void {
    // Arrange
    $stubs = dirname(__DIR__, 2).'/stubs';
    config([
        'app-modules.tests_base' => 'Tests\ModuleTestCase',
        'app-modules.stubs' => ['tests/Pest.php' => $stubs.'/Pest.stub', 'tests/TestCase.php' => $stubs.'/TestCase.stub'],
    ]);

    // Act
    $this->artisan('make:module', ['name' => 'StockRoom', '--accept-default-namespace' => true])->assertSuccessful();

    // Assert
    $tests = $this->root.'/app-modules/stock-room/tests';
    expect(file_get_contents($tests.'/Pest.php'))
        ->toContain('use Modules\StockRoom\Tests\TestCase;', "pest()->extend(TestCase::class)->in('Feature');", "pest()->group('stock-room');")
        ->and(file_get_contents($tests.'/TestCase.php'))
        ->toContain('namespace Modules\StockRoom\Tests;', 'abstract class TestCase extends \Tests\ModuleTestCase');
});
