<?php

namespace Jovian\Toolkits\Appkit\Providers;

use ReflectionException;
use Surface\Windows\Windows;
use Jovian\Toolkits\Appkit\Appkit;
use Voyager\Contracts\Core\FrameworkCore;
use Jovian\Toolkits\Appkit\AppkitAdapterDriver;
use Surface\Toolkits\ToolkitAdapterServiceProvider;
use Jovian\Toolkits\Appkit\Windows\AppkitStager;
use Jovian\Toolkits\Appkit\Windows\Surfaces\AppkitSurfaceManager;

/**
 * The 'appkit' toolkit and the 'appkit' stager of staged windows, with the one Appkit of the process as
 * appkit.application, which both take, so every event the queue gives up goes through one dispatch; and the stager's
 * surface manager as appkit.surfaces. Registering builds nothing.
 */
class VenusianAppkitServiceProvider extends ToolkitAdapterServiceProvider
{
    protected string $toolkit = 'appkit';

    protected string $driver = AppkitAdapterDriver::class;

    protected string $config = __DIR__.'/../../config/appkit.php';

    public function register(): void
    {
        $this->app->registerSingleton('appkit.application', fn () => new Appkit());
        $this->app->alias('appkit.application', Appkit::class);

        $this->app->registerSingleton('appkit.surfaces', fn (FrameworkCore $app) => new AppkitSurfaceManager($app));
        $this->app->alias('appkit.surfaces', AppkitSurfaceManager::class);
    }

    /**
     * @throws ReflectionException
     */
    public function boot(): void
    {
        parent::boot();

        Windows::extend('appkit', fn (FrameworkCore $app) => new AppkitStager($app->make('appkit.application'), $app->make('appkit.surfaces')));
    }
}
