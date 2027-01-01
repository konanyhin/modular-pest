<?php

declare(strict_types=1);

use Modules\Catalog\Contracts\Prices;
use Modules\Catalog\Models\Product;

it('catalog: reads the price of a product', function (): void {
    // Arrange
    $product = Product::factory()->create(['price' => 900]);

    // Act
    $price = app(Prices::class)->priceOf($product->id);

    // Assert
    expect($price)->toBe(900);
});
