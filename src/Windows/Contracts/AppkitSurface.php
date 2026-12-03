<?php

namespace Jovian\Toolkits\Appkit\Windows\Contracts;

use NSWindow;
use Surface\Engines\PixelMemory;
use Surface\NutsAndBolts\FormatSpec;
use Surface\Contracts\Engines\EngineException;

/**
 * A kind of surface a staged AppKit window is made with, fixed when the window is created. The stager hands it the
 * window once it is made. A kind shows frames from memory, or lends the window's place to a GPU driver, or both.
 */
interface AppkitSurface
{
    /** Takes the window it draws in, once it is made. */
    public function attach(NSWindow $window): void;

    /** @return list<FormatSpec> the formats a frame can be shown in, the one taken best first; none when it shows no memory */
    public function formats(): array;

    /**
     * Shows $memory in the window.
     *
     * @param list<array{int, int, int, int}> $rects x, y, width, height in pixels: what changed in it
     */
    public function show(PixelMemory $memory, array $rects): void;

    /** @return list<class-string> the forms it lends the window's place in, most wanted first; none when it lends nothing */
    public function lends(): array;

    /**
     * The window's place in $form: the same object each time while the window lives.
     *
     * @param class-string $form
     * @throws EngineException When it does not lend the place in that form.
     */
    public function lend(string $form): object;

    /** The window may have changed size or scale: a place it lends is sized to the window. */
    public function resized(): void;

    /** Lets go of everything it made for the window. Nothing is shown or lent after this. */
    public function release(): void;
}
