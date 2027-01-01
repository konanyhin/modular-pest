<?php

declare(strict_types=1);

namespace Konanyhin\ModularPest;

use Illuminate\Container\Container;
use Illuminate\Foundation\Application;
use Konanyhin\ModularPest\Exceptions\ModuleNotFoundException;
use Nwidart\Larch\Larch;
use UnexpectedValueException;

/**
 * The modules of a project, read from their composer.json files. Pest handles its
 * arguments before Laravel boots, so this cannot use the registry of internachi/modular.
 */
final readonly class Modules
{
    /**
     * @param  array<string, Module>  $modules  keyed by name
     */
    private function __construct(private array $modules) {}

    public static function in(string $root): self
    {
        $configs = [];
        $names = [];

        foreach (glob($root.'/'.self::directory($root).'/*/composer.json') ?: [] as $file) {
            $config = self::decode($file);
            $namespace = self::namespaceOf($config);

            if ($namespace === null || ! is_string($config['name'] ?? null)) {
                continue;
            }

            $name = basename(dirname($file));
            $names[$config['name']] = $name;
            $configs[$name] = [
                'package' => $config['name'],
                'path' => dirname($file),
                'namespace' => $namespace,
                'require' => is_array($config['require'] ?? null) ? $config['require'] : [],
            ];
        }

        $modules = [];

        foreach ($configs as $name => $config) {
            $modules[$name] = new Module(
                name: $name,
                package: $config['package'],
                path: $config['path'],
                namespace: $config['namespace'],
                requires: array_values(array_intersect_key($names, $config['require'])),
            );
        }

        return new self($modules);
    }

    /**
     * @return array<string, Module>
     */
    public function all(): array
    {
        return $this->modules;
    }

    /**
     * @return list<string>
     */
    public function names(): array
    {
        return array_keys($this->modules);
    }

    public function get(string $name): Module
    {
        return $this->modules[$name] ?? throw ModuleNotFoundException::named($name, $this->names());
    }

    /**
     * Tells Larch where the modules are.
     */
    public function configure(Larch $larch, string $root): Larch
    {
        if ($this->modules === []) {
            throw ModuleNotFoundException::none();
        }

        return $larch
            ->root($root)
            ->modules(array_map(static fn (Module $module): string => $module->namespace, $this->modules))
            ->paths(...array_values(array_map(static fn (Module $module): string => $module->path, $this->modules)));
    }

    private static function directory(string $root): string
    {
        $file = $root.'/config/app-modules.php';
        $config = is_file($file) ? self::readConfig($file, $root) : [];
        $directory = is_array($config) ? ($config['modules_directory'] ?? null) : null;

        return is_string($directory) ? trim($directory, '/') : 'app-modules';
    }

    /**
     * A config file may call helpers such as base_path(), which need an app. Before
     * Laravel boots there is none, so an unbooted one stands in for it.
     */
    private static function readConfig(string $file, string $root): mixed
    {
        $container = Container::getInstance();

        if ($container instanceof Application) {
            return require $file;
        }

        try {
            Container::setInstance(new Application($root));

            return require $file;
        } finally {
            Container::setInstance($container);
        }
    }

    /**
     * @return array<array-key, mixed>
     */
    private static function decode(string $file): array
    {
        $config = json_decode((string) file_get_contents($file), true);

        if (! is_array($config)) {
            throw new UnexpectedValueException("Cannot read {$file}: ".json_last_error_msg().'.');
        }

        return $config;
    }

    /**
     * The first namespace is the one of the module, as in internachi/modular. When others contain
     * it, the shortest of those is: Modules\Billing for a module that lists Modules\Billing\Tests first.
     *
     * @param  array<array-key, mixed>  $config
     */
    private static function namespaceOf(array $config): ?string
    {
        $autoload = is_array($config['autoload'] ?? null) ? $config['autoload'] : [];
        $namespaces = is_array($autoload['psr-4'] ?? null) ? array_map(strval(...), array_keys($autoload['psr-4'])) : [];

        if ($namespaces === []) {
            return null;
        }

        $namespaces = array_filter($namespaces, static fn (string $namespace): bool => str_starts_with($namespaces[0], $namespace));
        usort($namespaces, static fn (string $a, string $b): int => strlen($a) <=> strlen($b));

        return rtrim($namespaces[0], '\\');
    }
}
