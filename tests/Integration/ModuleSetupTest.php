<?php

declare(strict_types=1);

use Konanyhin\ModularPest\Tests\Integration\ShopApp;

beforeEach(function (): void {
    $this->shop = ShopApp::fresh();
    $this->shop->write('tests/Pest.php', <<<'PHP'
        <?php

        use Illuminate\Foundation\Testing\RefreshDatabase;
        use Tests\TestCase;

        use function Konanyhin\ModularPest\modules;

        modules(TestCase::class, RefreshDatabase::class);
        PHP);

    // Gives a module its own test case, group and function, and a test that uses all of them.
    $this->customize = function (string $module): void {
        $name = ucfirst($module);

        $this->shop->write("app-modules/{$module}/tests/TestCase.php", <<<PHP
            <?php

            namespace Modules\\{$name}\\Tests;

            use Illuminate\\Foundation\\Testing\\RefreshDatabase;

            abstract class TestCase extends \\Tests\\TestCase
            {
                use RefreshDatabase;

                public function owner(): string
                {
                    return '{$module}';
                }
            }
            PHP);
        $this->shop->write("app-modules/{$module}/tests/Pest.php", <<<PHP
            <?php

            pest()->extend(Modules\\{$name}\\Tests\\TestCase::class)->group('{$module}-group');

            function {$module}Helper(): string
            {
                return '{$module} helper';
            }
            PHP);
        $this->shop->write("app-modules/{$module}/tests/Feature/OwnSetupTest.php", <<<PHP
            <?php

            it('{$module}: has its own setup', function (): void {
                expect(\$this->owner())->toBe('{$module}')
                    ->and({$module}Helper())->toBe('{$module} helper');
            });
            PHP);
    };
});

it('gives the root setup to modules without their own Pest.php', function (): void {
    // Act
    $result = $this->shop->pest('app-modules');

    // Assert
    expect($result->exitCode)->toBe(0, $result->output)
        ->and($result->output)->toContain('billing: ', 'catalog: ', 'orders: ', 'shared: ', '4 passed');
});

it('uses the Pest.php of each module that has one', function (): void {
    // Arrange
    ($this->customize)('billing');
    ($this->customize)('orders');

    // Act
    $result = $this->shop->pest('app-modules');

    // Assert
    expect($result->exitCode)->toBe(0, $result->output)
        ->and($result->output)->toContain('billing: has its own setup', 'orders: has its own setup', '6 passed');
});

it('works when every module has its own Pest.php', function (): void {
    // Arrange
    array_map($this->customize, ['billing', 'catalog', 'orders', 'shared']);

    // Act
    $result = $this->shop->pest('app-modules');

    // Assert
    expect($result->exitCode)->toBe(0, $result->output)
        ->and($result->output)->toContain('8 passed');
});

it('uses the Pest.php of a module with --module', function (string ...$arguments): void {
    // Arrange
    ($this->customize)('billing');

    // Act
    $result = $this->shop->pest('--module=billing', ...$arguments);

    // Assert
    expect($result->exitCode)->toBe(0, $result->output)
        ->and($result->output)->toContain('2 passed');
})->with([
    'one process' => [],
    'in parallel' => ['--parallel'],
]);

it('puts all tests of a module in the group of its Pest.php', function (): void {
    // Arrange
    ($this->customize)('billing');

    // Act
    $result = $this->shop->pest('app-modules', '--group=billing-group');

    // Assert
    expect($result->exitCode)->toBe(0, $result->output)
        ->and($result->output)->toContain('billing: has its own setup', '2 passed')
        ->and($result->output)->not->toContain('orders: ');
});

it('chains like pest()->extend() for the modules without their own Pest.php', function (): void {
    // Arrange
    ($this->customize)('billing');
    $this->shop->write('tests/Pest.php', <<<'PHP'
        <?php

        use function Konanyhin\ModularPest\modules;

        modules(Tests\TestCase::class)
            ->use(Illuminate\Foundation\Testing\RefreshDatabase::class)
            ->group('root-group');
        PHP);

    // Act
    $result = $this->shop->pest('app-modules', '--group=root-group');

    // Assert
    expect($result->exitCode)->toBe(0, $result->output)
        ->and($result->output)->toContain('catalog: ', 'orders: ', 'shared: ', '3 passed')
        ->and($result->output)->not->toContain('billing: ');
});

it('keeps the setup of a module in a custom modules directory', function (): void {
    // Arrange
    $this->shop->write('config/app-modules.php', "<?php return ['modules_directory' => 'modules'];");
    $this->shop->write('modules/inventory/composer.json', '{"name": "modules/inventory", "autoload": {"psr-4": {"Modules\\\\Inventory\\\\": "src/"}}}');
    $this->shop->write('modules/inventory/tests/Pest.php', "<?php pest()->extend(Tests\TestCase::class)->group('inventory');");
    $this->shop->write('modules/inventory/tests/StockTest.php', "<?php it('inventory: boots the app', fn () => expect(app()->isBooted())->toBeTrue());");

    // Act
    $result = $this->shop->pest('--module=inventory', '--group=inventory');

    // Assert
    expect($result->exitCode)->toBe(0, $result->output)
        ->and($result->output)->toContain('1 passed');
});

it('ignores a module without tests', function (): void {
    // Arrange
    $this->shop->write('app-modules/empty/composer.json', '{"name": "modules/empty", "autoload": {"psr-4": {"Modules\\\\Empty\\\\": "src/"}}}');

    // Act
    $result = $this->shop->pest('app-modules');

    // Assert
    expect($result->exitCode)->toBe(0, $result->output)
        ->and($result->output)->toContain('4 passed');
});

it('resolves the paths in the Pest.php of a module from the tests folder of that module', function (): void {
    // Arrange
    ($this->customize)('billing');
    $this->shop->write('app-modules/billing/tests/Pest.php', <<<'PHP'
        <?php

        pest()->extend(Modules\Billing\Tests\TestCase::class)->group('billing-feature')->in('Feature');

        function billingHelper(): string
        {
            return 'billing helper';
        }
        PHP);
    $this->shop->write('app-modules/billing/tests/Unit/PlainTest.php', "<?php it('billing: is a plain unit test', fn () => expect(\$this)->not->toBeInstanceOf(Tests\TestCase::class));");
    $this->shop->write('tests/Feature/AppTest.php', "<?php it('app: keeps its own setup', fn () => expect(\$this)->not->toBeInstanceOf(Modules\Billing\Tests\TestCase::class));");

    // Act
    $all = $this->shop->pest('app-modules/billing/tests', 'tests/Feature');
    $feature = $this->shop->pest('app-modules/billing/tests', 'tests/Feature', '--group=billing-feature');

    // Assert
    expect($all->exitCode)->toBe(0, $all->output)
        ->and($all->output)->toContain('billing: is a plain unit test', 'app: keeps its own setup', '4 passed')
        ->and($feature->output)->toContain('2 passed')
        ->and($feature->output)->not->toContain('app: ', 'plain unit test');
});

it('creates a working test setup with make:module and the stubs, as in the README', function (): void {
    // Arrange
    preg_match("/^'stubs' => \[.*?^\],$/ms", (string) file_get_contents(dirname(__DIR__, 2).'/README.md'), $stubs);
    $this->shop->write('config/app-modules.php', "<?php return ['modules_namespace' => 'Modules', 'modules_directory' => 'app-modules', {$stubs[0]}];");
    $made = $this->shop->artisan('make:module', 'stock', '--no-interaction');
    $this->shop->write('app-modules/stock/tests/Feature/StockTest.php', "<?php it('stock: has its own setup', fn () => expect(\$this)->toBeInstanceOf(Modules\Stock\Tests\TestCase::class)->and(app()->isBooted())->toBeTrue());");
    // Stands in for [composer update modules/stock], which makes the class of the module loadable.
    $this->shop->write('tests/Pest.php', <<<'PHP'
        <?php

        require_once __DIR__.'/../app-modules/stock/tests/TestCase.php';

        Konanyhin\ModularPest\modules(Tests\TestCase::class);
        PHP);

    // Act
    $result = $this->shop->pest('--module=stock', '--group=stock');

    // Assert
    expect($made->exitCode)->toBe(0, $made->output)
        ->and($result->exitCode)->toBe(0, $result->output)
        ->and($result->output)->toContain('stock: has its own setup', '1 passed');
});

it('publishes the stubs, so an app can use its own copies', function (): void {
    // Arrange
    $published = $this->shop->artisan('vendor:publish', '--tag=modular-pest-stubs');
    $this->shop->write('stubs/app-modules/Pest.stub', '<?php // customized for StubModuleName');
    $this->shop->write('config/app-modules.php', "<?php return ['modules_namespace' => 'Modules', 'modules_directory' => 'app-modules', 'stubs' => [
        'tests/Pest.php' => base_path('stubs/app-modules/Pest.stub'),
        'tests/TestCase.php' => base_path('stubs/app-modules/TestCase.stub'),
    ]];");

    // Act
    $made = $this->shop->artisan('make:module', 'stock', '--no-interaction');

    // Assert
    expect($published->exitCode)->toBe(0, $published->output)
        ->and($made->exitCode)->toBe(0, $made->output)
        ->and(file_get_contents($this->shop->path.'/app-modules/stock/tests/Pest.php'))->toBe('<?php // customized for stock')
        ->and(file_get_contents($this->shop->path.'/app-modules/stock/tests/TestCase.php'))->toContain('namespace Modules\Stock\Tests;');
});
