<?php

namespace Jovian\Toolkits\Appkit\Windows\Surfaces;

use NSSize;
use NSView;
use CALayer;
use NSWindow;
use CAMetalLayer;
use Surface\Engines\PixelMemory;
use Surface\Contracts\Engines\EngineException;
use Jovian\Toolkits\Appkit\Windows\AppkitStagerException;
use Jovian\Toolkits\Appkit\Windows\Contracts\AppkitSurface;

/**
 * The 'metal' kind: the window's content view hosts a CAMetalLayer, which it lends to the metal GPU driver. The layer's
 * drawable size and contents scale are kept at the view's size in pixels and its backing scale; its device and pixel
 * format are the driver's to set. It shows no memory. Needs ext-metal.
 */
class MetalSurface implements AppkitSurface
{
    private ?NSView $view = null;

    private ?CAMetalLayer $layer = null;

    public function attach(NSWindow $window): void
    {
        $this->view = $window->contentView();
        $this->layer = CAMetalLayer::layer();
        $this->view->setWantsLayer(true);
        $this->view->setLayer(CALayer::fromPointer($this->layer->pointer()));
        $this->resized();
    }

    public function formats(): array
    {
        return [];
    }

    public function show(PixelMemory $memory, array $rects): void
    {
        throw AppkitStagerException::showsNoMemory('metal');
    }

    public function lends(): array
    {
        return [CAMetalLayer::class];
    }

    public function lend(string $form): object
    {
        if ($form !== CAMetalLayer::class || is_null($this->layer)) {
            throw EngineException::notLent($form, is_null($this->layer) ? [] : $this->lends());
        }

        return $this->layer;
    }

    public function resized(): void
    {
        if (is_null($this->layer)) {
            return;
        }

        $frame = $this->view->frame();
        $this->layer->setContentsScale($this->view->convertSizeToBacking(new NSSize(1.0, 1.0))->width);
        $this->layer->setDrawableSize($this->view->convertSizeToBacking(new NSSize($frame->width, $frame->height)));
    }

    /** The view lets the layer go, and so does this kind. */
    public function release(): void
    {
        if (is_null($this->view)) {
            return;
        }

        $this->view->setLayer(null);
        $this->view->setWantsLayer(false);
        $this->view = null;
        $this->layer = null;
    }
}
