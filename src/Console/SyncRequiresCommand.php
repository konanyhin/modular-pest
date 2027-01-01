<?php

declare(strict_types=1);

namespace Konanyhin\ModularPest\Console;

use Composer\Json\JsonManipulator;
use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;
use Konanyhin\ModularPest\Exceptions\ModuleNotFoundException;
use Konanyhin\ModularPest\Module;
use Konanyhin\ModularPest\Modules;
use Nwidart\Larch\Edge;
use Nwidart\Larch\Larch;

/**
 * Writes the modules that each module uses to its composer.json. It never removes one:
 * a module can also be used in ways Larch does not see, such as in a Blade view.
 */
final class SyncRequiresCommand extends Command
{
    protected $signature = 'modules:sync-requires {--dry-run : Show the changes without writing them}';

    protected $description = 'Add the modules that each module uses to its composer.json';

    public function handle(Filesystem $files): int
    {
        $root = $this->laravel->basePath();
        $modules = Modules::in($root);

        try {
            // Its own instance, so the configuration of the process stays as it is.
            $larch = $modules->configure(new Larch, $root);
        } catch (ModuleNotFoundException $moduleNotFoundException) {
            $this->components->error($moduleNotFoundException->getMessage());

            return self::FAILURE;
        }

        $changed = false;

        foreach ($this->missing($modules, $larch) as $name => $missing) {
            $changed = true;
            $verb = $this->option('dry-run') ? 'would require' : 'now requires';
            $this->components->info(sprintf('%s %s %s', $name, $verb, implode(', ', $missing)));

            if (! $this->option('dry-run')) {
                $this->require($files, $modules->get($name), array_map($modules->get(...), $missing));
            }
        }

        if (! $changed) {
            $this->components->info('Every module already requires the modules it uses.');
        } elseif (! $this->option('dry-run')) {
            $this->components->info('Run [composer update] for the changed modules to update composer.lock.');
        }

        return self::SUCCESS;
    }

    /**
     * @return array<string, list<string>> module => the modules it uses and does not require
     */
    private function missing(Modules $modules, Larch $larch): array
    {
        $missing = [];

        foreach ($larch->links(Edge::all()->kinds) as $link) {
            if (! in_array($link->toModule, $modules->get($link->fromModule)->requires, true)) {
                $missing[$link->fromModule][$link->toModule] = $link->toModule;
            }
        }

        ksort($missing);

        return array_map(static function (array $names): array {
            sort($names);

            return $names;
        }, $missing);
    }

    /**
     * @param  list<Module>  $required
     */
    private function require(Filesystem $files, Module $module, array $required): void
    {
        $file = $module->path.'/composer.json';
        $manipulator = new JsonManipulator($files->get($file));

        foreach ($required as $requirement) {
            $manipulator->addLink('require', $requirement->package, '*', true);
        }

        $files->put($file, $manipulator->getContents());
    }
}
