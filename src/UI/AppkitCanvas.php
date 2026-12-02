<?php

namespace Jovian\Toolkits\Appkit\UI;

use NSRect;
use NSSize;
use NSView;
use CGImage;
use NSObject;
use WeakReference;
use CGColorSpace;
use CGDataProvider;
use NSNotificationCenter;
use Surface\Engines\PixelMemory;
use Surface\NutsAndBolts\FormatSpec;
use Surface\Toolkits\UI\TKCanvas;
use Jovian\Toolkits\Appkit\AppkitWindow;
use Jovian\Toolkits\Appkit\UI\Concerns\AppkitNative;
use Jovian\Toolkits\Appkit\UI\Concerns\TakesInputFromAbove;

/**
 * A layer-backed view that shows a frame from its memory. Its pixel size is its frame converted to the backing store,
 * its scale the backing pixels one point covers: before the view is in a window, AppKit answers both with the main
 * screen's factor. present() wraps the memory in a direct data provider (Core Graphics reads it in place), makes a
 * premultiplied BGRA image of it and sets it as the layer's contents at the backing scale. The provider, the image
 * and the memory stay until the next present().
 *
 * While its size is watched, the canvas also hears its window's backing-properties and screen changes: a change of
 * scale alone moves no frame, so the frame-change notification cannot tell it. Its window's NSWindow exists from
 * before the canvas is made until after it is removed, so the observers can always be added when watching starts.
 */
class AppkitCanvas extends TKCanvas
{
    use AppkitNative {
        releaseNative as private releaseView;
        applyWatchSize as private watchFrame;
    }
    use TakesInputFromAbove;

    private ?CGDataProvider $provider = null;

    private ?CGImage $image = null;

    /** @var list<NSObject> the window's backing-properties and screen observers, while the size is watched */
    private array $window_observers = [];

    protected function bootstrapNative(): void
    {
        $view = NSView::initWithFrame(new NSRect(0.0, 0.0, 0.0, 0.0));
        $view->setWantsLayer(true);
        $view->setClipsToBounds(true);
        $view->layer()?->setContentsGravity(kCAGravityResize);
        $this->adoptNative($view);
    }

    /** @return array{int, int} */
    protected function readPixelSize(): array
    {
        $view = $this->native();
        $frame = $view->frame();
        $pixels = $view->convertSizeToBacking(new NSSize($frame->width, $frame->height));

        return [(int) round($pixels->width), (int) round($pixels->height)];
    }

    protected function readScale(): float
    {
        return $this->native()->convertSizeToBacking(new NSSize(1.0, 1.0))->width;
    }

    protected function readFormat(): FormatSpec
    {
        return FormatSpec::bgra8Premultiplied();
    }

    /**
     * The whole memory becomes the layer's contents; the changed rects are not needed to show it.
     *
     * @param list<array{int, int, int, int}> $rects
     */
    protected function applyMemory(PixelMemory $memory, array $rects): void
    {
        $provider = CGDataProvider::createDirect($memory->address, $memory->stride * $memory->height);
        $image = CGImage::create(
            $memory->width,
            $memory->height,
            8,
            32,
            $memory->stride,
            CGColorSpace::createWithName(kCGColorSpaceSRGB),
            kCGImageAlphaPremultipliedFirst | kCGBitmapByteOrder32Little,
            $provider,
            null,
            false,
            kCGRenderingIntentDefault,
        );

        $layer = $this->native()->layer();
        $layer?->setContentsScale($this->readScale());
        $layer?->setContents($image);
        $this->provider = $provider;
        $this->image = $image;
    }

    /**
     * The frame-change notification for a change of size, and the window's backing-properties and screen
     * notifications for a change of scale; each calls sizeChanged().
     */
    protected function applyWatchSize(bool $on): void
    {
        $this->watchFrame($on);

        if ($on && $this->window_observers === []) {
            /** @var AppkitWindow $window */
            $window = $this->window();

            $heard = (static fn (WeakReference $self) => static function () use ($self): void {
                $self->get()?->sizeChanged();
            })(WeakReference::create($this));
            foreach ([NSWindowDidChangeBackingPropertiesNotification, NSWindowDidChangeScreenNotification] as $name) {
                $this->window_observers[] = NSNotificationCenter::defaultCenter()->addObserverForNameObjectQueueUsingBlock($name, $window->native(), null, $heard);
            }

            return;
        }

        if (! $on) {
            foreach ($this->window_observers as $observer) {
                NSNotificationCenter::defaultCenter()->removeObserver($observer);
            }
            $this->window_observers = [];
        }
    }

    /** It takes no input, so it has nothing to disable. */
    protected function applyNativeEnabled(bool $takes_input): void {}

    protected function releaseNative(): void
    {
        $this->native()->layer()?->setContents(null);
        $this->image = null;
        $this->provider = null;
        $this->releaseView();
    }
}
