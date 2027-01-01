# Modular Pest

A [Pest](https://pestphp.com) plugin for Laravel apps built with [`internachi/modular`](https://github.com/InterNACHI/modular). It does three things:

- **Runs the tests of one module:** `vendor/bin/pest --module=billing`
- **Gives each module its own test setup:** a module can have its own `tests/Pest.php` and `TestCase`
- **Enforces module boundaries:** a test fails when a module uses another module that is not in its `composer.json`, or uses its internal classes

## Requirements

- PHP 8.3+
- Laravel 12 or 13
- Pest 4.3+ or 5
- `internachi/modular` 3.x

## Installation

```bash
composer require konanyhin/modular-pest --dev
```

Then tell Pest how to set up the tests of your modules, in `tests/Pest.php`:

```php
<?php

use Tests\TestCase;

use function Konanyhin\ModularPest\modules;

pest()->extend(TestCase::class)->in('Feature');

modules(TestCase::class);
```

All tests of your modules now use the test case of your app, unit tests included. You can chain `use()`, `group()`, `beforeEach()` and the others, as with `pest()->extend()`.

> [!NOTE]
> Does your `tests/Pest.php` already name the modules, such as `->in('Feature', '../app-modules/*/tests')`? Remove that path when you add `modules()`. Pest accepts only one test case per folder.

Finally, add the modules to your `phpunit.xml`:

```bash
php artisan modules:sync
```

You need this only once, also when you add modules later. This command comes from `internachi/modular`.

> [!IMPORTANT]
> Without it, a plain `vendor/bin/pest` runs only the tests of your app, and skips those of your modules without telling you. `--group` doesn't find them either. Only `--module` works without it.

## Running the tests of a module

```bash
# one module
vendor/bin/pest --module=billing

# several modules
vendor/bin/pest --module=billing,orders

# in parallel, for one module at a time
vendor/bin/pest --module=billing --parallel
```

Pest's parallel runner accepts only one path, so `--parallel` can't be combined with several modules.

> [!WARNING]
> With Pest 4, `--shard` runs only the tests of your app, and skips those of your modules without telling you. Pest 5 runs both. Until you can use it, run the modules in a CI job of their own, with `--testsuite=Modules`.

> [!WARNING]
> Pest's `--dirty` looks for changed tests only in the `tests` folder of your app. Changed tests of modules are skipped without telling you.

### Coverage and mutation testing

By default, PHPUnit measures only `app`. Add your modules to `phpunit.xml` to see them with `--coverage`, and to change their code with `--mutate`:

```xml
<source>
    <include>
        <directory>app</directory>
        <directory>app-modules</directory>
    </include>
    <exclude>
        <directory>app-modules/*/tests</directory>
    </exclude>
</source>
```

Don't shorten this to `app-modules/*/src`. Coverage would work, but Pest 4 would skip your modules in `--mutate` without telling you.

## Giving a module its own test setup

The tests of a module can be organized like those of your app:

```text
app-modules/billing/tests/
├── Feature/
├── Unit/
├── Pest.php
└── TestCase.php
```

Add a `Pest.php` to the tests of a module. From then on, that module is in charge of its own tests, and `modules()` no longer sets them up:

```php
<?php

// app-modules/billing/tests/Pest.php

use Modules\Billing\Tests\TestCase;

// Only feature tests boot the app, as in Laravel.
pest()->extend(TestCase::class)->in('Feature');

// All tests of the module, for `pest --group=billing`.
pest()->group('billing');
```

Let its test case extend the one of your app, and put the helpers of the module there:

```php
<?php

// app-modules/billing/tests/TestCase.php

namespace Modules\Billing\Tests;

use Modules\Billing\Models\Invoice;

abstract class TestCase extends \Tests\TestCase
{
    protected function createInvoice(int $amount = 100): Invoice
    {
        return Invoice::create(['order_id' => 1, 'amount' => $amount]);
    }
}
```

Every feature test of the module can use them:

```php
// app-modules/billing/tests/Feature/InvoiceTest.php

it('stores the amount', function (): void {
    expect($this->createInvoice(250)->amount)->toBe(250);
});
```

The `Pest.php` of a module works like the one of your app. Without `in()`, it applies to all tests of the module. Paths in `in()` start at the `tests` folder of the module.

### Helpers, expectations and datasets

`modules()` also loads the files that Pest loads for your app, with or without a `Pest.php` in the module:

```text
app-modules/billing/tests/
├── Datasets/          # or Datasets.php in any folder
├── Expectations/      # or Expectations.php
├── Helpers/           # or Helpers.php
├── Feature/
└── Unit/
```

Datasets belong to their module, so two modules can use the same name. Functions and expectations are shared by all modules, so give those different names.

### Good to know

- **Traits in the root `Pest.php` are not inherited.** If you use `RefreshDatabase` there, add it to the test case or the `Pest.php` of the module too. Traits on your app's `TestCase` are inherited.
- **Functions in a `Pest.php` are global.** PHP stops with an error when two modules define the same function, so prefer methods on the test case. Custom expectations are shared by all modules too.

### Stubs for new modules

This package has stubs for both files, so `php artisan make:module` can create them, together with the `Feature` and `Unit` folders. List them in `config/app-modules.php`. Your list replaces the default one of `internachi/modular`, so it must name the default stubs as well:

```php
'stubs' => [
    'composer.json' => base_path('vendor/internachi/modular/stubs/composer-stub-latest.json'),
    'src/Providers/StubClassNamePrefixServiceProvider.php' => base_path('vendor/internachi/modular/stubs/ServiceProvider.php'),
    'routes/StubModuleName-routes.php' => base_path('vendor/internachi/modular/stubs/web-routes.php'),
    'resources/views/.gitkeep' => base_path('vendor/internachi/modular/stubs/.gitkeep'),
    'database/factories/.gitkeep' => base_path('vendor/internachi/modular/stubs/.gitkeep'),
    'database/migrations/.gitkeep' => base_path('vendor/internachi/modular/stubs/.gitkeep'),
    'database/seeders/.gitkeep' => base_path('vendor/internachi/modular/stubs/.gitkeep'),
    'tests/Feature/.gitkeep' => base_path('vendor/internachi/modular/stubs/.gitkeep'),
    'tests/Unit/.gitkeep' => base_path('vendor/internachi/modular/stubs/.gitkeep'),
    'tests/Pest.php' => base_path('vendor/konanyhin/modular-pest/stubs/Pest.stub'),
    'tests/TestCase.php' => base_path('vendor/konanyhin/modular-pest/stubs/TestCase.stub'),
],
```

If you don't have the config file yet, publish it first:

```bash
php artisan vendor:publish --tag=modular-config
```

#### Customizing the stubs

To change the stubs, publish them to `stubs/app-modules`:

```bash
php artisan vendor:publish --tag=modular-pest-stubs
```

Then use your copies in `config/app-modules.php`:

```php
'tests/Pest.php' => base_path('stubs/app-modules/Pest.stub'),
'tests/TestCase.php' => base_path('stubs/app-modules/TestCase.stub'),
```

## Enforcing module boundaries

Create `tests/Unit/ArchTest.php`:

```php
<?php

use function Konanyhin\ModularPest\boundaries;

boundaries();
```

Run it like any other test:

```bash
vendor/bin/pest tests/Unit/ArchTest.php
```

You get one test per module, and one that finds modules that depend on each other in a cycle. A failure shows the line that breaks the rule:

```text
⨯ billing uses only the modules in its composer.json
✓ catalog uses only the modules in its composer.json
✓ orders uses only the modules in its composer.json
✓ modules do not depend on each other in a cycle

Module billing may only depend on orders (public API). 1 link breaks it:

app-modules/billing/src/Bad.php:3
  Modules\Billing\Bad uses Modules\Catalog\Models\Product
  billing may not depend on catalog.
```

> [!TIP]
> Keep this file in `tests/Unit`:
>
> - Directly in `tests`, a plain `vendor/bin/pest` skips it, because Laravel's default `phpunit.xml` only runs `tests/Unit` and `tests/Feature`.
> - In a folder that uses Laravel's `TestCase`, such as `tests/Feature`, the app boots again for each module, which is much slower.

### The rules

A module may use a class of another module only if both are true:

1. Its `composer.json` requires that module.
2. The class is public, which means it is in the `Contracts` or `Events` namespace of that module.

For example, this lets `billing` use `Modules\Orders\Events\OrderPlaced`, but not `Modules\Orders\Models\Order`:

```json
{
    "name": "modules/billing",
    "require": {
        "modules/orders": "*"
    }
}
```

### Changing what is public

Name the public namespaces yourself. Your list replaces the default one:

```php
boundaries('Contracts', 'Events', 'Data');
```

Make every class of a module public, for example of a shared one:

```php
boundaries()->open('shared');
```

Other modules must still require an open module in their `composer.json`, and cycles are still rejected.

### Adding boundaries to an existing project

**1. Fill in the `composer.json` files.** `internachi/modular` creates modules with an empty `require`. This command adds the modules that the code already uses:

```bash
# show what would change
php artisan modules:sync-requires --dry-run

# write the changes
php artisan modules:sync-requires
```

It only adds modules and never removes one. Run `composer update` for the changed modules afterwards.

**2. Accept the violations that are left.** They are saved in a baseline, so only new ones fail:

```bash
vendor/bin/pest tests/Unit/ArchTest.php --update-larch-baseline
```

### What is not checked

Only PHP code is checked. These uses of another module are not found:

- Blade views, such as `<x-orders::badge />`
- names in strings, such as `view('orders::show')`, `route('orders.show')` or `DB::table('orders')`
- the tests of a module

### Using Larch yourself

Boundaries are checked by [Larch](https://github.com/nWidart/larch). `boundaries()` sets the modules, paths and root of `larch()`, so don't set those yourself in the same project.

## Related packages

- [Modular Commands](https://github.com/konanyhin/modular-commands): add a `--module` option to third-party Artisan commands
- [Modular Boot](https://github.com/konanyhin/modular-boot): load config, schedules and channels of modules, also when routes are cached

## Testing

```bash
composer test
composer test:integration
```

The integration tests install a new Laravel app with four modules, so they need network access.

## Contributing

Thank you for considering contributing to Modular Pest! Please see [CONTRIBUTING](.github/CONTRIBUTING.md) for details.

## License

Modular Pest is open-sourced software licensed under the [MIT license](LICENSE.md).
