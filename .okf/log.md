# Log

## 2026-12-03

* **Build**: the `metal` kind of staged window: `MetalSurface` hosts a `CAMetalLayer` in the content view and lends it through the window's `surface()`, kept at the view's size in pixels and its scale, let go before the window closes; `AppkitSurface` gains `lends()`, `lend()` and `resized()`; the manager refuses the kind without `ext-metal` (`suggest`, and built in CI). [Stager](/architecture/stager.md#the-metal-kind). Run by the [runbook](/runbooks/testing.md): `tests/Integration/StagerTest.php`, 11 passed.

## 2026-12-02

* **Build**: the `appkit` stager of topside's staged windows: `AppkitStager` on the one `Appkit`, `AppkitStagedWindow`, `AppkitSurfaceManager` with the `AppkitSurface` contract, and the `layer` kind on `ShowsMemoryOnLayer`; the provider registers `appkit` with `Windows::extend()` and `appkit.surfaces`; `config/appkit.php` gains `backend.stage.surface`. `composer.json` requires the windows, engines and nuts-and-bolts components; the four `suggest` lines for a canvas lending to GPU engines go, as nothing does it. [Stager](/architecture/stager.md). Run by the [runbook](/runbooks/testing.md): `tests/Integration/StagerTest.php`, 6 passed.

* **Change**: `ShowsMemoryOnLayer`, the canvas's layer code as a trait the canvas and the stager's `layer` kind share; no change of behavior. `tests/Integration/CanvasTest.php`, 4 passed.

* **Change**: one `Appkit` per process, the provider's singleton `appkit.application`, taken by the toolkit session in place of its own `new Appkit()`, so the stager's pump and the session's go through one dispatch with every withholder. `finishLaunching()` runs once; `connect()` and `disconnect()` are counted, `PROHIBITED` only when the last user disconnects. [Session](/architecture/session.md). Run by the [runbook](/runbooks/testing.md): `tests/Integration/SessionTest.php`, 4 passed.

* **Revision**: `CanvasTest` has four cases, through public calls only: the driver makes the canvas; `surface()` is its size in units times its window's scale, in premultiplied BGRA; `present()` puts the corner pattern on the view (four corners read back, no gray: that byte was measured on one machine); a watched canvas posts one `CanvasResized` at its new pixel size when its window is resized, none when unwatched, none once removed. The probe's sentence drops the gray.

* **Removal**: the `CanvasTest` case on a windowless canvas's scale: a canvas is never in no window, and the case told its two answers apart only on a machine with screens of two scales.

* **Correction**: `CanvasTest` compares a windowless canvas's scale with AppKit's own answer for a view in no window, not with `NSScreen::mainScreen()` (the key window's screen, which earlier tests can move to a 1× screen), and puts the window on a screen of another scale when there is one, so the two answers differ in the test.

* **Canvas proof**: `tests/bin/canvas-pattern.php` writes the corner pattern through ext-appkit's `CGBitmapContext` fills into memory Core Graphics allocates and reads one pixel per corner back from the layer's image; `CanvasTest` checks the five readings, and `tests/bin/canvas-probe.php` shows the pattern for 20 s, prints the readings by corner and exits non-zero on a wrong one ([testing](/runbooks/testing.md)). Mid gray 0.5 lands as 0x80. Probe run on this Mac: 960 × 640 at scale 2.0, PASS.

* **Canvas**: `AppkitCanvas` (topside `TKCanvas`), mapped in the driver beside `AppkitImage` ([UI primitives](/architecture/ui-primitives.md)): pixel size and scale through `convertSizeToBacking()`, `bgra8Premultiplied`, `present()` as a direct data provider, a `CGImage` and the layer's contents, kept until the next one; a watched canvas hears its window's backing-properties and screen notifications. Needs ext-appkit's `NSWindowDidChangeBackingPropertiesNotification` / `NSWindowDidChangeScreenNotification` and, in its tests, `CGBitmapContext::getData()`. Its window's NSWindow exists from before the canvas is made until after it is removed, so the window observers are added whenever watching starts, once (a second set is never added), and removed on release. Pinned by `tests/Integration/CanvasTest.php`; the suite 322 passed on Homebrew PHP 8.4 NTS and ZTS from a workbench copy.

## 2026-11-28

* **CI**: `.github/workflows/tests.yml` builds ext-avkit after ext-appkit, both from their `0.11.x` branches, as jovian/venusian-avkit's workflow does. `require-dev` has jovian/venusian-avkit, which requires ext-avkit, so `composer update` failed on every cell with ext-avkit missing.

* **Version**: 0.11.3 in composer.json, with ext-appkit `^0.11.3`; nothing else changed.

## 2026-11-27

* **Update**: [UI primitives](/architecture/ui-primitives.md), [Video](/design/video.md): the `avkit` video driver (`src/Video/Avkit/`) on jovian/venusian-avkit (a `suggest`, checked when the driver is made). Every video case runs on both drivers. 315 tests on NTS and ZTS.
* **Update**: [UI primitives](/architecture/ui-primitives.md), [Video](/design/video.md): `AppkitVideo` on `TKVideo`, stages 1 and 2 of the approved design. `AppkitVideoManager` (`appkit.video.driver`, default `webview`) with `AppkitVideoDriver`, `AppkitVideoPlayer` and `AppkitVideoListener`; `WebViewVideoPlayer` shows the media as a `WKWebView`'s document. `AppkitWindow::adapter()`, `AppkitAdapterDriver::video()`. `tests/Integration/VideoTest.php` (17 cases) and `tests/Windowless/VideoManagerTest.php` (4); 296 tests on NTS and ZTS.
* **Update**: [Video](/design/video.md): the draft now holds the `avkit` driver (AVPlayer through jovian/venusian-avkit, a suggestion verified when the driver is made) and the three ext-avkit bindings it needs: exact seek and the failed-to-play-to-end notification with its error key. Still waiting for approval.
* **Creation**: [Video](/design/video.md): a draft design for TKVideo on AppKit, waiting for approval. A video manager with drivers in this package; the default `webview` driver shows the media as a WKWebView's document, which is the route that plays a local file on any volume. Probe results are in the document. No code yet.
* **Update**: [UI primitives](/architecture/ui-primitives.md): a dropdown's option icons and icon-only face (topside 1a701c6), on the pop-up button's items and cell. The file-or-symbol icon and a file's symbol size move to `UI/Support/AppkitIcon`, shared with the button. 275 tests on NTS and ZTS.

## 2026-11-26

* **Fix**: [UI primitives](/architecture/ui-primitives.md): a slider posts its value during a drag, not at release. It takes the press from a local event monitor and has its cell track it one event at a time (ext-appkit `NSControl` cell and `NSCell`'s three tracking steps), so AppKit's tracking loop never holds the pump. 272 tests on NTS and ZTS.
* **Fix**: [UI primitives](/architecture/ui-primitives.md): a button's icon file is drawn at the size an SF Symbol has in that button (16 points at the system font size, in proportion to its font), not at the file's own size; ext-appkit `NSImage` setSize: and `NSFont` systemFontSize. 269 Integration tests on NTS.
* **Update**: [UI primitives](/architecture/ui-primitives.md), [Window](/architecture/window.md): topside 9ca0235. A view reports its size (`applyWatchSize()` in `AppkitNative`: frame-change notification, observer removed when watching stops and at release); a save panel (`NSSavePanel` as a sheet, `closeSave()` ends it); `AppkitFlow` on `TKFlow` (children placed by constraint constants from their fitting size, wrapping at the flow's width, height as a floor at the lines; a notification's lining up on a zero-delay timer, because AppKit does not lay out again a constant changed inside a layout pass). `tests/Integration/ViewResizedTest.php` (3), `SaveTest.php` (4), `FlowTest.php` (9).
* **Update**: [UI primitives](/architecture/ui-primitives.md): a label truncates (topside dd88b89): `TRUNCATING_TAIL`, one line, compression resistance 490; wins over wrap. `tests/Integration/LabelTruncateTest.php` (3 cases); Integration 45 and Windowless 205 pass on 8.4 NTS and ZTS.
* **Update**: [UI primitives](/architecture/ui-primitives.md): margin of a split pane and of a scroll view's content. Each is a holder `NSView` with the child pinned inside by its margin (`PinsInMargin`, shared with the tab page's pins); a hidden split pane is hidden with its child. `tests/Integration/MarginTest.php` (3 cases); Integration 42 and Windowless 205 pass on 8.4 NTS and ZTS. Checked in the app on AppKit: the story's 780 pt column centred in its scroll view (x 122 of 1024).
* **Update**: [Session](/architecture/session.md), [Menu bar](/architecture/menu-bar.md): `applyColorScheme()` sets the application's appearance (dark or light Aqua, nil for system; needs ext-appkit 0d3836f); `StandardKind::PASTE_AND_MATCH_STYLE` is `pasteAsPlainText:`. Tests in `tests/Integration/SessionTest.php` and `tests/Windowless/MenuBarTest.php`.

* **Update**: [UI primitives](/architecture/ui-primitives.md): `AppkitScrollView` reports scrolling (topside's `watchScroll()`). `tests/Integration/ScrollViewWatchTest.php` (3 cases) on 8.4 NTS and ZTS.
* **Update**: [UI primitives](/architecture/ui-primitives.md), [Window](/architecture/window.md): `ButtonStyle::HELP` as the help bezel (needs ext-appkit 0d48479); `openUrl()` through `NSWorkspace`. `tests/Integration/ButtonStyleTest.php` (2 cases); 239 Pest tests on 8.4 NTS and ZTS.
* **Update**: [Window](/architecture/window.md): alerts (topside 85ef6af), an `NSAlert` sheet; Return on the default, Esc on the cancel unless it is also the default. `tests/Integration/AlertTest.php` (6 cases) on 8.4 NTS and ZTS.
* **Update**: [UI primitives](/architecture/ui-primitives.md): `AppkitWebView` on Topside's `TKWebView` (`WKWebView`, a strongly held `WKNavigationDelegate`, loaded and failed mail, live url/title/isLoading); button padding as width and height constraints at priority 800 from the intrinsic size, rebuilt on every title, icon and icon-position change, an even split left/right. `imageHugsTitle` (bound in ext-appkit 7315842) is on while a button is padded, so title and icon are one centred group: `0 16` on a trailing-arrow button measured 19 pt from the left to the title and 20 pt from the arrow to the right edge (16 plus glyph bearings, 3 and 2 unpadded). YouTube embed shown in a real window on NTS and ZTS. 231 Pest tests on NTS and ZTS.

* **Update**: [UI primitives](/architecture/ui-primitives.md): homogeneous columns and rows (FILL_EQUALLY and ties at 999 among shown children; FILL_EQUALLY alone gave way to a wrapping label and a pull to zero). 11 real-window checks and 223 Pest tests on NTS and ZTS. No ext-appkit change: setDistribution: and NSStackViewDistribution were bound.

## 2026-11-25

* **Fix**: [UI primitives](/architecture/ui-primitives.md): a child with a maximum width pulled toward its room at 700, above a window's size-stay-put (500) and a user's resize (510): opening a page with a capped column narrowed the window to the column's maximum (1024 to 820) and held it there. The pull is now 495, above a wrapping label's compression (490). Measured: the window keeps 1024, resizes to 1200 and to 720, the column is 780 and centred at 1024 and fills at 720. Pest 231 on 8.4 NTS and ZTS.
* **Update**: [UI primitives](/architecture/ui-primitives.md): label runs as an attributed string kept through font, colour and alignment changes; maximum size (required ceilings; a filling child grows to its maximum and sits by its Align); a button's icon after its label; a FIT picture's height by an `NSLayoutDimension` multiplier in the same layout pass (ext-appkit f95d01d); a drawer built visible and pushed on screen slides in as a toggle does. 33 real-window checks and 223 Pest tests on NTS and ZTS.
* **Update**: [UI primitives](/architecture/ui-primitives.md): a move follows Topside's `TKTransition::curve()`, `CAMediaTimingFunction::functionWithControlPoints()`: easeOutQuint in, easeInQuint out (0.91 of the way in at about 0.35 s of 1 s). FADE and SLIDE unchanged. 14 real-window checks and 223 Pest tests on NTS and ZTS.
* **Update**: [UI primitives](/architecture/ui-primitives.md): clickable groups (an `NSClickGestureRecognizer` that does not delay the press, so controls keep their clicks); `MOVE_*` transitions played by an overlay on its child's constraint constants, eased with `CAMediaTimingFunction`, unshown elsewhere; a view's cursor set only when it is under the pointer. ext-appkit f35b21f. 38 real-window checks and 223 Pest tests on NTS and ZTS.
* **Update**: [UI primitives](/architecture/ui-primitives.md): `AppkitOverlay` on Topside's `TKOverlay` (z-order by subview order, children placed with the stack's per-Align constraints, a covering child never sizes it); per-corner radius through `maskedCorners` with the largest radius, mapped by flippedness; clip through `clipsToBounds` (ext-appkit a984583), kept through radius changes. The stack reads Topside's `expands()`. 39 real-window checks and 223 Pest tests on NTS and ZTS.

## 2026-11-24

* **Update**: [UI primitives](/architecture/ui-primitives.md): a search field with a minimum height of 30 or more is AppKit's large control (`NSControl::setControlSize`, ext-appkit f6a12a4); a borderless search field keeps its bezel and drops its focus ring. The bright line round a bezeled field is the Increase Contrast setting (gone with `-increaseContrast 0`); the App Store's field is a group round a bare text field, not a bezel, which Topside's row, symbol button and borderless input compose. 101 real-window checks and 223 Pest tests on NTS and ZTS.

* **Fix**: [UI primitives](/architecture/ui-primitives.md): a borderless search field drew its text under the search button while editing (the field editor of an unbezeled NSSearchField starts at x=0, measured); a search field now keeps its bezel. A background on a field that draws none of its own (borderless, or any search field: NSSearchField draws no `backgroundColor`) goes on the layer, which the corner radius rounds. A null border colour is `NSColor::separatorColor` (ext-appkit cbd1384). A scroll view's content insets were measured as a document margin and rejected: they inset the scrollers too and did not place the document. 93 real-window checks and 223 Pest tests on NTS and ZTS.

* **Update**: [UI primitives](/architecture/ui-primitives.md): Topside's new settings. Padding per side and live (stacks, grid); margins kept by the stack (constraint constants, custom spacing, edge insets), the fixed (frames) and the tab view (page pins); tooltip; layer border; cursor through AppKit's cursor-update tracking (`Support/AppkitPointer`); button style, colour, font, alignment, icon and role; search field, borderless and read-only text input. Left unshown: MOVE, grid/scroll/split margins, maximum length, link colour. 87 real-window checks on NTS and ZTS; 223 Pest tests on both.
* **Version**: 0.11.2 in composer.json, with ext-appkit `^0.11.2`. 223 passed on Homebrew PHP 8.4.27 NTS and ZTS (`XDEBUG_MODE=off`).
* **Fix**: the application's placeholder delegate is an `ObjCDelegate` under the `NSObject` protocol, not `NSApplicationDelegate`. It answers no selector, and with ext-appkit the only extension loaded (as in CI) the runtime knows no `NSApplicationDelegate`, so every test failed there. 223 passed with only ext-appkit loaded, NTS and ZTS.
* **CI**: `.github/workflows/tests.yml` runs the whole suite on macos-15, PHP 8.4 and 8.5, NTS and ZTS, with ext-appkit built from its `0.11.x` branch and venusian/topside resolved from its `0.11.x` checkout.

## 2026-11-22

* **Creation**: [Menu bar](/architecture/menu-bar.md): stage 2b's AppKit bar on topside's TKMenuBar. 204 windowless tests on NTS and ZTS, and topside-dev driven through its menus with activation off. The real-window checks are still to be run.
* **Update**: [UI primitives](/architecture/ui-primitives.md): list, collection and tree on Topside's TK classes, in the primitive map.
* **Update**: [UI primitives](/architecture/ui-primitives.md): table and text area on Topside's TK classes, in the primitive map.
* **Update**: [UI primitives](/architecture/ui-primitives.md): scroll view, tab view, split view and grid on Topside's TK classes, in the primitive map.
* **Update**: [UI primitives](/architecture/ui-primitives.md): separator, progress bar, spinner, slider, toggle button, segmented control and image on Topside's TK classes, in the primitive map.

## 2026-11-21

* **Update**: [UI primitives](/architecture/ui-primitives.md): text input, combo box, date picker and link on Topside's TK classes; text styling moved from the label to `AppkitText`. 30 real-window checks pass.
* **Update**: [UI primitives](/architecture/ui-primitives.md): check box, switch and dropdown on Topside's `TKCheckbox`, `TKToggle`, `TKDropdown`, in the primitive map. 11 real-window checks pass.
* **Update**: [UI primitives](/architecture/ui-primitives.md): a stack's own hugging is 740, under its children's 750, so START and END alignment across a column or row no longer stretch the child. Checked in topside-dev with START, CENTER, END and FILL buttons in one column.
* **Creation**: [UI primitives](/architecture/ui-primitives.md): column, row, fixed, label and button on Topside's TK classes; the driver declares the primitive map and the window mounts the content column. 35 real-window harness checks pass. Commit 6eb1d79.
* **Update**: [Session](/architecture/session.md) rewritten for the Surface toolkit layer: `Appkit` (the Toolkit), `AppkitSession`, `AppkitAdapterDriver` replace the bridge session and driver; the window list and after-pump settle are Topside's. Commit `3599c1b`.
* **Creation**: [Window](/architecture/window.md): `AppkitWindow` on Topside's `ToolkitWindow` lifecycle; gains `isOpen()` and `native()`. Checked in a scratch topside-dev: open, resize from code, confirm-close and `close()` post the right mail.
* **Creation**: [Enabled cascade](/architecture/enabled-cascade.md): `CarriesEnabledDown` and `TakesInputFromAbove` in `src/UI/Concerns/`, since AppKit cannot pass a container's disabled state down. 11 checks on real NSView and NSButton widgets.
* **Update**: the provider is on `ToolkitAdapterServiceProvider` and builds no driver until `toolkits.default` asks for `appkit`.
* **Deprecation**: [Windows and menus](/architecture/windows-and-menus.md), [Staged windows](/architecture/staged-windows.md), [Primitives](/architecture/primitives.md) and [Input](/architecture/input.md) describe code now under `deprecated/` and `deprecated2/`; kept for history.
* Not reviewed: [Testing](/runbooks/testing.md) still describes the bridge-era helpers; `tests/Pest.php` builds the new driver, and the suite was not run. `config/appkit.php` (`backend.stage.color_space`) has no concept yet.

## 2026-11-19

* `AppkitColorSpace` names the Core Graphics color spaces: RGB (sRGB through BT.2020), HDR (Display P3 and BT.2100, HLG and PQ), grayscale, and CMYK, CIE XYZ, CIE Lab, and ACEScg. Each value is the `kCGColorSpace*` string `CGColorSpace::createWithName()` accepts.
* The native handle lends the `NSView` itself, not its address (Topside `70610dc`). [primitives](architecture/primitives.md)
* `AppkitCanvas` offers a native handle, kind `appkit.view`, the address of its `NSView`. Checked in a hidden window: the address is that view. [primitives](architecture/primitives.md)

## 2026-11-11

* Video through ext-avkit: `AVPlayer`, `AVPlayerItem`, `AVPlayerView` and `CMTime` moved from ext-appkit (0.11.2) to ext-avkit (^0.11.2), now required. `AppkitPlayer` calls the C-named `CMTimeMake()`, `CMTimeMakeWithSeconds()` and `CMTimeGetSeconds()` that replace `CMTime::make()`, `makeWithSeconds()` and `getSeconds()`. Full suite 499 passed on ZTS and NTS (the session budget test with `XDEBUG_MODE=off`).
* [Staged windows](architecture/staged-windows.md): native video in a staged window (`WindowCapability::Video`, `AppkitStagedVideo`); the AVPlayer code of `AppkitVideo` moved to the shared trait `AppkitPlayer`. `tests/StagedVideoTest.php`: 8 passed; `tests/Primitives/VideoTest.php`: 7 passed.

## 2026-11-10

* [Primitives](architecture/primitives.md): web view (`AppkitWebView`, `TKWebView`) over `WKWebView`. `tests/Primitives/WebViewTest.php`: 2 passed.
* [Primitives](architecture/primitives.md): list row status icons sit at the title line's trailing end, as GTK and Qt place them. `tests/Primitives/ItemViewsTest.php`: 5 passed.
* [Primitives](architecture/primitives.md): collection cells show `CollectionItem::$icons` on discs over the top-right corner, left of the action button. `tests/Primitives/ItemViewsTest.php`: 4 passed.
* [Primitives](architecture/primitives.md): date picker is the graphical calendar `NSDatePicker` (was text field and stepper), as GTK and Qt give a calendar. `tests/Primitives/LeavesTest.php`.
* [Primitives](architecture/primitives.md): scroll view shown again after being hidden scrolls to the top (APOD Today opened from another tab showed the post's bottom). `tests/Primitives/ContainersTest.php`: 22 passed.
* [Primitives](architecture/primitives.md): collection view: the next-turn relayout also lays out once at a cell a point taller, so an item given its own index back moves too (the APOD grid, shown after loading while hidden, kept one cell over the first). The update-reload added before named the wrong cause and is gone. `tests/Primitives/ItemViewsTest.php`: 3 passed; Stargazer checked 3 times.
* [Primitives](architecture/primitives.md): a FIT image's natural height follows its width (`AppkitImage::widthChanged()`). `tests/Primitives/LeavesTest.php` (new case) and `FreedTest.php`: 49 passed.
* [Windows and menus](architecture/windows-and-menus.md): mouse taps post nothing for a window behind its sheet (`AppkitWindow::hasSheet()`); the canvas pointer interrupts an owned press. `tests/GroupClickTest.php` (sheet case added); suite 484 passed, `SessionTest` budget timing failed once under full-suite load and passed 3/3 alone.
* [Primitives](architecture/primitives.md): segmented control, collection view and list view (`AppkitSegmentedControl`, `AppkitCollectionView`, `AppkitListView`, scroll watching in `Concerns/AppkitItemScroll`). `tests/Primitives/ItemViewsTest.php` (3 passed, no window shown).

## 2026-11-04

* Native text: `AppkitFonts` (`Primitives/Concerns`) holds FontSpec → NSFont (italic through `convertFont:toHaveTrait:`), trait conversion, the space advance and `metrics()`; the driver's `fontMetrics()` answers from it (ascender, −descender, line height = ascender − descender + leading, average width of a–z A–Z, fixed pitch). Text areas: every paragraph carries the area's style (alignment, default tab interval = columns × space advance, no explicit stops), background lines add their block to it, the text view's default paragraph style matches; bold/italic runs as converted fonts, underline and strikethrough as `NSUnderlineStyle::SINGLE`; a font change rebuilds paragraph styles and runs. Button and input alignment through NSControl. `nsAlignment()` moved into `AppkitPrimitive`.

## 2026-10-28

* **Version**: 0.11.0 with the Venusian 0.11 ecosystem: `dev-main` → `0.11.x-dev`, `version` 0.11.0, its extensions, `venusian-surface/*`, `venusian-voyager/*` and the jovian siblings at `^0.11.0`, PHP `~8.4.27||^8.5.12`, homepage `0.11.x`. No API change. 448 of 451 passed on Homebrew PHP 8.4 NTS and ZTS; the rest are focus- and timing-sensitive (Dialogs sheets, display-mode switches) and pass on rerun. macOS only.

## 2026-10-27

* Services: alert styles (`NSAlertStyle`) and the suppression button (answered as `suppressed`); `supports()` gives `ShowHidden`, not `AlertTitle`; panel filters as `UTType`s from the patterns' extensions (a pattern with none throws) and hidden files; `AppkitClipboard` reads text, `hasText()`, and posts `ClipboardChanged` on its own `setText()` and when a window becomes key after the pasteboard's count moved. Needs ext-appkit's NSAlert style and suppression, NSSavePanel content types and hidden files, UTType and NSPasteboard change count. [windows and menus](architecture/windows-and-menus.md)

## 2026-10-26

* Canvas keys: `AppkitCanvasKeys` on a canvas's `ObjCFocusView` posts `KeyPressed`, `KeyReleased`, `TextCommitted` (through `interpretKeyEvents:` and the view's input context) and `EditCommanded` (the standard key-binding selectors); a focused canvas takes every key, so `WindowKeyPressed` posts only with no canvas focused. Needs ext-appkit 3fdc6bf. [windows and menus](architecture/windows-and-menus.md)
* Canvas keys: the Edit menu's actions post `EditCommanded` on a focused canvas (needs ext-appkit 202f4e6); a key held with Command posts its release (local key-up monitor); a modifier released while focus was away posts its own key's release. [windows and menus](architecture/windows-and-menus.md)

## 2026-10-24

* By-eye fix (C12): `AppkitScrollBar` is always a legacy scroller at legacy width: a standalone overlay scroller draws its track and never its knob (only an NSScrollView flashes one, through no public call). The system-style observer went.
* By-eye fix (C12): a knob drag scrolls live. AppKit tracks a knob drag in its own loop, so the app's loop sat until the release; a local monitor takes a press on the bar's knob (the view under the press, enabled, `testPart:` the knob) and the driver tracks the drag: grab point kept, each drag event a value through `userMove()` from `rectForPart:` slot and knob. Page clicks stay AppKit's. Needs ext-appkit bc7fa22.

* By-eye fix (C11): a borderless toggle showed no ON state (a borderless NSButton draws none); `AppkitToggleButton` draws its bezel while on (`setBordered:` = bordered or ON, on code, the user's click and a border change), as Qt's flat tool button shows its frame.

* By-eye fix (C11): the completions' panel kept a longer list's height (its scroll view keeps the table as tall as it shows): `AppkitCompletionList::show()` shrinks the panel first and measures the first eight rows (the table insets its rows 10 pt above and below), then loads them all. `panel()` reads it.

* By-eye fix (C13): a tab view under a filling sibling was squeezed to 16 pt, its strip and the next button drawn over each other; it now keeps at least its strip and its biggest page ([primitives](architecture/primitives.md), Tab view).

## 2026-10-23

* Menus: radio items in the bar (`setState:` across the group from `MenuStates`; the user's choice of another item posts `MenuRadioChosen`), relabel (`setTitle:`, a folder's submenu too), `setRadio()` / `radio()` / `setItemLabel()` / `itemLabel()` on the window and the driver's default bar; `AppkitMenuBar` takes a `MenuStates` to share, so the default bar builds from and keeps the driver's states (enabled, toggles, radios, labels) through a rebuild, with no replay. `AppkitContextMenu` takes toggles and radios and an owner (the primitive or group whose menu it is, or the menu button) told the user's choices before the mail, so the next open shows them; `AppkitPrimitive::applyPopupMenu()` ends an owned canvas press, flips the point into the view and returns when AppKit closes the menu (`openPopup()` while open); `AppkitTabView` inserts with `insertTabViewItem:atIndex:`. [windows and menus](architecture/windows-and-menus.md)
* Canvas scrolling: `AppkitScrollBar` (a standalone `NSScroller`, the system's style followed through `NSPreferredScrollerStyleDidChangeNotification`, as thick as that style's regular scroller; knob and slot parts read `doubleValue`, page parts move a page; a wheel over it moves `step` per line, a precise wheel a line per 10 points, through `AppkitCanvasPointer`, which withholds the event), `AppkitCanvasHover` (a tap after the pointer: `CanvasEntered` and `CanvasLeft` from the canvas view's tracking area and from moves across canvases, `CanvasMoved` latest-wins, nothing during an owned press, `CanvasLeft` after `CanvasReleased` for a release away; the canvas's pending move flushed before its exit), wheel phases (`AppkitCanvasPointer::phase()`: momentum first; MayBegin and Stationary post nothing, the event still kept), `WindowScaleChanged` from `windowDidChangeBackingProperties:`. `AppkitCanvasClicks::primitiveAt()` generalises `canvasAt()`. Found: Quartz's scroll phase fields are not NSEventPhase's bits (gesture 1, 2, 4, 8, 128; momentum 1, 2, 3); every canvas carries its tracking area, watching or not, since `watchPointer()` writes nothing to the native. [windows and menus](architecture/windows-and-menus.md)
* Path bar and toolbar: `AppkitComboBox` (an `NSComboBox` for the options; completions in `AppkitCompletionList`, a borderless child window with a table under the field that never becomes key; Up, Down, Return and Esc through the delegate's `control:textView:doCommandBySelector:`), button images (`AppkitButtonImage`: a Framebuffer's RGBA8 as an `NSImage` in points, `NSCellImagePosition`) and `setBordered:` on push and toggle buttons, `AppkitMenuButton` (an `NSPopUpButton` pull-down: item 0 the label and image, the items filled by `AppkitContextMenu` into its menu). Found: an `NSComboBox` answers `acceptsFirstResponder` NO yet takes first responder, so the combo's `applyFocus()` does not ask. `AppkitContextMenu`'s item targets are static now: they hold the session, not the menu. [primitives](architecture/primitives.md)

* Review fixes (C9): a disabled focusable canvas (itself or through a container) answers acceptsFirstResponder NO and lets go of focus, as GTK and Qt give a disabled widget none; present()'s hold on the first responder ends at windowDidBecomeKey: (AppKit picks it inside makeKeyAndOrderFront:), so the click that makes the window key posts its focus move; the tracker skips the look through the primitives while firstResponder is unchanged; `setInitialFocus()` refuses another window's primitive.

## 2026-10-22

* Fix: a text input posted TextSubmitted whenever its editing ended (a Tab out, a click elsewhere, present()): AppKit sends the field's action then too. Only Return and keypad Enter post it now, as on GTK and Qt. present() no longer makes an initial focus first responder again when AppKit already did.
* Focus and window keys: `focus()` / `hasFocus()` on every primitive through `focusView()`, `focused()` / `setInitialFocus()` on the window, focus mail compared after each dispatched event (`AppkitFocus`, `AppkitSession::afterDispatch`), focusable canvases (`ObjCFocusView`), `WindowKeyPressed` from the `ObjCKeyWindow`'s `keyDown:` (`AppkitWindowKeys`). Found: a field editor takes every key, F5 included; hide and disable resign first responder, so they run quietly. [windows and menus](architecture/windows-and-menus.md)
* Dialogs, clipboard and desktop: `AppkitDialogs` (alerts and panels as sheets; key equivalents from the roles; `AppkitAlertEscape` answers Esc when the default is also the cancel; the parent's close ends the sheet with `NSModalResponseCancel`), `AppkitClipboard` (`NSPasteboard`), `AppkitDesktop` (`NSWorkspace::openURL`). A window with an open dialog keeps its close button's close. [windows and menus](architecture/windows-and-menus.md)

## 2026-10-20

* Modal children, close veto and button roles: a child window is a sheet; `confirmClose()` through `windowShouldClose:`; `AppkitButtonKeys` (Return / Enter / Esc to the role holders); the default bar blocked while a child is key. [windows and menus](architecture/windows-and-menus.md)
* Menu enabled state and accelerators: `setItemEnabled()` on bars, windows and the driver's default profile; `keyEquivalent()` / `modifierMask()` from `Accelerator`; folders in autoenabling Edit menus disabled through a target that lacks the action. [windows and menus](architecture/windows-and-menus.md)

## 2026-10-19

* Canvas pointer and wheel: `AppkitCanvasPointer` per window, a session tap after the right clicks, posting `CanvasPressed`, `CanvasDragged`, `CanvasReleased` and `CanvasWheeled` for a canvas that watches the pointer, one press owned at a time; a press a context menu withheld ends at once, a wheel over a watching canvas is withheld from dispatch. `AppkitCanvasClicks::canvasAt()` and `AppkitInputEngine::modifiers()` are public static. [windows and menus](architecture/windows-and-menus.md)
* Removed primitives are freed. The ext's glue objects (ObjCTarget, ObjCDelegate, ObjCObserver) hold their callables where PHP's collector cannot see them, so a callable capturing `$this` kept the button, checkbox, toggle, toggle button, slider, dropdown, date picker, text input, text area, table, video and tab view alive forever after `remove()`. Each now reaches its primitive through a `WeakReference` from static closures. `FreedTest` builds, removes and collects every kind.

## 2026-10-18

* AppkitTree: an NSOutlineView over one cached NSString item per node id, with label cells in the node's colours. NodeSelected, NodeExpanded and NodeActivated post only for user actions; NodeActivated comes from the double action and from Return / Enter through a key-down monitor. AppKit's own closing and reopening of expanded descendants posts nothing, and a descendant code collapsed while hidden is kept collapsed. Requires ext-appkit ^0.10.3 and Surface contracts and windows ^0.10.3.

## 2026-10-16

* Composes what ext-appkit 0.10.2 (1:1) no longer decides: layer setters are `setWantsLayer(true)` + `layer()->set…()`, the Metal lend sets `wantsLayer` itself and the reclaim toggles it; `ObjCStageWindow` answers `canBecomeKeyWindow` / `canBecomeMainWindow` from `focusable`; the GL view's draw handler makes its context current and flushes it; CG and I/O Kit return codes and null CFData / CGImage / GL view become `WindowException`; grids pass `NSGridCell::emptyContentView()`.
* AppkitSplitView (NSSplitView, equal first layout, positions as fractions, SplitMoved from a monitor that dispatches a divider mouse-down itself) and AppkitTabView (NSTabView, TabSelected for user switches); ext-appkit ^0.10.2.

## 2026-10-14

* AppkitTextArea: read-only, wrap, monospace, text-block line backgrounds, range colours, line selection over UTF-16, clip-view scroll position and ViewScrolled.

## 2026-10-10

* AppkitLink: TKLink over a selectable label with an NSLinkAttributeName attributed text (toolkit links).
* Edit menu: edit roles become first-responder NSMenuItems with the standard key equivalents; their folder autoenables.

## 2026-10-09

* HumanInput on AppKit: `AppkitInputEngine` (`SeenEvent`, `SeenKind`; keys through Surface's `MacKeycodes`), `GameControllerPadSource` (`GcReading`, `GameControllers`, `SystemGameControllers`); the provider registers both. Requires `venusian-surface/human-input`. [input](architecture/input.md)
* Canvas clicks: `AppkitCanvasClicks` posts `view.clicked` with the point for a press and release on a canvas. [windows and menus](architecture/windows-and-menus.md)
* Context menus: `AppkitContextMenu`, an `NSMenu` popped up by `AppkitRightClicks` for the primitive or nearest group with a menu; items post `MenuActivated`. `AppkitSession::withhold()` / `withheld()`: a tap keeps the event it answered from being dispatched. Requires ext-appkit `NSMenu` popUp. [windows and menus](architecture/windows-and-menus.md)
* Right-click mail: `AppkitRightClicks` posts `view.right-clicked` / `window.right-clicked` for the right button and Ctrl-click; the session's pump shows each event to its taps before dispatching it. [windows and menus](architecture/windows-and-menus.md)

## 2026-10-08

* The driver stages windows: `AppkitStagedWindow` and `AppkitDisplays`. Lending moved from `AppkitCanvas` into `LendsAppkitSurfaces`, shared with staged windows. `applyPixels()` takes the damage list. [staged windows](architecture/staged-windows.md)

## 2026-10-06

* The `vulkan` engine presents through the canvas's `CAMetalLayer` (MoltenVK); tests only, no canvas change. [primitives](architecture/primitives.md)
* `AppkitCanvas` lends an `NSOpenGLView`'s context to the `opengl` engine: the view pinned over the canvas, its `drawRect:` copying the frame. [primitives](architecture/primitives.md)

## 2026-10-05

* `AppkitCanvas` lends an SDL window over its `NSWindow` to the `sdl3` engine: SDL's swapchain view moved into the canvas, the window destroyed once the device lets go. [primitives](architecture/primitives.md)
* The session gives the application an empty `NSApplicationDelegate` trampoline when it has none (SDL takes an empty delegate slot) and sweeps parked SDL windows every pump; the canvas restores the responder chain SDL rewires. [session](architecture/session.md), [primitives](architecture/primitives.md)
* `AppkitCanvas` lends a `CAMetalLayer` (ext-metal) as the view's layer to the `metal` engine; reclaim restores a backing layer with gravity and clipping. [primitives](architecture/primitives.md)

## 2026-10-04

* `AppkitCanvas` pipes an ext-fb framebuffer: `CFData::create` reads its memory by address, so no pixel byte passes through PHP. [primitives](architecture/primitives.md)

## 2026-10-03

* `AppkitCanvas`: the framebuffer a `TKCanvas` hands out, shown as layer contents. [primitives](architecture/primitives.md)

## 2026-10-02

* Stacks switch to FILL distribution while a child fills: [primitives](architecture/primitives.md) — a filling column beside a hugging one now takes every spare point of its row.
* Review fixes: [primitives](architecture/primitives.md) — grid in a frame view (no window shrink), fillers share equally, slot for main-axis align, priorities table (480 pull, 490 wrap), hidden fillers, natural sizes for table/text area, fixed min fitting, video loop/replay/setFile/disabled, own-background leaves.
* Toolkit primitives: [primitives](architecture/primitives.md) added; [windows and menus](architecture/windows-and-menus.md) gains content hosting, `WindowResized`, close order; [testing](runbooks/testing.md) gains `pumpUntil`, primitive coverage, condition waits.

## 2026-10-01

* Bundle created: [session](architecture/session.md), [windows and menus](architecture/windows-and-menus.md), [testing](runbooks/testing.md).
