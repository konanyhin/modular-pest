<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Event;
use Modules\Catalog\Models\Product;
use Modules\Orders\Events\OrderPlaced;

it('orders: places an order for a product', function (): void {
    // Arrange
    Event::fake([OrderPlaced::class]);
    $product = Product::factory()->create(['price' => 1200]);

    // Act
    $response = $this->postJson('/orders', ['product_id' => $product->id]);

    // Assert
    $response->assertCreated()->assertJsonPath('total', 1200);
    Event::assertDispatched(OrderPlaced::class);
});
