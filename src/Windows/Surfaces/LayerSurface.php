<?php

namespace Jovian\Toolkits\Appkit\Windows\Surfaces;

use NSSize;
use NSView;
use NSWindow;
use Surface\Engines\PixelMemory;
use Surface\NutsAndBolts\FormatSpec;
use Jovian\Toolkits\Appkit\Concerns\ShowsMemoryOnLayer;
use Jovian\Toolkits\Appkit\Windows\Contracts\AppkitSurface;

/**
 * The 'layer' kind, the AppKit canvas's way: the window's content view is layer-backed, and a frame's memory becomes
 * the layer's contents at the backing scale, through a direct data provider. One format, premultiplied BGRA.
 */
class LayerSurface implements AppkitSurface
{
    use ShowsMemoryOnLayer;

    private ?NSView $view = null;

    public function attach(NSWindow $window): void
    {
        $this->view = $window->contentView();
        $this->view->setWantsLayer(true);
        $this->view->setClipsToBounds(true);
        $this->view->layer()?->setContentsGravity(kCAGravityResize);
    }

    public function formats(): array
    {
        return [FormatSpec::bgra8Premultiplied()];
    }

    public function show(PixelMemory $memory, array $rects): void
    {
        $this->showMemoryOnLayer($this->view->layer(), $memory, $this->view->convertSizeToBacking(new NSSize(1.0, 1.0))->width);
    }

    public function release(): void
    {
        if (is_null($this->view)) {
            return;
        }

        $this->releaseLayerContents($this->view->layer());
        $this->view = null;
    }
}
