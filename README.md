# modular-pest

A [Pest](https://pestphp.com) plugin for [`internachi/modular`](https://github.com/InterNACHI/modular):

- run the tests of one module with `pest --module=billing`
- enforce module boundaries, with each module's `composer.json` as the list of what it may use

Boundaries are checked by [Larch](https://github.com/nWidart/larch).

## Requirements

- PHP 8.3+
- Laravel 12 or 13
- Pest 4.3+ or 5
- `internachi/modular` 3.x

## Installation

```bash
composer require konanyhin/modular-pest --dev
```

To use your app's test case in every module, set it once in `tests/Pest.php`:

```php
pest()->extend(Tests\TestCase::class)->in('Feature', '../app-modules/*/tests');
```

## Run the tests of a module

```bash
vendor/bin/pest --module=billing
vendor/bin/pest --module=billing,orders
vendor/bin/pest --module=billing --parallel
```

`--parallel` works with one module at a time, because Pest's parallel runner accepts only one path.

## Enforce boundaries

Create `tests/ArchTest.php`:

```php
<?php

use function Konanyhin\ModularPest\boundaries;

boundaries();
```

This adds one test per module, and one test against dependency cycles. A module may use another module only if:

1. its `composer.json` requires that module, and
2. the class is in the public API of that module: its `Contracts` or `Events` namespace.

```json
{
    "name": "modules/billing",
    "require": {
        "modules/orders": "*"
    }
}
```

To choose other public namespaces, name them:

```php
boundaries('Contracts', 'Events', 'Data');
```

To open all of one module, such as a shared one, and keep the others closed:

```php
boundaries()->open('shared');
```

A module must still require an open module in its `composer.json`, and cycles are still rejected.

Keep this file outside the folders that use Laravel's `TestCase`. Otherwise the app boots again for each module, which is much slower.

`boundaries()` sets the modules, paths and root of `larch()`. Do not set them yourself in the same project.

### Start in an existing project

Modules are created with an empty `require`. Fill it in from the code:

```bash
php artisan modules:sync-requires --dry-run
php artisan modules:sync-requires
```

The command only adds modules. It never removes one. Run `composer update` for the changed modules afterwards.

Then accept the remaining violations, so that only new ones fail:

```bash
vendor/bin/pest tests/ArchTest.php --update-larch-baseline
```

### What is not checked

Only PHP code is read. These uses of another module are not found:

- anything in a Blade view, such as `<x-orders::badge />`
- names in strings, such as `view('orders::show')`, `route('orders.show')` or `DB::table('orders')`
- the tests of a module

## Testing

```bash
composer test              # unit and feature tests
composer test:coverage     # with a 90% minimum
composer test:integration  # the shop in tests/Fixtures/shop, in a new Laravel app; needs network access
composer lint              # Pint, Rector, Larastan (max)
```

## Contributing

All changes go through pull requests that use scoped [conventional commits](https://www.conventionalcommits.org/). Tests are written first. See [AGENTS.md](AGENTS.md).

## License

MIT. See [LICENSE.md](LICENSE.md).
