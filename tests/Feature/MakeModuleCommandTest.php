<?php

declare(strict_types=1);

use InterNACHI\Modular\Support\ModularServiceProvider;

beforeEach(function (): void {
    $this->app->setBasePath($this->root);
    $this->app->register(ModularServiceProvider::class);
    $this->writeFile('composer.json', '{"name": "acme/shop", "require": {}}');
});

it('gives a new module its own Pest.php and test case', function (): void {
    // Act
    $this->artisan('make:module', ['name' => 'StockRoom', '--accept-default-namespace' => true])->assertSuccessful();

    // Assert
    $module = $this->root.'/app-modules/stock-room';
    expect(file_get_contents($module.'/tests/Pest.php'))
        ->toContain('use Modules\StockRoom\Tests\TestCase;', "pest()->extend(TestCase::class)->group('stock-room');")
        ->and(file_get_contents($module.'/tests/TestCase.php'))
        ->toContain('namespace Modules\StockRoom\Tests;', 'abstract class TestCase extends \Tests\TestCase')
        ->and($module.'/tests/.gitkeep')->not->toBeFile()
        ->and($module.'/composer.json')->toBeFile()
        ->and($module.'/src/Providers/StockRoomServiceProvider.php')->toBeFile();
});

it('extends the test case from the config of internachi/modular', function (): void {
    // Arrange
    config(['app-modules.tests_base' => 'Tests\ModuleTestCase']);

    // Act
    $this->artisan('make:module', ['name' => 'stock', '--accept-default-namespace' => true])->assertSuccessful();

    // Assert
    expect(file_get_contents($this->root.'/app-modules/stock/tests/TestCase.php'))->toContain('extends \Tests\ModuleTestCase');
});

it('writes only the stubs that the app lists itself', function (): void {
    // Arrange
    $this->writeFile('stubs/Pest.php', '<?php // own stub');
    config(['app-modules.stubs' => ['tests/Pest.php' => $this->root.'/stubs/Pest.php']]);

    // Act
    $this->artisan('make:module', ['name' => 'stock', '--accept-default-namespace' => true])->assertSuccessful();

    // Assert
    expect(file_get_contents($this->root.'/app-modules/stock/tests/Pest.php'))->toBe('<?php // own stub')
        ->and($this->root.'/app-modules/stock/tests/TestCase.php')->not->toBeFile();
});
