<?php

declare(strict_types=1);

namespace Konanyhin\ModularPest\Tests\Integration;

use Illuminate\Filesystem\Filesystem;
use Symfony\Component\Process\Process;

/**
 * The shop of tests/Fixtures/shop in a new Laravel app, with this package installed.
 * Installing takes long, so all tests share one app and each test starts with fresh modules.
 */
final class ShopApp
{
    private const string FIXTURE = __DIR__.'/../Fixtures/shop';

    private static ?self $instance = null;

    private function __construct(public readonly string $path) {}

    public static function fresh(): self
    {
        $app = self::$instance ??= self::install();
        $app->reset();

        return $app;
    }

    public function pest(string ...$arguments): ShopResult
    {
        return $this->run('vendor/bin/pest', ...$arguments);
    }

    public function artisan(string ...$arguments): ShopResult
    {
        return $this->run('artisan', ...$arguments);
    }

    public function write(string $file, string $contents): void
    {
        $files = new Filesystem;
        $files->ensureDirectoryExists(dirname("{$this->path}/{$file}"));
        $files->put("{$this->path}/{$file}", $contents);
    }

    /**
     * @return list<string> the modules in the require section of a module, sorted
     */
    public function requires(string $module): array
    {
        $packages = array_keys($this->composer($module)['require'] ?? []);
        sort($packages);

        return $packages;
    }

    /**
     * @param  list<string>  $packages
     */
    public function setRequires(string $module, array $packages): void
    {
        $composer = $this->composer($module);
        $composer['require'] = (object) array_fill_keys($packages, '*');

        $this->write("app-modules/{$module}/composer.json", json_encode($composer, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    }

    /**
     * @return array<string, mixed>
     */
    private function composer(string $module): array
    {
        return json_decode((new Filesystem)->get("{$this->path}/app-modules/{$module}/composer.json"), true, flags: JSON_THROW_ON_ERROR);
    }

    private function reset(): void
    {
        $files = new Filesystem;

        foreach (['app-modules', 'modules', 'stubs', 'tests'] as $directory) {
            $files->deleteDirectory("{$this->path}/{$directory}");
        }

        $files->delete(["{$this->path}/larch-baseline.json", "{$this->path}/config/app-modules.php"]);
        $files->copy("{$this->path}/original-composer.json", "{$this->path}/composer.json");
        $files->copy("{$this->path}/original-phpunit.xml", "{$this->path}/phpunit.xml");
        $files->copyDirectory("{$this->path}/original-tests", "{$this->path}/tests");
        $files->copyDirectory(self::FIXTURE, $this->path);
    }

    private function run(string ...$command): ShopResult
    {
        // PAO shortens the output for agents, and the worker variables of this run must not reach the other Pest process.
        $process = new Process([PHP_BINARY, ...$command], $this->path, [
            'APP_ENV' => false,
            'COLUMNS' => '200',
            'PAO_DISABLE' => '1',
            'PARATEST' => false,
        ], timeout: 120);
        $process->run();

        return new ShopResult((int) $process->getExitCode(), $process->getOutput().$process->getErrorOutput());
    }

    private static function install(): self
    {
        $files = new Filesystem;
        $path = sys_get_temp_dir().'/modular-pest-shop-'.bin2hex(random_bytes(6));
        register_shutdown_function(static fn (): bool => $files->deleteDirectory($path));

        self::composerRun(['create-project', 'laravel/laravel:'.(getenv('LARAVEL_VERSION') ?: '13.*'), $path, '--no-install', '--no-scripts']);

        $composer = json_decode($files->get($path.'/composer.json'), true, flags: JSON_THROW_ON_ERROR);
        unset($composer['require-dev']['phpunit/phpunit']);
        $composer['require']['internachi/modular'] = '^3.0';
        $composer['require-dev']['konanyhin/modular-pest'] = '*';
        $composer['require-dev']['pestphp/pest-plugin-laravel'] = '*';
        $composer['config']['allow-plugins']['pestphp/pest-plugin'] = true;
        $composer['repositories'] = [
            ['type' => 'path', 'url' => dirname(__DIR__, 2), 'options' => ['symlink' => false, 'versions' => ['konanyhin/modular-pest' => '1.0.0']]],
            ['type' => 'path', 'url' => 'app-modules/*', 'options' => ['symlink' => true]],
        ];

        foreach (['billing', 'catalog', 'orders', 'shared'] as $module) {
            $composer['require']['modules/'.$module] = '*';
        }

        $files->put($path.'/composer.json', json_encode($composer, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        $files->copy($path.'/composer.json', $path.'/original-composer.json');
        $files->put($path.'/.env', 'APP_KEY=base64:'.base64_encode(random_bytes(32))."\n");
        $files->copy($path.'/phpunit.xml', $path.'/original-phpunit.xml');
        $files->moveDirectory($path.'/tests', $path.'/original-tests');
        $files->deleteDirectory($path.'/original-tests/Feature');
        $files->deleteDirectory($path.'/original-tests/Unit');

        $app = new self($path);
        $app->reset();

        self::composerRun(['update', '--no-progress', '--prefer-dist'], $path);
        // Composer skips its plugins when it runs as root without a terminal.
        self::composerRun(['pest:dump-plugins'], $path);

        return $app;
    }

    /**
     * @param  list<string>  $arguments
     */
    private static function composerRun(array $arguments, ?string $directory = null): void
    {
        (new Process(['composer', ...$arguments, '--no-interaction'], $directory, timeout: 300))->mustRun();
    }
}
