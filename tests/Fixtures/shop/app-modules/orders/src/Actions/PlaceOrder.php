<?php

declare(strict_types=1);

namespace Modules\Orders\Actions;

use Modules\Catalog\Contracts\Prices;
use Modules\Orders\Events\OrderPlaced;
use Modules\Orders\Models\Order;
use Modules\Shared\Contracts\Clock;

final readonly class PlaceOrder
{
    public function __construct(private Prices $prices, private Clock $clock) {}

    public function handle(int $productId): Order
    {
        $order = Order::query()->create([
            'total' => $this->prices->priceOf($productId),
            'placed_on' => $this->clock->today(),
        ]);

        OrderPlaced::dispatch($order->id, $order->total);

        return $order;
    }
}
