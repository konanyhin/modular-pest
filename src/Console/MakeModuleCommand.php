<?php

declare(strict_types=1);

namespace Konanyhin\ModularPest\Console;

use InterNACHI\Modular\Console\Commands\Make\MakeModule;

/**
 * Adds a Pest.php and a test case to new modules. Stubs that the app lists in its config are used as they are.
 */
final class MakeModuleCommand extends MakeModule
{
    /**
     * @return array<string, string>
     */
    protected function getStubs(): array
    {
        /** @var array<string, string> $stubs */
        $stubs = parent::getStubs();

        if (is_array(config('app-modules.stubs'))) {
            return $stubs;
        }

        unset($stubs['tests/.gitkeep']);

        return [
            ...$stubs,
            'tests/Pest.php' => dirname(__DIR__, 2).'/stubs/Pest.stub',
            'tests/TestCase.php' => dirname(__DIR__, 2).'/stubs/TestCase.stub',
        ];
    }
}
