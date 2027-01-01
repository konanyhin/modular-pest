<?php

declare(strict_types=1);

namespace Modules\Catalog\Jobs;

use Illuminate\Foundation\Bus\Dispatchable;

final class RefreshPrices
{
    use Dispatchable;

    public function handle(): void {}
}
