<?php

namespace Jovian\Toolkits\Appkit\Concerns;

use CALayer;
use CGImage;
use CGColorSpace;
use CGDataProvider;
use Surface\Engines\PixelMemory;

/**
 * Shows a frame's memory as a layer's contents: a direct data provider over the memory (Core Graphics reads it in
 * place), a premultiplied BGRA image of it in sRGB, set as the layer's contents at the backing scale. The whole memory
 * becomes the contents, so the changed rects are not needed. The provider and the image stay until the next memory is
 * shown or the contents are let go.
 */
trait ShowsMemoryOnLayer
{
    private ?CGDataProvider $layer_provider = null;

    private ?CGImage $layer_image = null;

    /** Sets $memory as $layer's contents, at $scale backing pixels to a point. */
    protected function showMemoryOnLayer(?CALayer $layer, PixelMemory $memory, float $scale): void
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

        $layer?->setContentsScale($scale);
        $layer?->setContents($image);
        $this->layer_provider = $provider;
        $this->layer_image = $image;
    }

    /** Takes the image off $layer and lets go of it and its provider. */
    protected function releaseLayerContents(?CALayer $layer): void
    {
        $layer?->setContents(null);
        $this->layer_image = null;
        $this->layer_provider = null;
    }
}
