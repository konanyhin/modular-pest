<?php

declare(strict_types=1);

namespace Modules\Billing\Providers;

use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Modules\Billing\Listeners\CreateInvoice;
use Modules\Orders\Events\OrderPlaced;

final class BillingServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Event::listen(OrderPlaced::class, CreateInvoice::class);
    }
}
