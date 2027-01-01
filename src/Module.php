<?php

declare(strict_types=1);

namespace Konanyhin\ModularPest;

final readonly class Module
{
    /**
     * @param  string  $name  the name of the module's folder, as in `--module`
     * @param  string  $namespace  without a trailing backslash
     * @param  list<string>  $requires  the names of the modules its composer.json requires
     */
    public function __construct(
        public string $name,
        public string $package,
        public string $path,
        public string $namespace,
        public array $requires,
    ) {}
}
