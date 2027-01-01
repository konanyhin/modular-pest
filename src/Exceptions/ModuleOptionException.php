<?php

declare(strict_types=1);

namespace Konanyhin\ModularPest\Exceptions;

use InvalidArgumentException;
use NunoMaduro\Collision\Contracts\RenderlessEditor;
use NunoMaduro\Collision\Contracts\RenderlessTrace;

final class ModuleOptionException extends InvalidArgumentException implements RenderlessEditor, RenderlessTrace
{
    public static function missingValue(): self
    {
        return new self('--module needs the name of a module, such as --module=billing or --module=billing,orders.');
    }

    public static function noTests(string $name): self
    {
        return new self(sprintf('Module [%s] has no tests folder.', $name));
    }

    public static function severalInParallel(): self
    {
        return new self('--parallel can run one module at a time. Name one module, or leave out --parallel.');
    }
}
