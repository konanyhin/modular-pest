<?php

declare(strict_types=1);

namespace Konanyhin\ModularPest;

use Pest\TestSuite;

/**
 * Adds one architecture test per module, and one against dependency cycles.
 *
 * @param  string  ...$publicApi  the namespaces of a module that other modules may use; Contracts and Events by default
 */
function boundaries(string ...$publicApi): void
{
    $root = TestSuite::getInstance()->rootPath;

    foreach ((new BoundaryRules(Modules::in($root), $root, array_values($publicApi)))->rules() as $description => $rule) {
        // Pest binds a test to its test case, which a static closure does not allow.
        arch($description, function () use ($rule): void {
            ErrorHandlers::restoreAfter($rule);
        });
    }
}
