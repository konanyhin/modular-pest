<?php

declare(strict_types=1);

namespace Konanyhin\ModularPest;

use Closure;

/**
 * Larch boots the Laravel app inside a test, and Laravel registers its own error handlers.
 * PHPUnit marks a test that leaves handlers behind as risky, so they are removed again.
 *
 * @internal
 */
final class ErrorHandlers
{
    /**
     * @param  Closure(): void  $callback
     */
    public static function restoreAfter(Closure $callback): void
    {
        $errorHandler = self::errorHandler();
        $exceptionHandler = self::exceptionHandler();

        try {
            $callback();
        } finally {
            while (! in_array(self::errorHandler(), [$errorHandler, null], true)) {
                restore_error_handler();
            }

            while (! in_array(self::exceptionHandler(), [$exceptionHandler, null], true)) {
                restore_exception_handler();
            }
        }
    }

    private static function errorHandler(): ?callable
    {
        $handler = set_error_handler(null);
        restore_error_handler();

        return $handler;
    }

    private static function exceptionHandler(): ?callable
    {
        $handler = set_exception_handler(null);
        restore_exception_handler();

        return $handler;
    }
}
