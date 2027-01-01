<?php

declare(strict_types=1);

namespace Konanyhin\ModularPest;

use Konanyhin\ModularPest\Bootstrappers\BootFiles;
use Pest\PendingCalls\UsesCall;
use Pest\TestSuite;

/**
 * Adds one architecture test per module, and one against dependency cycles.
 *
 * @param  string  ...$publicApi  the namespaces of a module that other modules may use; Contracts and Events by default
 */
function boundaries(string ...$publicApi): BoundaryRules
{
    $root = TestSuite::getInstance()->rootPath;

    $boundaries = new BoundaryRules(Modules::in($root), $root, array_values($publicApi));

    foreach ($boundaries->rules() as $description => $rule) {
        // Pest binds a test to its test case, which a static closure does not allow.
        arch($description, function () use ($rule): void {
            ErrorHandlers::restoreAfter($rule);
        });
    }

    return $boundaries;
}

/**
 * Loads tests/Pest.php of every module that has one. The tests of the other modules use these classes and traits.
 */
function modules(string ...$classAndTraits): UsesCall
{
    $folders = [];

    foreach (Modules::in(TestSuite::getInstance()->rootPath)->all() as $module) {
        $tests = $module->path.'/tests';

        if (is_file($tests.'/Pest.php')) {
            BootFiles::load($tests.'/Pest.php');
        } elseif (is_dir($tests)) {
            $folders[] = $tests;
        }
    }

    return pest()->extend(...$classAndTraits)->in(...$folders);
}
