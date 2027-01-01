<?php

declare(strict_types=1);

namespace Modules\Shared\Contracts;

interface Clock
{
    public function today(): string;
}
