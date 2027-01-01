<?php

declare(strict_types=1);

namespace Modules\Billing\Listeners;

use Modules\Billing\Models\Invoice;
use Modules\Orders\Events\OrderPlaced;

final class CreateInvoice
{
    public function handle(OrderPlaced $event): void
    {
        Invoice::query()->create(['order_id' => $event->orderId, 'amount' => $event->total]);
    }
}
