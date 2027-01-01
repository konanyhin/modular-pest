<?php

declare(strict_types=1);

use Konanyhin\ModularPest\Tests\Integration\ShopApp;

const ARCH = ['tests/ArchTest.php', '--fail-on-risky', '--fail-on-warning'];

beforeEach(function (): void {
    $this->shop = ShopApp::fresh();
});

it('accepts the healthy shop', function (): void {
    // Act
    $result = $this->shop->pest(...ARCH);

    // Assert
    expect($result->exitCode)->toBe(0, $result->output)
        ->and($result->output)->toContain('5 passed');
});

it('accepts the healthy shop in parallel', function (): void {
    // Act
    $result = $this->shop->pest('tests/ArchTest.php', '--parallel');

    // Assert
    expect($result->exitCode)->toBe(0, $result->output)
        ->and($result->output)->toContain('5 passed');
});

/*
 * Billing requires orders only, so each of these uses catalog without permission.
 */
it('rejects a module that is not in composer.json', function (string $file, string $code): void {
    // Arrange
    $this->shop->write('app-modules/billing/'.$file, '<?php '.$code);

    // Act
    $result = $this->shop->pest(...ARCH);

    // Assert
    expect($result->exitCode)->not->toBe(0)
        ->and($result->output)->toContain('app-modules/billing/'.$file, 'billing may not depend on catalog', '1 failed, 4 passed');
})->with([
    'constructor injection' => ['src/Bad.php', 'namespace Modules\Billing; class Bad { public function __construct(\Modules\Catalog\Contracts\Prices $prices) {} }'],
    'imported class' => ['src/Bad.php', 'namespace Modules\Billing; use Modules\Catalog\Models\Product; class Bad { public function run() { return Product::all(); } }'],
    'aliased import' => ['src/Bad.php', 'namespace Modules\Billing; use Modules\Catalog\Models\Product as Item; class Bad { public function run() { return new Item; } }'],
    'group import' => ['src/Bad.php', 'namespace Modules\Billing; use Modules\Catalog\{Models\Product, Contracts\Prices}; class Bad { public function run() { return Product::class; } }'],
    'interface' => ['src/Bad.php', 'namespace Modules\Billing; class Bad implements \Modules\Catalog\Contracts\Prices { public function priceOf(int $productId): int { return 1; } }'],
    'return type' => ['src/Bad.php', 'namespace Modules\Billing; class Bad { public function run(): ?\Modules\Catalog\Models\Product { return null; } }'],
    'caught exception' => ['src/Bad.php', 'namespace Modules\Billing; class Bad { public function run() { try {} catch (\Modules\Catalog\Exceptions\NoPrice $e) {} } }'],
    'attribute' => ['src/Bad.php', 'namespace Modules\Billing; #[\Modules\Catalog\Attributes\Priced] class Bad {}'],
    'container class' => ['src/Bad.php', 'namespace Modules\Billing; class Bad { public function run() { return app(\Modules\Catalog\Contracts\Prices::class); } }'],
    'container key' => ['src/Bad.php', 'namespace Modules\Billing; class Bad { public function run() { return app("catalog.prices"); } }'],
    'dispatched job' => ['src/Bad.php', 'namespace Modules\Billing; class Bad { public function run() { \Modules\Catalog\Jobs\RefreshPrices::dispatch(); } }'],
    'route file' => ['routes/bad-routes.php', 'Route::get("/bad", fn () => \Modules\Catalog\Models\Product::all());'],
    'factory' => ['database/factories/BadFactory.php', 'namespace Modules\Billing\Database\Factories; class BadFactory { public $model = \Modules\Catalog\Models\Product::class; }'],
    'seeder' => ['database/seeders/BadSeeder.php', 'namespace Modules\Billing\Database\Seeders; class BadSeeder { public function run() { \Modules\Catalog\Models\Product::create(); } }'],
    'migration' => ['database/migrations/2026_01_02_000000_bad.php', 'return new class extends \Illuminate\Database\Migrations\Migration { public function up() { \Modules\Catalog\Models\Product::query()->delete(); } };'],
]);

it('rejects the internals of a required module', function (): void {
    // Arrange
    $this->shop->write('app-modules/billing/src/Bad.php', '<?php namespace Modules\Billing; class Bad { public function run() { return \Modules\Orders\Models\Order::all(); } }');

    // Act
    $result = $this->shop->pest(...ARCH);

    // Assert
    expect($result->exitCode)->not->toBe(0)
        ->and($result->output)->toContain('app-modules/billing/src/Bad.php', 'It is internal to orders');
});

it('accepts internals that a custom public API opens', function (): void {
    // Arrange
    $this->shop->write('tests/ArchTest.php', "<?php Konanyhin\\ModularPest\\boundaries('Contracts', 'Events', 'Models');");
    $this->shop->write('app-modules/billing/src/Good.php', '<?php namespace Modules\Billing; class Good { public function run() { return \Modules\Orders\Models\Order::all(); } }');

    // Act
    $result = $this->shop->pest(...ARCH);

    // Assert
    expect($result->exitCode)->toBe(0, $result->output);
});

it('opens one module with open() and keeps the others closed', function (): void {
    // Arrange
    $this->shop->write('tests/ArchTest.php', "<?php Konanyhin\\ModularPest\\boundaries()->open('shared');");
    $this->shop->write('app-modules/orders/src/Good.php', '<?php namespace Modules\Orders; class Good { public function run() { return new \Modules\Shared\Support\SystemClock; } }');

    // Act
    $withSharedInternals = $this->shop->pest(...ARCH);
    $this->shop->write('app-modules/orders/src/Bad.php', '<?php namespace Modules\Orders; class Bad { public function run() { return \Modules\Catalog\Models\Product::all(); } }');
    $withCatalogInternals = $this->shop->pest(...ARCH);

    // Assert
    expect($withSharedInternals->exitCode)->toBe(0, $withSharedInternals->output)
        ->and($withSharedInternals->output)->toContain('5 passed')
        ->and($withCatalogInternals->exitCode)->not->toBe(0)
        ->and($withCatalogInternals->output)->toContain('app-modules/orders/src/Bad.php', 'It is internal to catalog');
});

it('rejects a use that was allowed once the requirement is removed', function (): void {
    // Arrange
    $this->shop->setRequires('orders', ['modules/shared']);

    // Act
    $result = $this->shop->pest(...ARCH);

    // Assert
    expect($result->exitCode)->not->toBe(0)
        ->and($result->output)->toContain('app-modules/orders/src/Actions/PlaceOrder.php', 'orders may not depend on catalog');
});

it('rejects a cycle that both composer.json files allow', function (): void {
    // Arrange
    $this->shop->setRequires('orders', ['modules/billing', 'modules/catalog', 'modules/shared']);
    $this->shop->write('app-modules/billing/src/Contracts/Invoices.php', '<?php namespace Modules\Billing\Contracts; interface Invoices {}');
    $this->shop->write('app-modules/orders/src/Loop.php', '<?php namespace Modules\Orders; class Loop { public function __construct(\Modules\Billing\Contracts\Invoices $invoices) {} }');

    // Act
    $result = $this->shop->pest(...ARCH);

    // Assert
    expect($result->exitCode)->not->toBe(0)
        ->and($result->output)->toContain('⨯ modules do not depend on each other in a cycle', '1 failed, 4 passed');
});

it('ignores what does not couple the code of two modules', function (string $file, string $contents): void {
    // Arrange
    $this->shop->write($file, $contents);

    // Act
    $result = $this->shop->pest(...ARCH);

    // Assert
    expect($result->exitCode)->toBe(0, $result->output);
})->with([
    'a test of another module' => ['app-modules/billing/tests/Feature/UsesCatalogTest.php', '<?php it("x", fn () => \Modules\Catalog\Models\Product::all());'],
    'a comment' => ['app-modules/billing/src/Good.php', '<?php namespace Modules\Billing; /* not \Modules\Catalog\Models\Product */ class Good {}'],
    'the app itself' => ['app/Dashboard.php', '<?php namespace App; class Dashboard { public function run() { return \Modules\Catalog\Models\Product::all(); } }'],
]);

/*
 * Known gaps, described in the README. Move a case to the rejected ones when it is supported.
 */
it('does not see a use in a Blade view or a string', function (string $file, string $contents): void {
    // Arrange
    $this->shop->write('app-modules/billing/'.$file, $contents);

    // Act
    $result = $this->shop->pest(...ARCH);

    // Assert
    expect($result->exitCode)->toBe(0, $result->output);
})->with([
    'class in a Blade view' => ['resources/views/invoice.blade.php', '{{ \Modules\Catalog\Models\Product::count() }}'],
    'component in a Blade view' => ['resources/views/invoice.blade.php', '<x-catalog::price />'],
    'view name' => ['src/Gap.php', '<?php namespace Modules\Billing; class Gap { public function run() { return view("catalog::price"); } }'],
    'table name' => ['src/Gap.php', '<?php namespace Modules\Billing; class Gap { public function run() { return \Illuminate\Support\Facades\DB::table("products")->get(); } }'],
]);

it('accepts the violations in the baseline and rejects a new one', function (): void {
    // Arrange
    $this->shop->write('app-modules/billing/src/Old.php', '<?php namespace Modules\Billing; class Old { public function __construct(\Modules\Catalog\Contracts\Prices $prices) {} }');

    // Act
    $this->shop->pest('tests/ArchTest.php', '--update-larch-baseline');

    $withBaseline = $this->shop->pest(...ARCH);
    $this->shop->write('app-modules/billing/src/Fresh.php', '<?php namespace Modules\Billing; class Fresh { public function __construct(\Modules\Catalog\Contracts\Prices $prices) {} }');
    $withNewViolation = $this->shop->pest(...ARCH);

    // Assert
    expect($withBaseline->exitCode)->toBe(0, $withBaseline->output)
        ->and($withNewViolation->exitCode)->not->toBe(0)
        ->and($withNewViolation->output)->toContain('src/Fresh.php')
        ->not->toContain('src/Old.php');
});
