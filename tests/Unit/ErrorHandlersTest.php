<?php

declare(strict_types=1);

use Konanyhin\ModularPest\ErrorHandlers;

/**
 * @return array{callable|null, callable|null}
 */
function activeHandlers(): array
{
    $handlers = [set_error_handler(null), set_exception_handler(null)];
    restore_error_handler();
    restore_exception_handler();

    return $handlers;
}

it('removes the handlers that the callback adds', function (): void {
    // Arrange
    $before = activeHandlers();

    // Act
    ErrorHandlers::restoreAfter(function (): void {
        set_error_handler(static fn (): bool => true);
        set_error_handler(static fn (): bool => false);
        set_exception_handler(static fn (): null => null);
    });

    // Assert
    expect(activeHandlers())->toBe($before);
});

it('removes the handlers when the callback throws', function (): void {
    // Arrange
    $before = activeHandlers();

    // Act
    $act = fn () => ErrorHandlers::restoreAfter(function (): void {
        set_error_handler(static fn (): bool => true);

        throw new DomainException('broken rule');
    });

    // Assert
    expect($act)->toThrow(DomainException::class, 'broken rule')
        ->and(activeHandlers())->toBe($before);
});

it('leaves the handlers alone when the callback adds none', function (): void {
    // Arrange
    $before = activeHandlers();

    // Act
    ErrorHandlers::restoreAfter(static function (): void {});

    // Assert
    expect(activeHandlers())->toBe($before);
});
