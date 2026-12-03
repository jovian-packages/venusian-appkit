---
type: Module
title: Stager
description: The 'appkit' stager of topside's staged windows - AppkitStager on the process's one Appkit, AppkitStagedWindow, the package's surface manager and AppkitSurface contract, the layer and metal kinds, the provider and the config key.
resource: src/Windows/AppkitStager.php
tags: [appkit, staged-windows, macos]
status: draft
generated: { by: claude-sonnet/5.5, at: 2026-12-03T06:50:31Z }
sources:
  - id: stager
    resource: src/Windows/AppkitStager.php
    title: AppkitStager
  - id: window
    resource: src/Windows/AppkitStagedWindow.php
    title: AppkitStagedWindow
  - id: surfaces
    resource: src/Windows/Surfaces/
    title: AppkitSurfaceManager, LayerSurface and MetalSurface
  - id: contract
    resource: src/Windows/Contracts/AppkitSurface.php
    title: AppkitSurface
  - id: layer
    resource: src/Concerns/ShowsMemoryOnLayer.php
    title: ShowsMemoryOnLayer
  - id: provider
    resource: src/Providers/VenusianAppkitServiceProvider.php
    title: VenusianAppkitServiceProvider
---

# What is there

Beside the toolkit adapter, the package is the `appkit` stager for topside's staged windows (`Surface\Contracts\Windows`): a whole NSWindow with no toolkit in it, which shows the frame an engine draws or lends its place to a GPU driver.

| Piece | What it is |
|---|---|
| `VenusianAppkitServiceProvider` | binds `appkit.application`, the one [Appkit](/architecture/session.md#one-appkit) of the process, and `appkit.surfaces`, the stager's surface manager; after the toolkit adapter's own boot, registers `appkit` with `Windows::extend()`. Registering builds nothing[^provider] |
| `AppkitStager` | refuses off macOS and without ext-appkit; at the first window, the shared Appkit's delegate slot, `finishLaunching()` and a counted `connect()`; `open()` makes a hidden NSWindow with a title bar (titled, closable, miniaturizable, resizable), `setReleasedWhenClosed(false)`, centered, and hands it to the kind `appkit.backend.stage.surface` names; `pump()` is `Appkit::pump(0)`, one turn of the event queue without waiting, through the same Appkit as the toolkit session[^stager] |
| `AppkitStagedWindow` | extends topside's `StagedWindow`. `size()` is the content area in points; pixel size and scale are the content view's backing conversion; formats, the showing of a frame and the place it lends are its kind's. `show()` activates the application and orders the window front, as the toolkit window does. An `ObjCDelegate('NSWindowDelegate')` hears `windowWillClose:`, which closes it, and `windowDidResize:`, `windowDidChangeBackingProperties:` and `windowDidChangeScreen:`, which call `sizeChanged()`; the kind sizes its place first, then the window draws again. `close()` closes the NSWindow; the delegate is let go, the kind releases and `closed()` runs, once[^window] |
| `AppkitSurfaceManager`, `AppkitSurface` | the package's own manager, a new surface for each window, and the contract of a kind: `attach(NSWindow)`, `formats()`, `show(PixelMemory, array $rects)`, `lends()`, `lend(string $form)`, `resized()`, `release()`[^contract] |
| `LayerSurface` | the `layer` kind, below[^surfaces] |
| `MetalSurface` | the `metal` kind, below[^surfaces] |

# The layer kind

The AppKit canvas's way: the content view is layer-backed, and the frame's memory becomes the layer's contents at the backing scale, through a direct data provider (Core Graphics reads it in place) and a premultiplied BGRA sRGB image. One format, premultiplied BGRA. The canvas and the kind share that code in `ShowsMemoryOnLayer`.[^layer] AppKit has no rule against closing a window from its own callbacks, so nothing is deferred.

# The metal kind

The content view hosts a `CAMetalLayer` of `ext-metal` (`setWantsLayer(true)`, then `setLayer()` with the layer as a `CALayer`), and the window lends it: its `surface()` states `CAMetalLayer` in `lends()`, and `lend()` answers that one layer while the window lives. The layer's drawable size and contents scale are set at attach and at every resize, backing or screen change, to the view's size in pixels and its backing scale; its device and pixel format are the GPU driver's to set. It shows no pixel memory: `formats()` is empty and a frame in memory is refused. On close the view lets the layer go before the window is gone. The manager refuses the kind without `ext-metal`, which is in the package's `suggest`.

Checked once by hand on macOS: `Gpu::target()` of the lent layer, with `jovian/venusian-metal` registered and `gpu.default` `metal`, answers a `MetalSwapTarget` in BGRA8, the same one when asked again.

# Config

`config/appkit.php` holds `backend.stage.surface`, `env('APPKIT_SURFACE', 'layer')`: the kind a staged window is made with, `layer` or `metal`, fixed when the window is created. Its one default is there.

[^provider]: src/Providers/VenusianAppkitServiceProvider.php
[^stager]: src/Windows/AppkitStager.php
[^window]: src/Windows/AppkitStagedWindow.php
[^contract]: src/Windows/Contracts/AppkitSurface.php
[^surfaces]: src/Windows/Surfaces/
[^layer]: src/Concerns/ShowsMemoryOnLayer.php
