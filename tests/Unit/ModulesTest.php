<?php

declare(strict_types=1);

use Illuminate\Container\Container;
use Konanyhin\ModularPest\Exceptions\ModuleNotFoundException;
use Konanyhin\ModularPest\Module;
use Konanyhin\ModularPest\Modules;

it('reads every module with its path, namespace and required modules', function (): void {
    // Arrange
    $ordersPath = $this->createModule('orders');
    $billingPath = $this->createModule('billing', requires: ['orders']);

    // Act
    $modules = Modules::in($this->root);

    // Assert
    expect($modules->names())->toBe(['billing', 'orders'])
        ->and($modules->get('billing')->path)->toBe($billingPath)
        ->and($modules->get('billing')->namespace)->toBe('Modules\\Billing')
        ->and($modules->get('billing')->package)->toBe('modules/billing')
        ->and($modules->get('billing')->requires)->toBe(['orders'])
        ->and($modules->get('orders')->path)->toBe($ordersPath)
        ->and($modules->get('orders')->requires)->toBe([]);
});

it('ignores required packages that are not modules', function (): void {
    // Arrange
    $this->createModule('billing');
    $this->writeFile('app-modules/billing/composer.json', json_encode([
        'name' => 'modules/billing',
        'require' => ['php' => '^8.3', 'stripe/stripe-php' => '^1.0'],
        'autoload' => ['psr-4' => ['Modules\\Billing\\' => 'src/']],
    ], JSON_THROW_ON_ERROR));

    // Act
    $modules = Modules::in($this->root);

    // Assert
    expect($modules->get('billing')->requires)->toBe([]);
});

it('reads the modules directory from the published config', function (): void {
    // Arrange
    $this->writeFile('config/app-modules.php', "<?php return ['modules_directory' => 'modules'];");
    $this->createModule('billing', directory: 'modules');
    $this->createModule('ignored', directory: 'app-modules');

    // Act
    $modules = Modules::in($this->root);

    // Assert
    expect($modules->names())->toBe(['billing']);
});

it('reads a config that uses the helpers of Laravel before Laravel boots', function (): void {
    // Arrange
    $this->writeFile('config/app-modules.php', "<?php return ['modules_directory' => 'modules', 'stubs' => ['tests/Pest.php' => base_path('stubs/Pest.php')]];");
    $this->createModule('billing', directory: 'modules');
    $app = Container::getInstance();
    $notBooted = Container::setInstance(new Container);

    // Act
    try {
        $names = Modules::in($this->root)->names();
        $containerAfterwards = Container::getInstance();
    } finally {
        Container::setInstance($app);
    }

    // Assert
    expect($names)->toBe(['billing'])
        ->and($containerAfterwards)->toBe($notBooted);
});

it('falls back to app-modules when the published config does not set a directory', function (): void {
    // Arrange
    $this->writeFile('config/app-modules.php', "<?php return ['modules_namespace' => 'Modules'];");
    $this->createModule('billing');

    // Act
    $modules = Modules::in($this->root);

    // Assert
    expect($modules->names())->toBe(['billing']);
});

it('takes the first namespace, or the one that contains it', function (array $namespaces): void {
    // Arrange
    $this->writeFile('app-modules/billing/composer.json', json_encode([
        'name' => 'modules/billing',
        'autoload' => ['psr-4' => $namespaces],
    ], JSON_THROW_ON_ERROR));

    // Act
    $modules = Modules::in($this->root);

    // Assert
    expect($modules->get('billing')->namespace)->toBe('Modules\\Billing');
})->with([
    'another, shorter namespace' => [['Modules\\Billing\\' => 'src/', 'Legacy\\' => 'legacy/']],
    'the tests first' => [['Modules\\Billing\\Tests\\' => 'tests/', 'Legacy\\' => 'legacy/', 'Modules\\Billing\\' => 'src/']],
    'a namespace that only starts the same' => [['Modules\\Billing\\' => 'src/', 'Modules\\Bill\\' => 'legacy/']],
]);

it('skips a package without a PSR-4 namespace', function (): void {
    // Arrange
    $this->createModule('billing');
    $this->writeFile('app-modules/assets/composer.json', '{"name": "modules/assets"}');

    // Act
    $modules = Modules::in($this->root);

    // Assert
    expect($modules->names())->toBe(['billing']);
});

it('has no modules when the directory does not exist', function (): void {
    // Act
    $modules = Modules::in($this->root);

    // Assert
    expect($modules->names())->toBe([])
        ->and($modules->all())->toBe([]);
});

it('names the known modules when a module does not exist', function (): void {
    // Arrange
    $this->createModule('billing');
    $this->createModule('orders');
    $modules = Modules::in($this->root);

    // Act & Assert
    expect(fn (): Module => $modules->get('biling'))
        ->toThrow(ModuleNotFoundException::class, 'Module [biling] does not exist. Modules found: billing, orders.');
});

it('reports the file when a composer.json is invalid', function (): void {
    // Arrange
    $this->writeFile('app-modules/billing/composer.json', '{broken');

    // Act & Assert
    expect(fn (): Modules => Modules::in($this->root))
        ->toThrow(RuntimeException::class, 'app-modules/billing/composer.json');
});
