<?php

declare(strict_types=1);

use Konanyhin\ModularPest\ModuleTests;

beforeEach(function (): void {
    $this->tests = $this->createModule('billing').'/tests';
    $GLOBALS['loadedByModuleTests'] = [];

    $this->loaded = fn (): array => $GLOBALS['loadedByModuleTests'];
    $this->writeTestFiles = function (string ...$files): void {
        foreach ($files as $file) {
            $this->writeFile('app-modules/billing/tests/'.$file, "<?php \$GLOBALS['loadedByModuleTests'][] = '{$file}';");
        }
    };
});

afterEach(function (): void {
    unset($GLOBALS['loadedByModuleTests']);
});

it('loads Pest.php first, and then the files that Pest loads for the app', function (): void {
    // Arrange
    ($this->writeTestFiles)(
        'Datasets/Totals.php',
        'Expectations.php',
        'Expectations/Money.php',
        'Feature/Datasets.php',
        'Helpers.php',
        'Helpers/Money.php',
        'Pest.php',
    );

    // Act
    (new ModuleTests($this->tests))->load();

    // Assert
    expect(($this->loaded)())->toHaveCount(7)
        ->and(($this->loaded)()[0])->toBe('Pest.php')
        ->and(($this->loaded)())->toContain('Datasets/Totals.php', 'Expectations.php', 'Expectations/Money.php', 'Feature/Datasets.php', 'Helpers.php', 'Helpers/Money.php');
});

it('does not load other files', function (): void {
    // Arrange
    ($this->writeTestFiles)('Feature/InvoiceTest.php', 'Feature/Helpers.php', 'HelpersTest.php', 'Datasets/totals.json', 'TestCase.php');

    // Act
    (new ModuleTests($this->tests))->load();

    // Assert
    expect(($this->loaded)())->toBe([]);
});

it('knows if a module has tests and its own setup', function (): void {
    // Arrange
    $tests = new ModuleTests($this->tests);
    $before = [$tests->exist(), $tests->haveOwnSetup()];

    // Act
    ($this->writeTestFiles)('Pest.php');

    // Assert
    expect($before)->toBe([false, false])
        ->and([$tests->exist(), $tests->haveOwnSetup()])->toBe([true, true]);
});
