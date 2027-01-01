<?php

declare(strict_types=1);

namespace Konanyhin\ModularPest;

use FilesystemIterator;
use Konanyhin\ModularPest\Bootstrappers\BootFiles;
use Pest\Support\DatasetInfo;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;

/**
 * The tests folder of a module. Pest loads the files that set up tests only from the tests folder of the app.
 *
 * @see \Pest\Bootstrappers\BootFiles
 *
 * @internal
 */
final readonly class ModuleTests
{
    public function __construct(private string $path) {}

    public function exist(): bool
    {
        return is_dir($this->path);
    }

    public function haveOwnSetup(): bool
    {
        return is_file($this->path.'/Pest.php');
    }

    /**
     * Pest.php comes first: it may require some of the other files itself, and those are then not loaded twice.
     */
    public function load(): void
    {
        if ($this->haveOwnSetup()) {
            BootFiles::load($this->path.'/Pest.php');
        }

        foreach ($this->supportFiles() as $file) {
            BootFiles::load($file);
        }
    }

    /**
     * @return list<string>
     */
    private function supportFiles(): array
    {
        $files = array_filter($this->phpFiles(), fn (string $file): bool => in_array($file, [$this->path.'/Expectations.php', $this->path.'/Helpers.php'], true)
            || str_starts_with($file, $this->path.'/Expectations/')
            || str_starts_with($file, $this->path.'/Helpers/')
            || DatasetInfo::isADatasetsFile($file)
            || DatasetInfo::isInsideADatasetsDirectory($file));

        sort($files);

        return $files;
    }

    /**
     * @return list<string>
     */
    private function phpFiles(): array
    {
        $files = [];

        /** @var SplFileInfo $file */
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($this->path, FilesystemIterator::SKIP_DOTS)) as $file) {
            if ($file->isFile() && $file->getExtension() === 'php') {
                $files[] = $file->getPathname();
            }
        }

        return $files;
    }
}
