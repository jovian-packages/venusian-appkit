<?php

namespace Jovian\Toolkits\Appkit\Windows\Contracts;

use NSWindow;
use Surface\Engines\PixelMemory;
use Surface\NutsAndBolts\FormatSpec;

/**
 * A kind of surface a staged AppKit window is made with, fixed when the window is created. The stager hands it the
 * window once it is made, and the window shows each frame through it.
 */
interface AppkitSurface
{
    /** Takes the window it shows frames in, once it is made. */
    public function attach(NSWindow $window): void;

    /** @return list<FormatSpec> the formats a frame can be shown in, the one taken best first */
    public function formats(): array;

    /**
     * Shows $memory in the window.
     *
     * @param list<array{int, int, int, int}> $rects x, y, width, height in pixels: what changed in it
     */
    public function show(PixelMemory $memory, array $rects): void;

    /** Lets go of everything it made for the window. Nothing is shown after this. */
    public function release(): void;
}
