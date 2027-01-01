<?php

declare(strict_types=1);

use Konanyhin\ModularPest\Tests\Integration\ShopApp;

beforeEach(function (): void {
    $this->shop = ShopApp::fresh();
});

it('has nothing to add to the healthy shop', function (): void {
    // Act
    $result = $this->shop->artisan('modules:sync-requires');

    // Assert
    expect($result->exitCode)->toBe(0, $result->output)
        ->and($result->output)->toContain('Every module already requires the modules it uses');
});

it('rebuilds the exact requirements of the shop from its code', function (): void {
    // Arrange
    foreach (['billing', 'catalog', 'orders', 'shared'] as $module) {
        $this->shop->setRequires($module, []);
    }

    // Act
    $sync = $this->shop->artisan('modules:sync-requires');
    $arch = $this->shop->pest('tests/ArchTest.php');

    // Assert
    expect($sync->exitCode)->toBe(0, $sync->output)
        ->and($this->shop->requires('billing'))->toBe(['modules/orders'])
        ->and($this->shop->requires('orders'))->toBe(['modules/catalog', 'modules/shared'])
        ->and($this->shop->requires('catalog'))->toBe([])
        ->and($this->shop->requires('shared'))->toBe([])
        ->and($arch->exitCode)->toBe(0, $arch->output);
});

it('changes nothing with --dry-run', function (): void {
    // Arrange
    $this->shop->setRequires('billing', []);

    // Act
    $result = $this->shop->artisan('modules:sync-requires', '--dry-run');

    // Assert
    expect($result->output)->toContain('billing would require orders')
        ->and($this->shop->requires('billing'))->toBe([]);
});
