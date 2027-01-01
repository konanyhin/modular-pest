<?php

declare(strict_types=1);

use Konanyhin\ModularPest\BoundaryRules;
use Konanyhin\ModularPest\Exceptions\ModuleNotFoundException;
use Konanyhin\ModularPest\Modules;
use PHPUnit\Framework\ExpectationFailedException;

const BILLING_RULE = 'billing uses only the modules in its composer.json';
const CYCLE_RULE = 'modules do not depend on each other in a cycle';

beforeEach(function (): void {
    $this->rules = fn (string ...$publicApi): array => (new BoundaryRules(Modules::in($this->root), $this->root, array_values($publicApi)))->rules();
});

it('has one rule per module and a rule against cycles', function (): void {
    // Arrange
    $this->createModule('billing');
    $this->createModule('orders');

    // Act
    $rules = ($this->rules)();

    // Assert
    expect(array_keys($rules))->toBe([
        BILLING_RULE,
        'orders uses only the modules in its composer.json',
        CYCLE_RULE,
    ]);
});

it('allows the public API of a required module', function (): void {
    // Arrange
    $this->createModule('orders', files: ['src/Contracts/Orders.php' => '<?php namespace Modules\Orders\Contracts; interface Orders {}']);
    $this->createModule('billing', ['orders'], ['src/Actions/Act.php' => $this->actionUsing('billing', 'Modules\Orders\Contracts\Orders')]);

    // Act & Assert
    expect(($this->rules)()[BILLING_RULE])->not->toThrow(ExpectationFailedException::class);
});

it('rejects a module that is not required', function (): void {
    // Arrange
    $this->createModule('orders', files: ['src/Contracts/Orders.php' => '<?php namespace Modules\Orders\Contracts; interface Orders {}']);
    $this->createModule('billing', [], ['src/Actions/Act.php' => $this->actionUsing('billing', 'Modules\Orders\Contracts\Orders')]);

    // Act & Assert
    expect(($this->rules)()[BILLING_RULE])->toThrow(ExpectationFailedException::class, 'billing may not depend on orders');
});

it('rejects the internals of a required module', function (): void {
    // Arrange
    $this->createModule('orders', files: ['src/Models/Order.php' => '<?php namespace Modules\Orders\Models; class Order {}']);
    $this->createModule('billing', ['orders'], ['src/Actions/Act.php' => $this->actionUsing('billing', 'Modules\Orders\Models\Order')]);

    // Act & Assert
    expect(($this->rules)()[BILLING_RULE])->toThrow(ExpectationFailedException::class, 'It is internal to orders');
});

it('uses a custom public API', function (): void {
    // Arrange
    $this->createModule('orders', files: ['src/Models/Order.php' => '<?php namespace Modules\Orders\Models; class Order {}']);
    $this->createModule('billing', ['orders'], ['src/Actions/Act.php' => $this->actionUsing('billing', 'Modules\Orders\Models\Order')]);

    // Act & Assert
    expect(($this->rules)('Models')[BILLING_RULE])->not->toThrow(ExpectationFailedException::class);
});

it('checks files outside src, and not the tests', function (): void {
    // Arrange
    $this->createModule('orders', files: ['src/Models/Order.php' => '<?php namespace Modules\Orders\Models; class Order {}']);
    $this->createModule('billing', [], [
        'routes/billing-routes.php' => '<?php new \Modules\Orders\Models\Order;',
        'tests/Feature/BillingTest.php' => '<?php new \Modules\Orders\Models\Order;',
    ]);

    // Act
    $message = '';

    try {
        ($this->rules)()[BILLING_RULE]();
    } catch (ExpectationFailedException $expectationFailedException) {
        $message = $expectationFailedException->getMessage();
    }

    // Assert
    expect($message)->toContain('app-modules/billing/routes/billing-routes.php')
        ->not->toContain('BillingTest.php');
});

it('rejects modules that depend on each other in a cycle', function (): void {
    // Arrange
    $this->createModule('orders', ['billing'], [
        'src/Contracts/Orders.php' => '<?php namespace Modules\Orders\Contracts; interface Orders {}',
        'src/Actions/Act.php' => $this->actionUsing('orders', 'Modules\Billing\Contracts\Billing'),
    ]);
    $this->createModule('billing', ['orders'], [
        'src/Contracts/Billing.php' => '<?php namespace Modules\Billing\Contracts; interface Billing {}',
        'src/Actions/Act.php' => $this->actionUsing('billing', 'Modules\Orders\Contracts\Orders'),
    ]);

    // Act
    $rules = ($this->rules)();

    // Assert
    expect($rules[BILLING_RULE])->not->toThrow(ExpectationFailedException::class)
        ->and($rules[CYCLE_RULE])->toThrow(ExpectationFailedException::class);
});

it('fails instead of passing silently when there are no modules', function (): void {
    // Act & Assert
    expect(fn () => ($this->rules)())->toThrow(ModuleNotFoundException::class, 'No modules found');
});
