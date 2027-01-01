<?php

declare(strict_types=1);

use Konanyhin\ModularPest\Tests\Integration\ShopApp;
use Symfony\Component\Process\Process;

it('prints how make:test is resolved', function (): void {
    $shop = ShopApp::fresh();
    $shop->write('zz.php', <<<'PHP'
        <?php
        require 'vendor/autoload.php';
        $app = require 'bootstrap/app.php';
        $n = 0;
        Illuminate\Console\Application::starting(function () use (&$n, $app): void {
            $n++;
            echo "ARTISAN START {$n} booted=".var_export($app->isBooted(), true)."\n";
            foreach (debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS) as $t) { echo '  ', $t['class'] ?? '', '::', $t['function'], "\n"; }
        });
        $kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
        $kernel->bootstrap();
        echo 'MAKE:TEST ', get_class($kernel->all()['make:test']), "\n";
        echo implode("\n", array_keys($app->getLoadedProviders())), "\n";
        PHP);
    $process = new Process([PHP_BINARY, 'zz.php'], $shop->path);
    $process->run();
    fwrite(STDERR, $process->getOutput().$process->getErrorOutput());
    foreach (['make:test', 'make:model'] as $command) {
        fwrite(STDERR, $command.' has --module: '.var_export(str_contains($shop->artisan($command, '--help')->output, '--module'), true)."\n");
    }
    fwrite(STDERR, file_get_contents($shop->path.'/bootstrap/cache/packages.php')."\n");
    fwrite(STDERR, (new Process(['composer', 'show', '-N'], $shop->path))->mustRun()->getOutput());
    expect(true)->toBeTrue();
});
