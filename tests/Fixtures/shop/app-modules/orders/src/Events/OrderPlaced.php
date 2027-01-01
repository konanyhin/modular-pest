<?php

declare(strict_types=1);

namespace Modules\Orders\Events;

use Illuminate\Foundation\Events\Dispatchable;

final class OrderPlaced
{
    use Dispatchable;

    public function __construct(public int $orderId, public int $total) {}
}
