<?php

declare(strict_types=1);

namespace Konanyhin\ModularPest;

use Illuminate\Support\ServiceProvider;
use Konanyhin\ModularPest\Console\SyncRequiresCommand;

final class ModularPestServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([SyncRequiresCommand::class]);
            $this->publishes([__DIR__.'/../stubs' => $this->app->basePath('stubs/app-modules')], 'modular-pest-stubs');
        }
    }
}
