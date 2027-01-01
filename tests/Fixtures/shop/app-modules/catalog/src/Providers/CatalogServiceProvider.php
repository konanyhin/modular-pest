<?php

declare(strict_types=1);

namespace Modules\Catalog\Providers;

use Illuminate\Support\ServiceProvider;
use Modules\Catalog\Contracts\Prices;
use Modules\Catalog\Pricing\DatabasePrices;

final class CatalogServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(Prices::class, DatabasePrices::class);
        $this->app->bind('catalog.prices', DatabasePrices::class);
    }
}
