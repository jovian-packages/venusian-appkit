<?php

declare(strict_types=1);

use Surface\Windows\Windows;
use Surface\NutsAndBolts\FormatSpec;
use Surface\Contracts\Windows\StagedWindow;
use Surface\Contracts\Engines\EngineException;
use Surface\Contracts\Windows\WindowException;
use Jovian\Toolkits\Appkit\Windows\AppkitStager;
use Jovian\Toolkits\Appkit\Windows\AppkitStagedWindow;

/*
| The 'appkit' stager and its windows, through topside's Windows facade. Every value a test compares is read back from
| AppKit or from the window itself; a window is opened hidden and never shown.
*/

beforeEach(function (): void {
    toolkitApp();
    config(['windows.default' => 'appkit']);
});

it('registers the appkit stager with topside\'s windows', function (): void {
    expect(Windows::stager('appkit'))->toBeInstanceOf(AppkitStager::class)
        ->and(Windows::stager())->toBe(Windows::stager('appkit'));
});

describe('a layer window', function (): void {
    beforeEach(function (): void {
        $this->window = Windows::open('Orrery', 320, 240);
    });

    afterEach(function (): void {
        $this->window->close();
    });

    it('is a staged window, open and hidden, with the title and size it was opened with', function (): void {
        expect($this->window)->toBeInstanceOf(AppkitStagedWindow::class)
            ->and($this->window)->toBeInstanceOf(StagedWindow::class)
            ->and($this->window->isOpen())->toBeTrue()
            ->and($this->window->native()->isVisible())->toBeFalse()
            ->and($this->window->native()->title())->toBe('Orrery')
            ->and($this->window->title())->toBe('Orrery')
            ->and($this->window->size())->toBe([320, 240]);
    });

    it('hands an engine its size in pixels, its size times its scale, and lends nothing', function (): void {
        $surface = $this->window->surface();
        [$width, $height] = $this->window->size();

        expect($surface->size())->toBe([(int) round($width * $surface->scale()), (int) round($height * $surface->scale())])
            ->and($surface->scale())->toBeGreaterThan(0.0)
            ->and($surface->lends())->toBe([]);
    });

    it('shows premultiplied BGRA, its kind\'s one format', function (): void {
        expect($this->window->surface()->formats())->toEqual([FormatSpec::bgra8Premultiplied()]);
    });

    it('takes a new title and a new size', function (): void {
        $this->window->setTitle('Sky')->resize(400, 300);

        expect($this->window->title())->toBe('Sky')
            ->and($this->window->native()->title())->toBe('Sky')
            ->and($this->window->size())->toBe([400, 300]);
    });

    it('closes once: no longer open, no size, and nothing more asked of it', function (): void {
        $this->window->close();
        $this->window->close();

        expect($this->window->isOpen())->toBeFalse()
            ->and($this->window->native())->toBeNull()
            ->and($this->window->surface()->size())->toBe([0, 0])
            ->and(fn () => $this->window->show())->toThrow(WindowException::class, "The window 'Orrery' is closed.");
    });
});

// The 'metal' kind makes its CAMetalLayer with ext-metal: without it these are skipped by name.
describe('a metal window', function (): void {
    beforeEach(function (): void {
        config(['appkit.backend.stage.surface' => 'metal']);
        $this->window = Windows::open('Orrery', 320, 240);
    });

    afterEach(function (): void {
        $this->window->close();
        config(['appkit.backend.stage.surface' => 'layer']);
    });

    it('lends a CAMetalLayer and shows no pixel memory', function (): void {
        $surface = $this->window->surface();

        expect($surface->lends())->toBe([CAMetalLayer::class])
            ->and($surface->formats())->toBe([])
            ->and($surface->lend(CAMetalLayer::class))->toBeInstanceOf(CAMetalLayer::class);
    });

    it('lends the same layer each time, the one its content view hosts', function (): void {
        $layer = $this->window->surface()->lend(CAMetalLayer::class);

        expect($this->window->surface()->lend(CAMetalLayer::class))->toBe($layer)
            ->and($this->window->native()->contentView()->layer()->pointer())->toBe($layer->pointer());
    });

    it('keeps the layer at the window\'s size in pixels and its scale, a resize included', function (): void {
        $layer = $this->window->surface()->lend(CAMetalLayer::class);
        $sized = function () use ($layer): array {
            $surface = $this->window->surface();
            $drawable = $layer->drawableSize();

            return [[(int) $drawable->width, (int) $drawable->height], $layer->contentsScale(), $surface->size(), $surface->scale()];
        };

        [$drawable, $contents, $pixels, $scale] = $sized();
        expect($drawable)->toBe($pixels)->and($contents)->toBe($scale);

        $this->window->resize(400, 300);

        [$drawable, $contents, $pixels, $scale] = $sized();
        expect($this->window->size())->toBe([400, 300])
            ->and($drawable)->toBe($pixels)
            ->and($contents)->toBe($scale);
    });

    it('refuses a form it does not lend, by name', function (): void {
        expect(fn () => $this->window->surface()->lend(CALayer::class))
            ->toThrow(EngineException::class, 'This surface does not lend its place as CALayer. It lends: CAMetalLayer.');
    });

    it('lets the layer go before the window closes, and lends nothing after', function (): void {
        $surface = $this->window->surface();
        $layer = $surface->lend(CAMetalLayer::class);
        $view = $this->window->native()->contentView();

        $this->window->close();

        expect($view->layer()?->pointer())->not->toBe($layer->pointer())
            ->and(fn () => $surface->lend(CAMetalLayer::class))->toThrow(WindowException::class, "The window 'Orrery' is closed.");
    });
})->skip(! extension_loaded('metal'), 'ext-metal is not loaded');
