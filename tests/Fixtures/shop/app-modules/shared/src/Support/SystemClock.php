<?php

declare(strict_types=1);

namespace Modules\Shared\Support;

use Modules\Shared\Contracts\Clock;

final class SystemClock implements Clock
{
    public function today(): string
    {
        return now()->toDateString();
    }
}
