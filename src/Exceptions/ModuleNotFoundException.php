<?php

declare(strict_types=1);

namespace Konanyhin\ModularPest\Exceptions;

use InvalidArgumentException;
use NunoMaduro\Collision\Contracts\RenderlessEditor;
use NunoMaduro\Collision\Contracts\RenderlessTrace;

final class ModuleNotFoundException extends InvalidArgumentException implements RenderlessEditor, RenderlessTrace
{
    /**
     * @param  list<string>  $known
     */
    public static function named(string $name, array $known): self
    {
        return new self(sprintf(
            'Module [%s] does not exist. Modules found: %s.',
            $name,
            $known === [] ? 'none' : implode(', ', $known),
        ));
    }

    public static function none(): self
    {
        return new self('No modules found. Create one with [php artisan make:module], or check [modules_directory] in config/app-modules.php.');
    }
}
