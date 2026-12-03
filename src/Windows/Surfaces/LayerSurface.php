<?php

namespace Jovian\Toolkits\Appkit\Windows\Surfaces;

use NSSize;
use NSView;
use NSWindow;
use Surface\Engines\PixelMemory;
use Surface\NutsAndBolts\FormatSpec;
use Surface\Contracts\Engines\EngineException;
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

    public function lends(): array
    {
        return [];
    }

    public function lend(string $form): object
    {
        throw EngineException::notLent($form, []);
    }

    /** AppKit sizes the view's layer with the view, and each show sets the contents at the backing scale of that moment. */
    public function resized(): void {}

    public function release(): void
    {
        if (is_null($this->view)) {
            return;
        }

        $this->releaseLayerContents($this->view->layer());
        $this->view = null;
    }
}
