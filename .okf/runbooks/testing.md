---
type: Runbook
title: Testing
description: Pest suite against the real toolkit in a workbench of path repos; macOS only.
resource: tests/
tags: [appkit, pest]
status: draft
generated: { by: claude-sonnet/5.5, at: 2026-12-03T06:50:31Z }
sources:
  - id: pest
    resource: tests/Pest.php
    title: tests/Pest.php
---

# Overview

`--testsuite=Windowless` puts nothing on screen: the application is never activated and no window presented. The Integration suite drives the real toolkit: windows appear on screen. One driver per process (one application per process), built in `tests/Pest.php` with a `ControlPanel` container holding `config`, `toolkit-bridge`, `toolkit-windows`; helpers `driver()`, `session()`, `takeMail()` (empties the outbox), `pumpFor($seconds)` and `pumpUntil($condition, $seconds)`, both through the real sleeper (`ToolkitPump::sleep`, which flushes latest mail per pump as the loop does).[^pest]

Covers: session lifecycle, budgeted wait, loop join (kqueue/epoll fd ends the toolkit sleep), open/close/focus mail, menu build, item/toggle/quit mail, About, default bar, profile swap; primitives (`tests/Primitives/`): containers and layout, every leaf's native state and mail, resize mail, table, video (`tests/Integration/VideoTest.php`: `tests/fixtures/clip.mp4`, 1.2 s 160 x 120 H.264, and `tone.m4a`, 1 s AAC, from disk and from PHP's built-in server with byte ranges, `fixtures/serve.php`; one case makes a volume of its own with `hdiutil` and detaches it after), every video case once for each driver (`webview`, `avkit`; the case reads the player's own state, the element through WebKit or the `AVPlayer`), the video manager (`tests/Windowless/VideoManagerTest.php`, with the avkit driver refused in a PHP whose autoloader has no jovian/venusian-avkit). The workbench also needs a path repository for `jovian/venusian-avkit`.

The stager's `metal` cases (`tests/Integration/StagerTest.php`) need `ext-metal` loaded and are skipped with that name without it; their windows stay hidden.

Every primitive test file closes all windows before and after each test: an open window's events end a budgeted wait early. Wait on conditions (`pumpUntil`) with generous limits, never a fixed pump, for activation and playback: under machine load a fixed 0.3 s missed key status. Presenting a window posts `WindowFocused`; drain it before asserting on later mail.

Workbench (never the repo root):

1. Copy the package (no vendor) to a scratch dir.
2. Path repositories, symlinked: `<framework>/src/Voyager/*`, `<surface>/src/Surface/*`.
3. `composer install`; `php84 vendor/bin/pest` and `zhp vendor/bin/pest`.

Delete the workbench (and Pi copy) after.

Canvas probe, for a person to look at: from the workbench, `zhp -d pcov.enabled=0 tests/bin/canvas-probe.php` opens a 480 × 320 window titled "Canvas probe" showing red top-left, green top-right, blue bottom-left and white bottom-right on mid gray for 20 seconds, prints what should be seen and each corner's reading by name, and exits 0 when every reading is the expected one, 1 when any is not. The pattern and the one-pixel readings are in `tests/bin/canvas-pattern.php`, shared with `CanvasTest`.

[^pest]: tests/Pest.php
