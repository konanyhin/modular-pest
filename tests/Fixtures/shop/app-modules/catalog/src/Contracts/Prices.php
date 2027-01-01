<?php

declare(strict_types=1);

namespace Modules\Catalog\Contracts;

interface Prices
{
    public function priceOf(int $productId): int;
}
