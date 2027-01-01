<?php

declare(strict_types=1);

namespace Konanyhin\ModularPest;

use Closure;
use Nwidart\Larch\Edge;
use Nwidart\Larch\Larch;

use function Nwidart\Larch\module;
use function Nwidart\Larch\modules;

use Nwidart\Larch\Subjects\Module as LarchModule;
use Nwidart\Larch\Subjects\PublicApi;

/**
 * A module may use only the public API of the modules its composer.json requires.
 */
final class BoundaryRules
{
    /** @var array<string, true> */
    private array $open = [];

    /**
     * @param  list<string>  $publicApi  namespaces inside a module; Larch's default when empty
     */
    public function __construct(
        private readonly Modules $modules,
        private readonly string $root,
        private readonly array $publicApi = [],
    ) {}

    /**
     * Opens all of a module, not only its public API, to the modules that require it.
     * The rules read this when they run, so it also applies to rules that exist already.
     */
    public function open(string ...$modules): self
    {
        foreach ($modules as $module) {
            $this->open[$this->modules->get($module)->name] = true;
        }

        return $this;
    }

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
            $rules["{$module->name} uses only the modules in its composer.json"] = function () use ($module): void {
                $allowed = array_map(
                    fn (string $name): LarchModule|PublicApi => isset($this->open[$name]) ? module($name) : module($name)->publicApi(),
                    $module->requires,
                );

                expect(module($module->name))->toOnlyDependOn(...$allowed)->via(Edge::all());
            };
        }

        $rules['modules do not depend on each other in a cycle'] = static function (): void {
            expect(modules())->toHaveNoCycles()->via(Edge::all());
        };

        return $rules;
    }
}
