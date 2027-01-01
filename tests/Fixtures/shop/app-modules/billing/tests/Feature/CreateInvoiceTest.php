<?php

declare(strict_types=1);

use Modules\Orders\Events\OrderPlaced;

it('billing: creates an invoice when an order is placed', function (): void {
    // Act
    OrderPlaced::dispatch(7, 1200);

    // Assert
    $this->getJson('/invoices')->assertOk()->assertJsonPath('0.order_id', 7)->assertJsonPath('0.amount', 1200);
});
