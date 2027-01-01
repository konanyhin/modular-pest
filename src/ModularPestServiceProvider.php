<?php

declare(strict_types=1);

namespace Konanyhin\ModularPest;

use Illuminate\Support\ServiceProvider;
use InterNACHI\Modular\Console\Commands\Make\MakeModule;
use Konanyhin\ModularPest\Console\MakeModuleCommand;
use Konanyhin\ModularPest\Console\SyncRequiresCommand;

final class ModularPestServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(MakeModule::class, MakeModuleCommand::class);
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([SyncRequiresCommand::class]);
        }
    }
}
