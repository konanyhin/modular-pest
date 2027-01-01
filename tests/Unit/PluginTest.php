<?php

declare(strict_types=1);

use Konanyhin\ModularPest\Exceptions\ModuleNotFoundException;
use Konanyhin\ModularPest\Exceptions\ModuleOptionException;
use Konanyhin\ModularPest\Plugin;
use Pest\TestSuite;

beforeEach(function (): void {
    $this->billingTests = $this->createModule('billing', files: ['tests/Feature/BillingTest.php' => '<?php']).'/tests';
    $this->ordersTests = $this->createModule('orders', files: ['tests/Feature/OrdersTest.php' => '<?php']).'/tests';
    $this->plugin = new Plugin(new TestSuite($this->root, 'tests'));
});

it('leaves the arguments alone without --module', function (): void {
    // Act
    $arguments = $this->plugin->handleArguments(['pest', '--filter=billing', 'tests/Unit']);

    // Assert
    expect($arguments)->toBe(['pest', '--filter=billing', 'tests/Unit']);
});

it('replaces --module with the tests folder of each module', function (array $options, array $expected): void {
    // Act
    $arguments = $this->plugin->handleArguments(['pest', ...$options, '--bail']);

    // Assert
    $paths = array_map(fn (string $property): string => $this->{$property}, $expected);
    expect($arguments)->toBe(['pest', '--bail', ...$paths]);
})->with([
    'equals sign' => [['--module=billing'], ['billingTests']],
    'separate value' => [['--module', 'billing'], ['billingTests']],
    'comma separated' => [['--module=billing,orders'], ['billingTests', 'ordersTests']],
    'spaces around names' => [['--module=billing, orders'], ['billingTests', 'ordersTests']],
    'repeated option' => [['--module=billing', '--module=orders'], ['billingTests', 'ordersTests']],
    'repeated module' => [['--module=billing,billing'], ['billingTests']],
]);

it('fails for a module that does not exist', function (): void {
    // Act & Assert
    expect(fn () => $this->plugin->handleArguments(['pest', '--module=nope']))
        ->toThrow(ModuleNotFoundException::class, 'nope');
});

it('fails for --module without a value', function (array $options): void {
    // Act & Assert
    expect(fn () => $this->plugin->handleArguments(['pest', ...$options]))
        ->toThrow(ModuleOptionException::class, '--module needs the name of a module');
})->with([
    'no value' => [['--module']],
    'empty value' => [['--module=']],
    'another option instead of a value' => [['--module', '--bail']],
]);

it('fails for a module without a tests folder instead of running the whole suite', function (): void {
    // Arrange
    $this->createModule('shared');

    // Act & Assert
    expect(fn () => $this->plugin->handleArguments(['pest', '--module=shared']))
        ->toThrow(ModuleOptionException::class, 'Module [shared] has no tests folder');
});

it('fails for several modules in parallel, because ParaTest accepts one path', function (string $parallel): void {
    // Act & Assert
    expect(fn () => $this->plugin->handleArguments(['pest', '--module=billing,orders', $parallel]))
        ->toThrow(ModuleOptionException::class, '--parallel can run one module at a time');
})->with(['--parallel', '-p']);

it('accepts one module in parallel', function (): void {
    // Act
    $arguments = $this->plugin->handleArguments(['pest', '--module=billing', '--parallel']);

    // Assert
    expect($arguments)->toBe(['pest', '--parallel', $this->billingTests]);
});
