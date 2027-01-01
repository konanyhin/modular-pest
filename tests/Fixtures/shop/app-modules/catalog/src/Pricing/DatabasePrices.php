<?php

declare(strict_types=1);

namespace Modules\Catalog\Pricing;

use Modules\Catalog\Contracts\Prices;
use Modules\Catalog\Models\Product;

final class DatabasePrices implements Prices
{
    public function priceOf(int $productId): int
    {
        return (int) Product::query()->findOrFail($productId)->getAttribute('price');
    }
}
