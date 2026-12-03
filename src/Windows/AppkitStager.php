<?php

namespace Jovian\Toolkits\Appkit\Windows;

use NSRect;
use NSWindow;
use NSWindowStyleMask;
use NSBackingStoreType;
use Jovian\Toolkits\Appkit\Appkit;
use Surface\Contracts\Windows\Stager;
use Jovian\Toolkits\Appkit\Windows\Surfaces\AppkitSurfaceManager;

/**
 * The 'appkit' stager. It starts the application through the process's one Appkit, shared with the toolkit session:
 * the delegate slot, finishLaunching() and a counted connect(), at the first window. A window is opened hidden, with a
 * title bar, and handed to the kind of surface appkit.backend.stage.surface names. pump() is one turn of AppKit's
 * event queue without waiting, through the same Appkit, so every event goes through its one dispatch.
 */
class AppkitStager implements Stager
{
    private bool $started = false;

    /** @throws AppkitStagerException Off macOS, or without ext-appkit. */
    public function __construct(
        private readonly Appkit $appkit,
        private readonly AppkitSurfaceManager $surfaces,
    ) {
        if (PHP_OS_FAMILY !== 'Darwin') {
            throw AppkitStagerException::notMacos();
        }
        if (! extension_loaded('appkit')) {
            throw AppkitStagerException::extensionMissing();
        }
    }

    public function open(string $title, int $width, int $height): AppkitStagedWindow
    {
        $surface = $this->surfaces->surface();
        $this->start();

        $mask = NSWindowStyleMask::TITLED->value | NSWindowStyleMask::CLOSABLE->value
            | NSWindowStyleMask::MINIATURIZABLE->value | NSWindowStyleMask::RESIZABLE->value;
        $native = NSWindow::initWithContentRectStyleMaskBackingDefer(
            new NSRect(0.0, 0.0, (float) $width, (float) $height),
            $mask,
            NSBackingStoreType::BUFFERED,
            false,
        );
        $native->setReleasedWhenClosed(false);
        $native->setTitle($title);
        $native->center();

        $surface->attach($native);

        return new AppkitStagedWindow($native, $surface, $this->appkit, $title);
    }

    public function pump(): void
    {
        if ($this->started) {
            $this->appkit->pump(0);
        }
    }

    private function start(): void
    {
        if ($this->started) {
            return;
        }

        $this->appkit->setDelegate()->finishLaunching();
        $this->appkit->connect();
        $this->started = true;
    }
}
