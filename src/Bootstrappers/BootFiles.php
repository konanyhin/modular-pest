<?php

declare(strict_types=1);

namespace Konanyhin\ModularPest\Bootstrappers;

/**
 * Loads the Pest.php of a module. Do not rename or move this file: pest() resolves paths from the
 * file that was loaded by a "src/Bootstrappers/BootFiles.php". From any other file, they
 * would be resolved from the tests folder of the app.
 *
 * @see \Pest\Support\Backtrace::testFile()
 *
 * @internal
 */
final class BootFiles
{
    public static function load(string $file): void
    {
        require_once $file;
    }
}
