<?php

declare(strict_types=1);

use Konanyhin\ModularPest\Modules;

beforeEach(function (): void {
    $this->app->setBasePath($this->root);
});

it('adds each used module to the require section', function (): void {
    // Arrange
    $this->createModule('orders', files: ['src/Models/Order.php' => '<?php namespace Modules\Orders\Models; class Order {}']);
    $this->createModule('billing', files: ['src/Actions/Act.php' => $this->actionUsing('billing', 'Modules\Orders\Models\Order')]);

    // Act
    $this->artisan('modules:sync-requires')
        ->expectsOutputToContain('billing now requires orders')
        ->expectsOutputToContain('composer update')
        ->assertSuccessful();

    // Assert
    $modules = Modules::in($this->root);
    expect($modules->get('billing')->requires)->toBe(['orders'])
        ->and($modules->get('orders')->requires)->toBe([]);
});

it('keeps existing requirements and the formatting of composer.json', function (): void {
    // Arrange
    $this->createModule('orders', files: ['src/Models/Order.php' => '<?php namespace Modules\Orders\Models; class Order {}']);
    $this->createModule('billing', files: ['src/Actions/Act.php' => $this->actionUsing('billing', 'Modules\Orders\Models\Order')]);
    $this->writeFile('app-modules/billing/composer.json', <<<'JSON'
        {
        	"name": "modules/billing",
        	"require": {
        		"php": "^8.3"
        	},
        	"autoload": {
        		"psr-4": {
        			"Modules\\Billing\\": "src/"
        		}
        	}
        }

        JSON);

    // Act
    $this->artisan('modules:sync-requires')->assertSuccessful();

    // Assert
    expect(file_get_contents($this->root.'/app-modules/billing/composer.json'))->toBe(<<<'JSON'
        {
        	"name": "modules/billing",
        	"require": {
        		"php": "^8.3",
        		"modules/orders": "*"
        	},
        	"autoload": {
        		"psr-4": {
        			"Modules\\Billing\\": "src/"
        		}
        	}
        }

        JSON);
});

it('writes nothing with --dry-run', function (): void {
    // Arrange
    $this->createModule('orders', files: ['src/Models/Order.php' => '<?php namespace Modules\Orders\Models; class Order {}']);
    $this->createModule('billing', files: ['src/Actions/Act.php' => $this->actionUsing('billing', 'Modules\Orders\Models\Order')]);

    // Act
    $this->artisan('modules:sync-requires', ['--dry-run' => true])
        ->expectsOutputToContain('billing would require orders')
        ->assertSuccessful();

    // Assert
    expect(Modules::in($this->root)->get('billing')->requires)->toBe([]);
});

it('keeps a required module that is not used in PHP code', function (): void {
    // Arrange
    $this->createModule('orders');
    $this->createModule('billing', requires: ['orders']);

    // Act
    $this->artisan('modules:sync-requires')
        ->expectsOutputToContain('Every module already requires the modules it uses')
        ->assertSuccessful();

    // Assert
    expect(Modules::in($this->root)->get('billing')->requires)->toBe(['orders']);
});

it('fails when there are no modules', function (): void {
    // Act & Assert
    $this->artisan('modules:sync-requires')
        ->expectsOutputToContain('No modules found')
        ->assertFailed();
});
