<?php

declare(strict_types=1);

use Jovian\Toolkits\Appkit\UI\AppkitCanvas;
use Surface\Contracts\Engines\EngineException;
use Surface\Contracts\Engines\Frame;
use Surface\Contracts\Engines\FrameOutcome;
use Surface\Contracts\Targets\Target;
use Surface\Contracts\Toolkits\Mail\Views\CanvasResized;
use Surface\Contracts\Toolkits\UI\TKPrimitive;
use Surface\Engines\FrameResponse;
use Surface\Engines\PixelMemory;
use Surface\NutsAndBolts\FormatSpec;

/*
| A canvas is a layer-backed view that is also a target: surface() reports its pixel size and the one format it
| shows, present() puts a frame's memory on the view, and a watched canvas says once when its size changes.
*/

beforeEach(fn () => closeAll());
afterEach(fn () => closeAll());

require_once dirname(__DIR__).'/bin/canvas-pattern.php';

/** A frame that gives only $memory as pixel memory. */
function memoryFrame(PixelMemory $memory): Frame
{
    return new class($memory) implements Frame {
        public function __construct(private PixelMemory $memory) {}

        public function size(): array
        {
            return [$this->memory->width, $this->memory->height];
        }

        public function scale(): float
        {
            return 1.0;
        }

        public function gives(): array
        {
            return [PixelMemory::class];
        }

        public function give(string $form): object
        {
            return $form === PixelMemory::class ? $this->memory : throw EngineException::formNotGiven($form, $this->gives());
        }

        public function release(): void {}
    };
}

/** @return list<CanvasResized> */
function canvasResizes(array $mail): array
{
    return array_values(array_filter($mail, fn (object $m): bool => $m instanceof CanvasResized));
}

it('is the canvas the driver makes when a group asks for one, a primitive and a target', function (): void {
    $window = openWindow('main', 400, 300);
    $canvas = $window->column('root')->canvas('picture');

    expect($canvas)->toBeInstanceOf(AppkitCanvas::class)
        ->and($canvas)->toBeInstanceOf(TKPrimitive::class)
        ->and($canvas)->toBeInstanceOf(Target::class);
});

it('reports its size in units times its window\'s scale, in premultiplied BGRA', function (): void {
    $window = openWindow('main', 400, 300);
    $canvas = $window->column('root')->canvas('picture')->fill();
    pumpFor(0.3);

    $surface = $canvas->surface();
    $scale = $window->native()->backingScaleFactor();
    [$width, $height] = $canvas->size();

    expect($surface->size())->toBe([(int) round($width * $scale), (int) round($height * $scale)])
        ->and($surface->formats())->toHaveCount(1)
        ->and($surface->formats()[0]->equals(FormatSpec::bgra8Premultiplied()))->toBeTrue();
});

it('puts a frame\'s memory on its view: red top-left, green top-right, blue bottom-left, white bottom-right', function (): void {
    $window = openWindow('main', 480, 320);
    $canvas = $window->column('root')->canvas('picture')->fill();
    pumpFor(0.3);
    [$width, $height] = $canvas->surface()->size();
    $memory = canvasPatternMemory($width, $height);

    $canvas->present(new FrameResponse(memoryFrame($memory), FrameOutcome::DRAWN, [[0, 0, $width, $height]], []));

    expect(array_map('bin2hex', canvasPatternReadings($canvas->native()->layer()->contents())))
        ->toBe(array_map('bin2hex', canvasPatternExpected()));
});

it('says once when its size changes while watched, not when unwatched, and not once removed', function (): void {
    $window = openWindow('main', 400, 300);
    $canvas = $window->column('root')->canvas('picture')->fill();
    $canvas->watchSize();
    pumpFor(0.3);
    takeMail();
    $before = $canvas->surface()->size();

    nativeResize($window, 500, 350);
    pumpFor(0.3);
    $watched = canvasResizes(takeMail());
    $after = $canvas->surface()->size();

    $canvas->watchSize(false);
    nativeResize($window, 450, 300);
    pumpFor(0.3);
    $unwatched = canvasResizes(takeMail());

    $canvas->watchSize();
    pumpFor(0.3);
    takeMail();
    $canvas->remove();
    nativeResize($window, 520, 320);
    pumpFor(0.3);

    expect($watched)->toHaveCount(1)
        ->and([$watched[0]->width, $watched[0]->height])->toBe($after)
        ->and($after)->not->toBe($before)
        ->and($unwatched)->toBe([])
        ->and(canvasResizes(takeMail()))->toBe([]);
});
