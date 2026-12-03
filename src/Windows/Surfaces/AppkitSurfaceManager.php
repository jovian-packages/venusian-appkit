<?php

namespace Jovian\Toolkits\Appkit\Windows\Surfaces;

use Voyager\NutsAndBolts\Manager;
use Jovian\Toolkits\Appkit\Windows\AppkitStagerException;
use Jovian\Toolkits\Appkit\Windows\Contracts\AppkitSurface;

/**
 * The kinds of surface a staged AppKit window is made with: 'layer' and 'metal'; the default is the one appkit.backend.stage.surface
 * names. Each window gets a surface of its own, so surface() makes a new one each time and keeps none.
 */
class AppkitSurfaceManager extends Manager
{
    public function getDefaultDriver(): string
    {
        return config('appkit.backend.stage.surface');
    }

    /** A new surface of the kind named $kind; null is the one appkit.backend.stage.surface names. */
    public function surface(?string $kind = null): AppkitSurface
    {
        return $this->createDriver($kind ?? $this->getDefaultDriver());
    }

    protected function createLayerDriver(): AppkitSurface
    {
        return new LayerSurface();
    }

    /** @throws AppkitStagerException Without ext-metal. */
    protected function createMetalDriver(): AppkitSurface
    {
        if (! extension_loaded('metal')) {
            throw AppkitStagerException::metalMissing();
        }

        return new MetalSurface();
    }
}
