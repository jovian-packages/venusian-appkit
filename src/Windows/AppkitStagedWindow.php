<?php

namespace Jovian\Toolkits\Appkit\Windows;

use NSSize;
use NSWindow;
use ObjCDelegate;
use Surface\Engines\PixelMemory;
use Surface\Windows\StagedWindow;
use Jovian\Toolkits\Appkit\Appkit;
use Jovian\Toolkits\Appkit\Windows\Contracts\AppkitSurface;

/**
 * A staged AppKit window: an NSWindow with a title bar, opened hidden. Its size is its content area in points; its pixel
 * size and scale are the content view's backing conversion; its formats, the showing of a frame and the place it lends
 * are its kind of surface's. Its delegate hears windowWillClose:, which closes it, and the resize, backing-properties and screen
 * changes, which call sizeChanged().
 */
class AppkitStagedWindow extends StagedWindow
{
    private ?NSWindow $native;

    /** Hears the window's close, resize, backing and screen changes. AppKit holds delegates weakly: kept here. */
    private ?ObjCDelegate $delegate;

    public function __construct(
        NSWindow $native,
        private readonly AppkitSurface $surface,
        private readonly Appkit $appkit,
        private string $title,
    ) {
        $this->native = $native;
        $this->delegate = new ObjCDelegate('NSWindowDelegate');
        $this->delegate->on('windowWillClose:', function (): void { $this->windowClosed(); });
        $this->delegate->on('windowDidResize:', function (): void { $this->sizeChanged(); });
        $this->delegate->on('windowDidChangeBackingProperties:', function (): void { $this->sizeChanged(); });
        $this->delegate->on('windowDidChangeScreen:', function (): void { $this->sizeChanged(); });
        $native->setDelegate($this->delegate);
    }

    /** The NSWindow, while it is open. */
    public function native(): ?NSWindow
    {
        return $this->native;
    }

    public function title(): string
    {
        return $this->title;
    }

    public function setTitle(string $title): static
    {
        $this->guardLive();

        $this->native->setTitle($title);
        $this->title = $title;

        return $this;
    }

    /** @return array{int, int} the content area in points */
    public function size(): array
    {
        if (is_null($this->native)) {
            return [0, 0];
        }

        $frame = $this->native->contentView()->frame();

        return [(int) round($frame->width), (int) round($frame->height)];
    }

    public function resize(int $width, int $height): static
    {
        $this->guardLive();

        $this->native->setContentSize(new NSSize((float) $width, (float) $height));

        return $this;
    }

    public function show(): static
    {
        $this->guardLive();

        $this->appkit->get()->activateIgnoringOtherApps(true);
        $this->native->makeKeyAndOrderFront(null);

        return $this;
    }

    public function hide(): static
    {
        $this->guardLive();

        $this->native->orderOut(null);

        return $this;
    }

    /** Closes the window in AppKit, whose windowWillClose: says it is closed. Nothing happens the second time. */
    public function close(): void
    {
        $this->native?->close();
        $this->windowClosed();
    }

    protected function readPixelSize(): array
    {
        if (is_null($this->native)) {
            return [0, 0];
        }

        $view = $this->native->contentView();
        $frame = $view->frame();
        $pixels = $view->convertSizeToBacking(new NSSize($frame->width, $frame->height));

        return [(int) round($pixels->width), (int) round($pixels->height)];
    }

    protected function readScale(): float
    {
        if (is_null($this->native)) {
            return 1.0;
        }

        return $this->native->contentView()->convertSizeToBacking(new NSSize(1.0, 1.0))->width;
    }

    protected function readFormats(): array
    {
        return $this->surface->formats();
    }

    protected function readLends(): array
    {
        return $this->surface->lends();
    }

    protected function lendPlace(string $form): object
    {
        return $this->surface->lend($form);
    }

    /** The kind sizes its place first, so a draw this brings on finds it at the window's size. */
    protected function sizeChanged(): void
    {
        if (! is_null($this->native)) {
            $this->surface->resized();
        }

        parent::sizeChanged();
    }

    protected function applyMemory(PixelMemory $memory, array $rects): void
    {
        $this->surface->show($memory, $rects);
    }

    /** The window is gone: the delegate is let go, the kind releases, and the window says it is closed, once. */
    private function windowClosed(): void
    {
        if (is_null($this->native)) {
            return;
        }

        $native = $this->native;
        $this->native = null;
        $native->setDelegate(null);
        $this->delegate = null;
        $this->surface->release();

        $this->closed();
    }
}
