# Modular Pest

A [Pest](https://pestphp.com) plugin for Laravel apps built with [`internachi/modular`](https://github.com/InterNACHI/modular). It does two things:

- **Runs the tests of one module:** `vendor/bin/pest --module=billing`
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

To use your app's test case in every module, add this to `tests/Pest.php`:

```php
pest()->extend(Tests\TestCase::class)->in('Feature', '../app-modules/*/tests');
```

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
