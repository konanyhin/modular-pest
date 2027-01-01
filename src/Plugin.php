<?php

declare(strict_types=1);

namespace Konanyhin\ModularPest;

use Konanyhin\ModularPest\Exceptions\ModuleOptionException;
use Pest\Contracts\Plugins\HandlesArguments;
use Pest\TestSuite;

/**
 * Adds `pest --module=billing,orders`, which runs the tests of those modules only.
 *
 * @internal
 */
final readonly class Plugin implements HandlesArguments
{
    private const string OPTION = '--module';

    public function __construct(private TestSuite $testSuite) {}

    /**
     * {@inheritDoc}
     */
    public function handleArguments(array $arguments): array
    {
        $names = [];
        $remaining = [];
        $arguments = array_values($arguments);

        for ($index = 0, $count = count($arguments); $index < $count; $index++) {
            $argument = $arguments[$index];

            if ($argument === self::OPTION) {
                $names = [...$names, ...$this->names($arguments[++$index] ?? '')];
            } elseif (str_starts_with($argument, self::OPTION.'=')) {
                $names = [...$names, ...$this->names(substr($argument, strlen(self::OPTION) + 1))];
            } else {
                $remaining[] = $argument;
            }
        }

        $names = array_values(array_unique($names));

        // ParaTest accepts one path only.
        if (count($names) > 1 && array_intersect(['--parallel', '-p'], $remaining) !== []) {
            throw ModuleOptionException::severalInParallel();
        }

        return $names === [] ? $remaining : [...$remaining, ...$this->testFolders($names)];
    }

    /**
     * @return non-empty-list<string>
     */
    private function names(string $value): array
    {
        $names = array_values(array_filter(array_map(trim(...), explode(',', $value)), static fn (string $name): bool => $name !== ''));

        if ($names === [] || str_starts_with($value, '-')) {
            throw ModuleOptionException::missingValue();
        }

        return $names;
    }

    /**
     * @param  list<string>  $names
     * @return list<string>
     */
    private function testFolders(array $names): array
    {
        $modules = Modules::in($this->testSuite->rootPath);
        $folders = [];

        foreach ($names as $name) {
            $folder = $modules->get($name)->path.'/tests';

            if (! is_dir($folder)) {
                throw ModuleOptionException::noTests($name);
            }

            $folders[] = $folder;
        }

        return $folders;
    }
}
