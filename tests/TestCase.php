<?php

declare(strict_types=1);

namespace Konanyhin\ModularPest\Tests;

use Illuminate\Filesystem\Filesystem;
use Konanyhin\ModularPest\ModularPestServiceProvider;
use Nwidart\Larch\Larch;
use Orchestra\Testbench\TestCase as Orchestra;

abstract class TestCase extends Orchestra
{
    protected string $root;

    protected function setUp(): void
    {
        parent::setUp();

        $this->root = sys_get_temp_dir().'/modular-pest-'.bin2hex(random_bytes(6));
        (new Filesystem)->ensureDirectoryExists($this->root);
        $this->root = (string) realpath($this->root);
        Larch::reset();
    }

    protected function tearDown(): void
    {
        (new Filesystem)->deleteDirectory($this->root);
        Larch::reset();

        parent::tearDown();
    }

    /**
     * @return array<int, class-string>
     */
    protected function getPackageProviders($app): array
    {
        return [ModularPestServiceProvider::class];
    }

    /**
     * @param  list<string>  $requires  module names
     * @param  array<string, string>  $files  path in the module => contents
     */
    protected function createModule(
        string $name,
        array $requires = [],
        array $files = [],
        string $directory = 'app-modules',
    ): string {
        $namespace = 'Modules\\'.ucfirst($name).'\\';

        $this->writeFile("{$directory}/{$name}/composer.json", json_encode([
            'name' => 'modules/'.$name,
            'require' => (object) array_fill_keys(array_map(static fn (string $module): string => 'modules/'.$module, $requires), '*'),
            'autoload' => ['psr-4' => [$namespace.'Tests\\' => 'tests/', $namespace => 'src/']],
        ], JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

        // Every module has a class, as a generated module has its service provider.
        $this->writeFile("{$directory}/{$name}/src/Providers/ModuleProvider.php", "<?php\nnamespace {$namespace}Providers;\nclass ModuleProvider {}\n");

        foreach ($files as $path => $contents) {
            $this->writeFile("{$directory}/{$name}/{$path}", $contents);
        }

        return "{$this->root}/{$directory}/{$name}";
    }

    /**
     * The source of a class in the Actions namespace of a module that uses the given class.
     */
    protected function actionUsing(string $module, string $class): string
    {
        return '<?php namespace Modules\\'.ucfirst($module)."\\Actions; class Act { public function handle(\\{$class} \$dependency) {} }";
    }

    protected function writeFile(string $path, string $contents): void
    {
        $files = new Filesystem;
        $files->ensureDirectoryExists(dirname("{$this->root}/{$path}"));
        $files->put("{$this->root}/{$path}", $contents);
    }
}
