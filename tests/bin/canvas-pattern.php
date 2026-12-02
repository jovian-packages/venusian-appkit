<?php

declare(strict_types=1);

use Surface\Engines\PixelMemory;
use Surface\NutsAndBolts\FormatSpec;

/*
| The canvas pattern, shared by tests/Integration/CanvasTest.php and tests/bin/canvas-probe.php: mid gray with a
| square in each corner, red top-left, green top-right, blue bottom-left, white bottom-right, so a flip or a channel
| swap shows. It is written by Core Graphics into memory Core Graphics allocates, and read back one pixel at a time.
*/

/** @return array<string, string> each corner's name and its expected B G R A bytes */
function canvasPatternExpected(): array
{
    return [
        'top-left (red)' => "\x00\x00\xff\xff",
        'top-right (green)' => "\x00\xff\x00\xff",
        'bottom-left (blue)' => "\xff\x00\x00\xff",
        'bottom-right (white)' => "\xff\xff\xff\xff",
    ];
}

/** The pattern at $width × $height pixels, premultiplied BGRA, in memory its bitmap context owns and keeps alive. */
function canvasPatternMemory(int $width, int $height): PixelMemory
{
    $context = CGBitmapContext::create(0, $width, $height, 8, $width * 4, CGColorSpace::createWithName(kCGColorSpaceSRGB), kCGImageAlphaPremultipliedFirst | kCGBitmapByteOrder32Little);
    $side = (float) intdiv(min($width, $height), 4);
    [$w, $h] = [(float) $width, (float) $height];

    // Core Graphics' user space has its origin at the bottom left: "top" is y = height − side
    $context->setRGBFillColor(0.5, 0.5, 0.5, 1.0);
    $context->fillRect(new NSRect(0.0, 0.0, $w, $h));
    foreach ([[1.0, 0.0, 0.0, 0.0, $h - $side], [0.0, 1.0, 0.0, $w - $side, $h - $side], [0.0, 0.0, 1.0, 0.0, 0.0], [1.0, 1.0, 1.0, $w - $side, 0.0]] as [$r, $g, $b, $x, $y]) {
        $context->setRGBFillColor($r, $g, $b, 1.0);
        $context->fillRect(new NSRect($x, $y, $side, $side));
    }

    return new PixelMemory($context->getData(), $width, $height, $width * 4, FormatSpec::bgra8Premultiplied(), $context);
}

/**
 * One pixel of the layer's image at the center of each corner square, by name: the image cut
 * to that pixel (in the image's own top-left coordinates) and drawn into a 1×1 bitmap context, whose 4 bytes are read.
 *
 * @return array<string, string>
 */
function canvasPatternReadings(CGImage $image): array
{
    [$width, $height] = [$image->getWidth(), $image->getHeight()];
    $mid = intdiv(intdiv(min($width, $height), 4), 2);
    $points = [
        'top-left (red)' => [$mid, $mid],
        'top-right (green)' => [$width - 1 - $mid, $mid],
        'bottom-left (blue)' => [$mid, $height - 1 - $mid],
        'bottom-right (white)' => [$width - 1 - $mid, $height - 1 - $mid],
    ];

    $readings = [];
    foreach ($points as $name => [$x, $y]) {
        $pixel = CGImage::createWithImageInRect($image, new NSRect((float) $x, (float) $y, 1.0, 1.0));
        $memory = CFData::createMutable(null, 0);
        $memory->setLength(4);
        $context = CGBitmapContext::create($memory->getMutableBytePtr(), 1, 1, 8, 4, CGColorSpace::createWithName(kCGColorSpaceSRGB), kCGImageAlphaPremultipliedFirst | kCGBitmapByteOrder32Little);
        $context->setBlendMode(CGBlendMode::COPY);
        $context->drawImage(new NSRect(0.0, 0.0, 1.0, 1.0), $pixel);
        $memory->getBytes(new CFRange(0, 4), $bytes);
        $readings[$name] = $bytes;
    }

    return $readings;
}
