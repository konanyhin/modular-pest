<?php

declare(strict_types=1);

use Modules\Shared\Contracts\Clock;

it('shared: knows the date', function (): void {
    // Arrange
    $this->travelTo('2026-05-04');

    // Act
    $today = app(Clock::class)->today();

    // Assert
    expect($today)->toBe('2026-05-04');
});
