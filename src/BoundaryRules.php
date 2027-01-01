<?php

declare(strict_types=1);

namespace Konanyhin\ModularPest;

use Closure;
use Nwidart\Larch\Edge;
use Nwidart\Larch\Larch;

use function Nwidart\Larch\module;
use function Nwidart\Larch\modules;

use Nwidart\Larch\Subjects\PublicApi;

/**
 * A module may use only the public API of the modules its composer.json requires.
 */
final readonly class BoundaryRules
{
    /**
     * @param  list<string>  $publicApi  namespaces inside a module; Larch's default when empty
     */
    public function __construct(
        private Modules $modules,
        private string $root,
        private array $publicApi = [],
    ) {}

    /**
     * @return array<string, Closure(): void> description => a check that throws when the rule is broken
     */
    public function rules(): array
    {
        $larch = $this->modules->configure(Larch::instance(), $this->root);

        if ($this->publicApi !== []) {
            $larch->publicApi(...$this->publicApi);
        }

        $rules = [];

        foreach ($this->modules->all() as $module) {
            $rules["{$module->name} uses only the modules in its composer.json"] = static function () use ($module): void {
                $allowed = array_map(static fn (string $name): PublicApi => module($name)->publicApi(), $module->requires);

                expect(module($module->name))->toOnlyDependOn(...$allowed)->via(Edge::all());
            };
        }

        $rules['modules do not depend on each other in a cycle'] = static function (): void {
            expect(modules())->toHaveNoCycles()->via(Edge::all());
        };

        return $rules;
    }
}
