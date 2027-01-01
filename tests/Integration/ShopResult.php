<?php

declare(strict_types=1);

namespace Konanyhin\ModularPest\Tests\Integration;

final readonly class ShopResult
{
    public string $output;

    public function __construct(public int $exitCode, string $output)
    {
        $this->output = (string) preg_replace('/\e\[[0-9;]*[A-Za-z]/', '', $output);
    }
}
