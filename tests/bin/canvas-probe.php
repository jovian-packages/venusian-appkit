<?php

declare(strict_types=1);

/*
| Shows the canvas pattern in a 480 × 320 window for 20 seconds and says what should be seen. Run from a workbench copy
| of the package with its dependencies installed:
|
|     zhp -d pcov.enabled=0 tests/bin/canvas-probe.php
|
| It prints each corner's reading by name and exits 0 when every reading is the one expected, 1 when any is not.
*/

use Jovian\Toolkits\Appkit\Providers\VenusianAppkitServiceProvider;
use Surface\Contracts\Engines\EngineException;
use Surface\Contracts\Engines\Frame;
use Surface\Contracts\Engines\FrameOutcome;
use Surface\Core\Providers\TopsideServiceProvider;
use Surface\Engines\FrameResponse;
use Surface\Engines\PixelMemory;
use Surface\Toolkits\EventLoop\ToolkitPump;
use Surface\Toolkits\ToolkitAdapters;
use Voyager\Config\Repository;
use Voyager\Core\RenderedInstance;

require dirname(__DIR__, 2).'/vendor/autoload.php';
require __DIR__.'/canvas-pattern.php';

$app = new RenderedInstance(sys_get_temp_dir());
$app->registerInstance('config', new Repository(['app' => ['name' => 'Canvas probe'], 'toolkits' => ['default' => 'appkit']]));
$app->register(TopsideServiceProvider::class);
$app->register(VenusianAppkitServiceProvider::class);
$app->boot();

$session = ToolkitAdapters::driver()->connect();
$pump = new ToolkitPump($session);
$pumpFor = static function (float $seconds) use ($pump): void {
    $until = microtime(true) + $seconds;
    while (microtime(true) < $until) {
        $pump->sleep(10_000_000);
    }
};

$window = ToolkitAdapters::driver()->open('canvas-probe', 480, 320);
$window->setTitle('Canvas probe');
$canvas = $window->column('root')->canvas('picture')->fill();
$window->present();
$pumpFor(0.5);

[$width, $height] = $canvas->surface()->size();
$memory = canvasPatternMemory($width, $height);
$frame = new class($memory) implements Frame {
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
$canvas->present(new FrameResponse($frame, FrameOutcome::DRAWN, [[0, 0, $width, $height]], []));
$pumpFor(0.2);

echo "You should see: red top-left, green top-right, blue bottom-left, white bottom-right.\n";
printf("Canvas: %d × %d pixels at scale %.1f\n", $width, $height, $canvas->surface()->scale());

$expected = canvasPatternExpected();
$passed = true;
foreach (canvasPatternReadings($canvas->native()->layer()->contents()) as $name => $bytes) {
    $ok = $bytes === $expected[$name];
    $passed = $passed && $ok;
    printf("  %-22s B G R A %s  expected %s  %s\n", $name, bin2hex($bytes), bin2hex($expected[$name]), $ok ? 'ok' : 'WRONG');
}
echo $passed ? "PASS: every reading is the one expected.\n" : "FAIL: a reading is not the one expected.\n";

$pumpFor(20.0);
$window->close();
$pumpFor(0.1);

exit($passed ? 0 : 1);
