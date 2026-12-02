---
type: Module
title: UI primitives
description: The AppKit column, row, fixed, label, button, check box, switch and dropdown on Topside's TK classes, and the native widget each one is.
resource: src/UI/
tags: [appkit, primitives]
status: draft
generated: { by: claude-opus/5.5, at: 2026-12-02T04:44:28Z }
sources:
  - id: native
    resource: src/UI/Concerns/AppkitNative.php
    title: AppkitNative
  - id: box
    resource: src/UI/Concerns/AppkitStackChildren.php
    title: AppkitStackChildren
  - id: pointer
    resource: src/UI/Support/AppkitPointer.php
    title: AppkitPointer
  - id: overlay
    resource: src/UI/AppkitOverlay.php
    title: AppkitOverlay
---

# Classes

Each extends Topside's class (`TKColumn`, `TKRow`, `TKFixed`, `TKFlow`, `TKLabel`, `TKButton`, `TKCheckbox`, `TKToggle`, `TKDropdown`, `TKTextInput`, `TKComboBox`, `TKDatepicker`, `TKLink`, `TKSeparator`, `TKProgressBar`, `TKSpinner`, `TKSlider`, `TKToggleButton`, `TKSegmentedControl`, `TKImage`, `TKScrollView`, `TKTabView`, `TKSplitView`, `TKGrid`, `TKTable`, `TKTextArea`, `TKListView`, `TKCollectionView`, `TKTree`, `TKOverlay`, `TKWebView`) and fills in its hooks; the driver's `$primitives` map names them. Fonts and alignment of what shows text are in `AppkitText`. Shared native work is in `AppkitNative`, what column and row share in `AppkitStackChildren`.[^native]

| Class | Native |
|---|---|
| `AppkitColumn`, `AppkitRow` | `NSStackView` with spacing and edge insets; a child's alignment as constraints, its fill as hugging priority and the distribution, re-settled when a child is shown or hidden |
| `AppkitFixed` | plain `NSView`: children framed with `setFrame`, top-left based against the unflipped view, re-framed when it resizes; the larger of frame and minimum; its floor covers every frame |
| `AppkitFlow` | plain `NSView`, children side by side at their fitting size, wrapping where its width runs out; see Flow |
| `AppkitLabel` | `NSTextField::labelWithString`, left-aligned at build; colour null restores the colour read at build; runs as its attributed string (below) |
| `AppkitButton` | `NSButton` with an `ObjCTarget` (held weakly) that calls `clicked()`; in the Tab order only with Full Keyboard Access on, as macOS does; style, colour, icon and role below |
| `AppkitCheckbox` | `NSButton::checkboxWithTitleTargetAction`; its action (the user's toggle only) reports the new state |
| `AppkitToggle` | `NSSwitch`; its action reports the new state |
| `AppkitDropdown` | pop-up `NSPopUpButton`, options added as menu items so repeated titles stay separate; its action reports the chosen index. An option's icon is its item's image (`AppkitIcon`: the file at a symbol's size, else the SF Symbol). Icon-only is borderless with `IMAGE_ONLY`: the cell draws the selected item's image on the face, AppKit's arrow beside it (measured 44 x 13 points with a symbol; 105 x 25 bordered with titles); off, the position AppKit gave at build comes back (`NO_IMAGE`) |
| `AppkitTextInput` | `NSTextField` / `NSSecureTextField` / `NSSearchField` (search), at least 120 wide; Return is the delegate's `insertNewline:` (the action also fires when editing ends) |
| `AppkitComboBox` | `NSComboBox`, completions in `Support/AppkitCompletionList` (a child window that never becomes key); typed text deselects the option |
| `AppkitDatepicker` | `NSDatePicker`, field and stepper (no calendar popup: ext-appkit has no NSPopover) |
| `AppkitLink` | label with `NSLinkAttributeName`, selectable; not selectable while disabled |
| `AppkitSeparator` | `NSBox` separator, one point |
| `AppkitProgressBar` | `NSProgressIndicator` bar; at least 120 wide at priority 490, over the stack's pull to zero |
| `AppkitSpinner` | spinning `NSProgressIndicator`, not drawn while stopped |
| `AppkitSlider` | continuous `NSSlider`; 120 wide as the progress bar is; tracks a press one event at a time (see Slider) |
| `AppkitToggleButton` | push-on, push-off `NSButton` |
| `AppkitSegmentedControl` | `NSSegmentedControl`, select-one |
| `AppkitImage` | layer-backed view (`NSImageView` cannot cover); natural size at priority 485, a FIT height set again as the width changes (no aspect constraint is bound) |
| `AppkitCanvas` | layer-backed view that is also a target (topside `TKCanvas`): pixel size = `convertSizeToBacking()` of its frame, scale = `convertSizeToBacking()` of 1×1 (both the main screen's factor while the view is in no window), format `bgra8Premultiplied`. `present()`: `CGDataProvider::createDirect()` over the memory, `CGImage::create()` (`kCGImageAlphaPremultipliedFirst \| kCGBitmapByteOrder32Little`, sRGB), the layer's contents scale and contents (gravity `kCAGravityResize`); provider, image and memory kept until the next `present()`. While its size is watched it also observes its window's `NSWindowDidChangeBackingPropertiesNotification` and `NSWindowDidChangeScreenNotification` and calls `sizeChanged()`: a change of scale alone moves no frame |
| `AppkitScrollView` | `NSScrollView`; a scroll is the clip view's bounds changing (`NSViewBoundsDidChangeNotification`), the position its bounds against the document's frame, both in the clip view's coordinates (the pinned document's frame does not start at zero there, and a clip view that is not flipped counts from the bottom); the document pinned to the clip view's top, at least its size along what scrolls |
| `AppkitTabView` | `NSTabView`, pages pinned inside their items; kept at least strip and largest page at priority 488; a disabled one refuses the click in `shouldSelectTabViewItem` |
| `AppkitSplitView` | `NSSplitView`; the divider is a width or height constraint at 489 (under Auto Layout `setPositionOfDividerAtIndex` lasts only until the next layout), updated through a drag |
| `AppkitGrid` | `NSGridView` in a plain view, built again when cells change (merged cells cannot be unmerged); a FILL child hugs at 250, or 1 where its line expands (at 750 a spanning button held every container above to its width) |
| `AppkitTable` | cell-based `NSTableView` in a scroll view (`ScrollsInside`: focus and least size) |
| `AppkitTextArea` | `NSTextView` on TextKit 1 in its scroll view; styles as storage attributes |
| `AppkitListView` | view-based `NSTableView`; Return and double click activate |
| `AppkitCollectionView` | `NSCollectionView` flow layout; a click activates |
| `AppkitTree` | `NSOutlineView`; descendants AppKit closes and reopens with their ancestor are told from the user's |
| `AppkitWebView` | `WKWebView` (`initWithFrameConfiguration`, a fresh `WKWebViewConfiguration`); `load` → `loadRequest`, `loadHtml` → `loadHTMLStringBaseURL` (base URL null when none), `reload`, `stopLoading`; see Web view |
| `AppkitVideo` | the view of a player from the video manager's driver (`appkit.video.driver`: `webview`, the default, a `WKWebView`; `avkit`, an `AVPlayerView`); see Video |
| `AppkitOverlay` | layer-backed plain `NSView`, children as subviews in order (the first at the back). Each child placed on both axes by its Align, or FILL where it fills, inside padding and margin, with the stack's constraints (`AppkitPlacesChildren`); see below |

# Look and layout settings

Topside's optional hooks are overridden only where AppKit shows the setting itself; the rest stay empty, and the getter still answers what was set.[^native]

| Setting | What AppKit shows |
|---|---|
| Padding (column, row, tab page) | Per side: `NSStackView` edge insets along the axis, the constants of each child's constraints across it; `applyPadding()` sets both again live |
| Padding (grid) | Per side: the constants pinning the `NSGridView` inside its plain view |
| Margin in a column or row | Across the axis: added to the padding in the child's constraints (CENTER centres in the room the two sides leave). Between shown children: `setCustomSpacingAfterView` = spacing + the margins facing each other. Before the first and after the last shown child: added to the padding in the edge insets. Recomputed on attach, detach, show, hide, reorder, spacing and padding. Left and right are leading and trailing in a left-to-right layout |
| Margin in a fixed | The frame moves in by the left and top margin; the fixed's floor reaches past the right and bottom margin |
| Margin of a tab page | The constants of the page's pins inside its item's view (`PinsInMargin`, none while the page is hidden); the tab view's least size counts it |
| Tooltip | `NSView::setToolTip` |
| Border | The layer's `borderWidth` and `borderColor`, inside the bounds; a null colour is `NSColor::separatorColor`, the system line colour, resolved when the border is set (a layer keeps a CGColor, which does not follow a later appearance change). Width 0 takes it away |
| Cursor | `AppkitPointer`: an `NSTrackingArea` (cursor update, enter and exit, visible rect, active app) owned by the view, one shared local monitor. A cursor update or enter with the pointer inside sets the `NSCursor` (the update is taken, so the owner's `cursorUpdate:` does not reset it); the update on leaving goes to AppKit, which shows its arrow again. ARROW arrow, POINTER pointing hand, TEXT I-beam, CROSSHAIR crosshair, GRAB open hand, GRABBING closed hand, NOT_ALLOWED operation-not-allowed, RESIZE_HORIZONTAL / RESIZE_VERTICAL resize left-right / up-down, RESIZE_NWSE / RESIZE_NESW `frameResizeCursorFromPositionInDirections` top-left / top-right, all directions. A text field shows a cursor set on it while not editing |
| Button padding | `AppkitButton::refit()`: width and height constraints equal to `intrinsicContentSize` plus left+right and top+bottom, at priority 800 (over a stack's 750 hugging, under a required constraint or a tie at 999). Made again after every title rebuild (label, style, font, colour, alignment) and after icon and icon position; `Insets::none()` removes them. NSButton has no content insets (not in the SDK header) and the cell centres its title in the frame, so uneven left/right (or top/bottom) padding comes out as an even split of the total: AppKit has no per-side inset and none is faked. While padded the button also sets `imageHugsTitle` (ext-appkit 7315842), so title and icon are one centred group; unpadded it stays off, as AppKit's own button |
| Button style | DEFAULT bordered; HELP bordered with `NSBezelStyle::HELP_BUTTON`, AppKit's round "?" (20 x 20 whatever the title, which it does not draw; the bezel the button was made with comes back with any other style); BORDERLESS and LINK `setBordered(false)` (no bezel inset: `size()`, the frame, is then the title and icon); LINK's title in `NSColor::linkColor`, its pointing hand through the cursor |
| Button text colour | An attributed title with `NSForegroundColorAttributeName`, the button's font and alignment, plus `contentTintColor` (colours a symbol icon too); no colour writes the plain title again. Every label, style, font, colour and alignment change writes the title, so `setTitle` never drops the colour |
| Button font, alignment | `NSControl::setFont`, `setAlignment` |
| Button icon | `NSImage::initWithContentsOfFile` (a file wins when AppKit reads it), else `imageWithSystemSymbolNameAccessibilityDescription`; `IMAGE_LEADING`; none `NO_IMAGE`. AppKit draws a symbol at the button's font but a file at its own size (a 72 px file at 72 dpi is 72 points), so a file gets the size a symbol has: `setSize:` to a 16-point box at `NSFont::systemFontSize()`, in proportion to the button's font, on its longer side, the shape kept; again on a font change (`tests/Integration/ButtonIconSizeTest.php`: 72 x 72 → 16 x 16, 72 x 36 → 16 x 8, twice the system size → 32 x 32) |
| Button role | Key equivalent: DEFAULT Return (AppKit draws it as the default button), CANCEL Esc, none empty |
| Search field | `NSSearchField::initWithFrame`, the same delegate as the plain field. With a minimum height at least the large control's (30, measured on a large field; regular is 22) it is `NSControlSize::LARGE` (ext-appkit f6a12a4), else REGULAR. The bezel fills a taller frame and the text stays centred (at 32 high the field editor is 16 high at y=8) |
| Borderless search field | Keeps its bezel, which is its rounded fill, and loses the focus ring (`NSFocusRingType::NONE`); false puts the ring back |
| Borderless field (plain or secret) | `setBordered(false)`, `setBezeled(false)`, no background drawn, `NSFocusRingType::NONE`; false puts back the bezel (or border) it was built with, its ring and background. Turning bezel or border on or off sets the other off (observed), so only the built one is turned on |
| Field background | A plain field with its frame: its own `backgroundColor` (square). A borderless field, and any search field (NSSearchField draws no `backgroundColor`, observed): the layer's background, which the corner radius rounds. It moves between the two when borderless changes |
| Read-only field | `setEditable(false)` (still selectable) |

Left unshown on AppKit:

| Setting | Why |
|---|---|
| `Cursor::MOVE` | AppKit has no move cursor |
| Margin in a grid | NSGridView's own space is a whole row's or column's padding, which moves every cell in that line |
| Margin in a scroll view | The document is a holder `NSView` with the content pinned inside it by its margin (`PinsInMargin`), the holder pinned to the clip view as the content was; it starts at the top (the holder is not flipped: the pins and the clip view's top keep it there). Measured 2026-11-26: content with margin 5 0 0 7 sits 7 in and 5 below the holder's top, the scroll position 0 at the start; margin 0 puts it back at 0, 0. NSScrollView's content insets are not it (measured 2026-11-24, margin 20 50 40 30 on a column in a 400x300 scroll view: they inset the scrollers too, 16x300 at the edge became 16x240, 30 in; the pinned document stayed the clip view's width and ran 50 past the right edge; and its top sat 40 above the view instead of 20 below) |
| Margin of a split pane | Each pane is a holder `NSView` with the child pinned inside it by its margin (`PinsInMargin`), hidden while the child is; the divider's constraint is on the first pane. NSSplitView keeps its divider beside a hidden pane, margin or none (599 of 600, as before) |
| Margin of the window's content | The window's content column has no container to keep it |
| A frameless search field | Without its bezel an NSSearchField still draws its placeholder past the search button, but the field editor it edits in covers the whole field: the text ran under the magnifier ("S🔍arch") and sat at the top of a taller field. Measured 2026-11-24 at 32 high: the field editor is at x=0, y=0, 32 high with no bezel; x=26, y=8, 16 high with it. The cell answers the right rects (`searchTextRectForBounds:` x=26) and does not use them; no property changes it, so a search field keeps its bezel |
| A plain borderless field taller than its text | NSTextField draws its text at the top; it has no vertical alignment. A row that centres the field (its natural height) does it |
| Text input maximum length | An NSTextField has no limit of its own: it takes one only through a formatter, and no `NSFormatter` is bound |
| Link text colour | AppKit draws a link in its own link colour over `NSForegroundColorAttributeName` (a magenta foreground drew in the link colour, 2026-11-24); the field editor's `linkTextAttributes` are not bound |

# Overlay

* **Z-order** is subview order: AppKit draws later subviews above. `moveTo()` re-adds the moved child and every child after it with `addSubview:` (only that raises a view; `addSubview:positioned:relativeTo:` is not bound), so each is above those before it; removal drops their constraints, which are made again, and a focus inside a re-added child is given back. A child on top takes the click wherever it covers (checked with `hitTest:`).
* **Sizing**: a child sizes the overlay through its placement constraints, as a child sizes a stack across its axis; the overlay's pull to zero comes from the container above. A child that fills both ways (`sizesOverlay()` false) is held to the four edges with its compression resistance at 1 (restored when it stops covering), and an `AppkitImage` there drops its 485 natural-size constraints, so it never sizes the overlay: a 3200x2000 picture in an overlay with `minSize(0, 320)` leaves it 320 high and the window its size; its fitting size is its minimum height and its other children's width. Topside's `expands()` leaves such a child out (951f8b1), so the overlay keeps its height in a column with spare room; the stack reads `expands()` rather than walking children itself.
* **Hidden children** have no constraints while hidden, so they size nothing; their frame is AppKit's to leave meanwhile, and they are placed again when shown.
* `ImageScaling::FILL` in an overlay covers and crops: on a 620x320 overlay a 3200x2000 picture shows a 43.5-point top band where cover-and-crop predicts 43.8 and stretching 64.

# Flow

`AppkitFlow` (topside 9ca0235, `TKFlow`): AppKit has no wrapping container for plain views (`NSStackView` does not wrap), so the flow places its children. Each child's leading and top edges are constraints to the flow's, and their constants are its place: the child's `fittingSize()`, its margin, the spacing and the padding, children in display order, a child that would pass the right padding starting the next line at the left padding (a child wider than the room has a line to itself). A hidden child has no place and takes no room. The flow's own constraints: a width floor at the widest box and the padding (no child is cut), a pull to one line of everything at priority 485 (above a column's pull to zero, 480; below a window's size-stay-put, 500), and a height floor at the lines' height, so a column holding it grows as it wraps. The places are worked out again on attach, detach, reorder, spacing, padding, a child's margin, minimum size or visibility, and from the frame-change notification of the flow (its width decides the lines) and of each child (its content changed). A change in a layout pass is not laid out again by AppKit (measured: a child's leading edge kept its old constant while its top took the new one), so a notification's lining up runs on a zero-delay `NSTimer`, one at a time. `tests/Integration/FlowTest.php`: 9 cases.

# A view reports its size

`applyWatchSize()` is in `AppkitNative`, so every primitive has it (the stacks through `AppkitStackChildren`, which uses it; no primitive outside that trait extends `TKPrimitive`). On: `setPostsFrameChangedNotifications(true)` and an `NSNotificationCenter` observer of `NSViewFrameDidChangeNotification` for that view, whose block calls `sizeChanged()` (topside keeps the last size and skips repeats and a 0 side). Off, and at `releaseNative()`, the observer is removed. `tests/Integration/ViewResizedTest.php`: 3 cases.

# Homogeneous columns and rows

* `applyHomogeneous()`: the stack's distribution is `FILL_EQUALLY`, and every shown child is tied to the first along the axis at 999. `FILL_EQUALLY` alone did not hold: its own ties gave way to a wrapping label's compression resistance (490) and a view's pull to zero (480), so a long-text card stayed 902 wide beside a 54-wide short one, and a column's children kept their own heights (measured). Off, the distribution follows the fillers again (FILL with ties at 200, or GRAVITY_AREAS) and each child has its own length.
* It composes with the rest of the stack: margins and custom spacing stay between the equal children, a hidden child is out of the arrangement and shares nothing, and across the axis placement is unchanged.
* Measured: two filling cards in a 968-point row, one with a long wrapping label, are 478 and 478 (902 and 54 when off); 288 and 288 in a narrower window; a margin after the first keeps them equal with a 22-point gap; a column of a four-line and a one-line child gives both 76 high (76 and 28 when off), the column 160 high, no spare room taken.

# Label runs

* `applyWrap()` and `applyTruncate()` set one line mode from both (`wraps()`, `truncates()`): truncating is `TRUNCATING_TAIL`, one line, horizontal compression resistance 490 (below a window's 500, as wrapping has), so a long text is cut at the width the label is given; it wins over wrapping, and ending it gives the wrap back. Measured 2026-11-26 (`tests/Integration/LabelTruncateTest.php`): in a 200-point window the label's frame is x -2, 204 wide (a text field's frame reaches 2 pt past its alignment rect each side), the window stays 200, the label one line; whole, the same text fits at more than 200.
* `applyRuns()`: an `NSMutableAttributedString` of the joined text in the field's font and text colour, then per run, over its range in UTF-16 units (NSString's length: an emoji outside the BMP is 2), the field's font with the bold and/or italic trait (`NSFontManager convertFont:toHaveTrait:`) and its colour. No paragraph style is written, so the field's own alignment and line breaking (wrapping) still apply.
* The field's font, colour and alignment setters rewrite the whole attributed string, so with runs each change sets the field, then writes the runs again: a new font keeps the bold run bold at the new size, a new colour reaches the plain runs and not a coloured one. `setText()` is the field's plain string again.
* A colour emoji draws in its own colours whatever the run's colour (AppKit's).

# Maximum size

* `applyMaxSize()`: required `width <=` / `height <=` constraints on the view (0: none that way); a child of a fixed has its frame capped instead.
* In a column or row (across the axis) and in an overlay (each axis), a child with a maximum that wants its room there (it fills, or is FILL-aligned) is placed by its Align with FILL read as START, plus a pull at 700 toward the room's length (above the 480 pull to zero, below hugging and compression at 750 and the required ceiling): as wide as the room up to its maximum, then at its side, or centred when CENTER. Measured: a 768-max filling CENTER column in a 1168-point room is 768 wide and centred; in a 568 room it is 568; END sits at the trailing side, FILL at the leading.

# Web view

* `AppkitWebView` holds an `ObjCDelegate('WKNavigationDelegate')` strongly (WebKit's delegate is weak); its closures hold the primitive through a `WeakReference`. `didFinishNavigation:` → `loaded()`; `didFailNavigation:withError:` and `didFailProvisionalNavigation:withError:` → `failed()` with `NSError::localizedDescription`. The URL in the mail is the view's own, else the last one asked for (a provisional failure leaves the view's `URL` null). `releaseNative()` clears the delegate first, then `stopLoading()`, so a removed view posts nothing.
* `url()` (`URL()?->absoluteString()`), `title()` (`''` is null) and `isLoading()` are read from the view, live. `supported()` is true.
* A `WKWebView` has no intrinsic size: in a column it is as high as the room gives it, 0 in an unconstrained one, so give it a `minSize()`.
* Embeds that check the page's origin (YouTube's player answered "Error 153" to a page without one) work through `loadHtml()` with a base URL: the iframe sees that origin.
* `reload()` of a `loadHtml()` page reloads its base URL, as WebKit does, not the HTML.

# Video

* `AppkitVideo` owns no player code. `AppkitWindow::adapter()->video()` is the package's `AppkitVideoManager` (the framework's `Manager`; `appkit.video.driver`, `extend()` for more), its driver makes one `AppkitVideoPlayer` per view, and the view places `view()` and forwards every hook. The player reports through `AppkitVideoListener` (`videoPlaying`, `videoPaused`, `videoEnded`, `videoFailed`), which `AppkitVideo` turns into Topside's video mail. Nothing outside `src/Video/WebView/` knows about a web view, and nothing outside `src/Video/Avkit/` knows about jovian/venusian-avkit.
* A video that takes no input shows no controls: the player is given controls only while both `setControls(true)` and the enabled cascade allow them; `hasControls()` keeps what was set.
* `webview` (`WebViewVideoPlayer`): the media is the page. A file loads with `loadFileURL:allowingReadAccessToURL:`, read access to the file alone; any other URL with `loadRequest:`. WebKit lets a page read only what `loadFileURL:` grants (an HTML string reads nothing: the kernel denies the networking process the file), and a `file://` page shows a `file://` resource only on its own volume (`SecurityOrigin::canDisplay`, `filesHaveSameVolume`; no public API lifts it). With the media as the page both hold on every volume (a volume of its own made by `hdiutil` in `VideoTest`).
* A document-start user script takes the `<video>` WebKit makes (found twice on a media document, taken once): autoplay off, paused, muting, looping and controls of the load, the picture whole on black. A document-end script reports a page with no element (a 404 page, a file that is not media) as an error. Reports come through one `WKScriptMessageHandler` as JSON with the load's number; one from an earlier load is dropped. Calls wait until the element is taken, then run through `evaluateJavaScript:` with no completion handler (`play()` returns a promise, which WebKit cannot hand back). A `play()` rejected with `AbortError` (a pause interrupted it) is not a failure.
* `pause` before `ended` at the end (the position at the duration) is dropped. A navigation that fails posts `VideoFailed` with the error's description, except `NSURLErrorCancelled` and `WebKitErrorDomain` 204 ("Plug-in handled load"), with which WebKit ends every media document's navigation.
* `release()` removes the message handler and the scripts, clears the delegate, stops the load and loads an empty page: a removed view posts nothing.
* `avkit` (`AvkitVideoPlayer`): wraps jovian/venusian-avkit's `AvkitPlayer` (an `AVPlayer` in an `AVPlayerView`) and is its listener, passing each report on. `load()` hands over muting, looping and controls, then the URL. The package is a `suggest`; `AvkitVideoDriver` checks for ext-avkit and the package when it is made and throws with the install line for either. Seeks are exact (ext-avkit `seekToTime:toleranceBefore:toleranceAfter:`).

# Button padding

`refit()` reads `intrinsicContentSize` after the title or icon changed, so padding survives label changes. Even split: left and right padding of 4 and 28 gave the same 32 wider button as 16 and 16 (measured).

`imageHugsTitle` is on while the button is padded and off otherwise. Off, AppKit's cell pins an icon to its edge and centres only the title in the rest (a 108-wide trailing-arrow button of intrinsic 76: title x 0..91, arrow 93..108, flush right). It is not turned on for every button: it would regroup the icon of a stretched, unpadded button, which AppKit's own button keeps at the edge. On, title and icon are one group centred in the button (title 18..73, arrow 75..90).

# Button icon position

`applyIconPosition()`: `IMAGE_TRAILING` for TRAILING, `IMAGE_LEADING` otherwise; `applyIcon()` uses the same choice, so it holds through new labels, colours (attributed title) and symbols.

# FIT pictures

A FIT picture's natural height is `heightAnchor = widthAnchor × h/w` (`constraintEqualToAnchorMultiplier`, ext-appkit f95d01d) at 485, beside its natural width: the height follows the width in the same layout pass (the frame-change observer and the next-turn re-measure are gone). FILL, CENTER and STRETCH keep the picture's size in points (a 400×200 pixel PNG at 96 dpi is 300×150 points). Measured in a vertical scroll view whose column is the clip view's width: height = width / 2 after one `layoutSubtreeIfNeeded`, and again after the window narrows.

# Clickable groups

* `applyClickable()` (every group, in `AppkitNative`): an `NSClickGestureRecognizer` on the group's view, primary button, one click, `delaysPrimaryMouseButtonEvents` off, with an `ObjCTarget` the primitive keeps (AppKit does not retain a recognizer's target); off and at release it is removed. Its action reads `locationInView:` and calls `groupClicked()` with x, y from the top-left: an unflipped view's y is its height less AppKit's.
* What AppKit does, measured with posted clicks: a click on the group or on a label or image in it is the group's; a button in it keeps its click (`ButtonClicked` only), and a text field takes its own (nothing posted): with the press not delayed, the control's own tracking takes the release, and the recognizer never sees it. With the press delayed (a click recognizer's default) the recognizer would take a button's click too. A clickable group inside a clickable group takes the click alone (AppKit lets one recognizer act). Disabled: nothing (Topside's check).
* Checked on a column, an overlay and a scroll view (flipped).

# Moves

* `MOVE_RIGHT`, `MOVE_LEFT`, `MOVE_TOP`, `MOVE_BOTTOM` play only for a child of an overlay, which keeps the child's constraints and their own constants (`bases`). While the move runs the overlay holds the child: placed even while hidden, its constraint constants offset by the move, and neither its visibility change nor a layout change puts it back.
* Appearing: shown at full opacity, placed, laid out (its size), offset one own width or height toward the edge and laid out again; one frame later an `NSAnimationContext` group (duration `$seconds`, `allowsImplicitAnimation`, timing function `CAMediaTimingFunction::functionWithControlPoints()` on Topside's `curve(true)`, `MOVE_IN_CURVE` [0.22, 1, 0.36, 1], easeOutQuint) sets the offsets to 0 and lays out, and AppKit animates the frames. Disappearing: the group, on `curve(false)` (`MOVE_OUT_CURVE` [0.64, 0, 0.78, 0], easeInQuint, the same motion backwards), offsets it out to the edge, and the landing timer hides it and lets the overlay place it as it is (hidden: unplaced). No fade either way. A new `setVisible()` mid-move stops the move and places the child, then plays from there.
* Measured on a 620-point full-overlay drawer over 1 s, against the curve over each capture's time span: appearing, 0.91 to 0.93 of the way in at 0.30–0.46 s (the curve 0.80–0.93; plain easeOut would be 0.41–0.60), 0.99 at 0.6–0.74 s, landed by 0.9 s; disappearing, 0.02 out at 0.31–0.46 s, 0.18 to 0.21 at 0.6–0.76 s (plain easeIn 0.44–0.62), 0.57 to 0.62 at 0.81–0.92 s, then hidden. FADE and SLIDE keep AppKit's own curve: the fade's presentation opacity reads 0.06, 0.26, 0.5, 0.67 … 1 every 0.1 s, as before. LEFT, TOP and BOTTOM come from their sides. A hidden drawer takes no clicks, and a page's click and cursor under it work again.
* A primitive added while its window is on screen and built visible (Topside's `playAppear()`) plays the same path: the overlay holds and places it, lays it out, offsets it out to the edge, and the group brings it in. Measured: a drawer pushed by a click over a shown one is 0.91 to 0.93 of the way in at about 0.45 s of 1 s (the same as a hide/show toggle), the drawer under it showing at its left, and lands on top at its place.
* Unshown: a move anywhere else (column, row, grid, fixed, scroll view, tab view, split view): the container positions the view itself, and an offset frame would be put back by the next layout pass, so the view is shown or hidden at once.

# Cursor under a covering view

`AppkitPointer` sets a view's cursor only when the window's content view hit-tests the pointer to that view or something inside it: AppKit fires a tracking area per view, so a page's pointing hand showed through a drawer above it. Checked: the page's pointer cursor does not show over the shown drawer, and shows again once the drawer is hidden.

# Corners and clip

* `applyCorners()`: the layer's `cornerRadius` is the largest radius, `maskedCorners` the corners with a radius (all four when uniform). Core Animation takes one radius, so corners with different non-zero radii are all rounded with the largest. The mask follows the view's geometry: in an unflipped view (plain view, overlay, column, row) the top corners are MaxY, in a flipped one (label, button, text input, slider, scroll view, tab view, text area) MinY. Checked in pixels on both: `'0 0 14 14'` is square on top and rounded at the bottom.
* `applyClip()` sets the view's `clipsToBounds` (ext-appkit a984583), which the layer's `masksToBounds` follows. AppKit turns `clipsToBounds` on for an NSView or NSStackView once its layer has a corner radius (not for an NSTextField), and over a `masksToBounds` set on the layer, so every layer change sets it again from `clip()`: an unclipped column stays unclipped after its corners are set, a clipped one stays clipped through a radius change. An NSStackView's own clipping default is turned off the same way.
* `AppkitImage` always clips (a covering picture is larger than its view), whatever `clip()` says; its corners as any view's.

# The line round a search field

A bezeled NSSearchField on this machine has a bright one-point line round it (#c8c8c8 above, #dddddd below, on a #2a2a2c column; fill #353537). It is macOS's Increase Contrast setting (`com.apple.universalaccess increaseContrast` = 1), not the adapter: a stock field in a Swift AppKit window has it in every variant tried (regular and large, layer-backed or not, inside an `NSVisualEffectView` sidebar, square bezel, explicit dark appearance, each `backgroundStyle`), and the same process started with `-increaseContrast 0` draws the bezel without it (half-point #454547 above, #616162 below, fill unchanged). Nothing is done about it here: it is the user's setting.

The Mac App Store's sidebar field has no such line under the same setting because it is not an NSSearchField bezel. Accessibility shows a group, 200x28, holding a search text field, 142x30, 31 in from the group's edge, with no children; a stock NSSearchField is one element with its search button as a child. Its pixels: fill #333333 on #282828 with a one-pixel #3d3d3d line. The same structure from Topside's primitives gives that look, with no bezel to outline: a row with a background, corner radius, border and minimum height, a borderless button with the `magnifyingglass` symbol, and a plain borderless text input, both centred across the row (seen: 28 high, the field 16 high at its centre, fill #353537, line #4a4a4b, on #2a2a2c).

# Notes

* Resizing the window holds the pump as a divider does (measured by hand 2026-11-22: up to 4.6 s). A slider does not: see Slider.
* **Slider.** `AppkitSlider` takes a left press itself from a local event monitor, where the press lands on the slider (the content view's `hitTest:` gives the slider) and the slider is enabled, and has the cell track it: `startTrackingAt:inView:` on the press, `continueTracking:at:inView:` on each drag, `stopTracking:at:inView:mouseIsUp:` on the release, the points in the slider's coordinates. AppKit's tracking loop never starts, so every drag event comes back to the pump and the value is posted from there, as Qt, GTK and Raven do. The cell moves the value and sends no action, so the slider posts it after each step. A press on the bar away from the knob moves the value there, as AppKit's own tracking does. A slider accepts the first click (`acceptsFirstMouse:` is YES): a press in a window that is not key activates the app and makes the window key first. `tests/Integration/SliderDragTest.php` posts the events to the app's own queue; a timer in `NSEventTrackingRunLoopMode` posts the release should AppKit's loop take a press, so a regression fails instead of waiting.
* **A drag is AppKit's own loop.** The mouse-down's `sendEvent:` returns at release (measured 2026-11-22 on a divider: 664 ms, no pump return), and event monitors see none of it (`NSEvent.h`: "consumed by nested event-tracking loops"). Native callbacks do run inside it: notifications, actions, timers in the common modes (`NSSplitViewDidResizeSubviews`: 21 calls in that drag). So a primitive hears a drag and keeps its value, but the mail waits for release: the event loop cannot be turned from in there (`EventLoop::turn()` sleeps by pumping the toolkit, which would take AppKit's drag events). Read the tracked event with `currentEvent()`; `pressedMouseButtons()` is the hardware's, 0 for posted events. ext-appkit binds no `NSSplitView::setDelegate`.
* Enabled: [the enabled cascade](/architecture/enabled-cascade.md): containers use `CarriesEnabledDown`, labels and buttons `TakesInputFromAbove` (`NSControl::setEnabled`).
* A stack pulls its edges in to its children at hugging 740, just under a child's own 750: a START or END child keeps its natural size across the axis. At 750 the two tied and AppKit stretched the child (seen with a START button in a column, 2026-11-21).
* Opacity `alphaValue`; background and corners on the view's layer, content clipped only with `clip()` (see Corners and clip); minimum size as `>=` constraints; `size()` the frame.
* Transitions: the fade through `NSAnimationContext`, landing on a one-shot `NSTimer`. The 24 pt slide is skipped: an `NSStackView` positions its arranged views itself. A `MOVE_*` plays in an overlay (see Moves); elsewhere it shows or hides at once.
* `nativeFocus()` reads the first responder back (`makeFirstResponder`'s return value is not reliable). `hasFocus()`: the view, or the field editor whose delegate it is, is its window's first responder.

# Checked

Web view and button padding (2026-11-26, real windows through the driver, NTS and ZTS; Pest 231 on both, 8 new): `loadHtml('<title>Hello</title>…', 'https://example.test/page')` posts one `WebViewLoaded` with that URL, `url()` is it, `title()` 'Hello' (it can trail the finish by a moment), `isLoading()` false; `load('file:///nonexistent/x.html')` posts one `WebViewFailed` with the system's reason; a file page reloads and posts again; a removed view posts nothing in 1 s. The YouTube embed (the iframe HTML, base URL the NASA page, 640x360 `minSize`; without it the view was 640x0) posts `WebViewLoaded` and a window screenshot shows the player (title, play button, "Watch on YouTube"), no Error 153, on both. Padding, a borderless blue button, label 'Continue' and trailing `arrow.right`: 76x16 with none; `0 16` 108x16 (+32 wide); `8 16` 108x32 (+32, +16); label 'Continue to the next page' 210x32 (padding kept), back to 108x32; `0 4 0 28` 108x16 (even split); cleared 76x16. Hugging (ext-appkit 7315842), 'Continue' with trailing arrow in a 420x140 window at 2x, gaps measured in the screenshot from the blue button's edge to the first and last light pixel: unpadded 76 wide, title 3 pt from the left and arrow 2 pt from the right (glyph bearings); `0 16` 108 wide, 19 and 20 pt, i.e. 16 plus the same bearings; 'Continue to the next page' 210 wide, 19 and 20. Same on NTS and ZTS; the arrow is inset from the right edge. Pest 231 on both.

Homogeneous (2026-11-26, a scratch real-window harness, 11 checks, all passing on NTS and ZTS; Pest 223 on both): a row of two filling cards off and on, narrower, with a margin, with one hidden; a column's equal heights; off restoring the distribution and the old lengths.

Runs, maximum size, icon position, FIT and pushed drawers (2026-11-25, a scratch real-window harness, 33 checks, all passing on NTS and ZTS; Pest 223 on both): runs' fonts and colours by attribute and in a screenshot, non-ASCII ranges, font, colour, alignment and text changes after runs, wrapping with runs; the 768 column in wide and narrow rooms, END, FILL, none, an overlay child; the trailing arrow on a rounded button through label, colour and symbol changes; a FIT picture in a scroll view in one layout pass; a drawer pushed by a click and the toggle, mid-slide and landed.

Move curve (2026-11-25, a scratch real-window harness, 14 checks, all passing on NTS and ZTS; Pest 223 on both): Topside's two curves; a 1 s MOVE_RIGHT in and out sampled in pixels three times each against the Bézier and against plain easeOut and easeIn; landing and hiding; FADE and SLIDE as before.

Clickable groups and moves (2026-11-25, a scratch real-window harness, 38 checks with pixels and posted clicks, all passing on NTS and ZTS; Pest 223 on both): the recognizer's setup; group, label, image, button, text field, nested and disabled clicks with x, y; the drawer's move in, landing, move out, hiding, the page clickable and its cursor under it; the other three edges; a move in a column shown at once; FADE's presentation opacity rising over its second and SLIDE fading in place as before.

Overlay, corners and clip (2026-11-25, a scratch real-window harness, 39 checks, all passing on NTS and ZTS; Pest 223 on both): the stack's placement after the shared refactor; subview order; the window and the overlay's fitting size with a 3200x2000 picture; the covering picture's frame and no natural size; child placement; corners and clip in pixels on unflipped and flipped views; FILL's cover and crop in pixels; clip through radius changes and toggles; z-order by `hitTest:`; hidden and covering children sizing nothing; padding live; the natural width; focus kept through a reorder; the hero case (320 high with spare room).

Search field look (2026-11-24, 101 checks on NTS and ZTS; the hover checks fail in runs where the user's own pointer or another window gets in the way, and pass alone): a search field is the regular control, large from a minimum height of 30 and regular again below; at 32 high it is 32 high and edits centred, right of its button; borderless keeps the bezel and drops the focus ring, false restores it; a plain field stays regular. Pixels as above, with and without `-increaseContrast 0`. Pest: 223 passed on NTS and ZTS.

Follow-up (2026-11-24, the harness rebuilt, 93 checks, all passing on NTS and ZTS, hover checks skipped only when another app holds activation, none were): a null border colour is the separator colour; the window's content column takes Insets padding (topside 9d9e6f1, no adapter change); a scroll view's content insets are left alone for a document margin; a borderless search field keeps its bezel and its field editor starts at x=26, right of the search button (a frameless one, measured for comparison, at x=0); a #FFFFFF14 fill with radius 8 on a borderless search field, measured in pixels on a dark row: 177 against 129 for a twin with none, its corner 96 as the row; a plain borderless field's background on the layer, back on the field when framed. The screenshot showed the bezeled search field editing "Saturn" right of its magnifier with the cancel button at the end, a rounded translucent fill on a plain borderless field, and separator-coloured borders. Pest: 223 passed on NTS and ZTS.

Look and layout settings (2026-11-24, a scratch real-window harness through these classes, 87 checks, all passing on Homebrew PHP 8.4.27 NTS and ZTS): column and row insets and custom spacing, per-side constraint constants, on-screen moves for a margin, hide, show, reorder, spacing and padding live; CENTER with one margin; grid padding; fixed frame and floor; tab page pins; tooltip; border width, colour and the null colour; the nine named cursors, the frame-resize one, MOVE leaving none; the real pointer moved over a view (posted mouse moves) shows the pointing hand and crosshair, and AppKit's arrow off it and once the cursor is null; a text field shows a cursor set on it; button style, tint, attributed title through label, font and colour changes, DEFAULT back to plain, font, alignment, symbol, file over symbol, none, role keys; search field class and delegate, borderless on and off for both fields, background while borderless, read-only, maximum length left alone; the link writes no colour; the cursor area and monitor go with the primitive. A screenshot showed per-side padding, a 24 pt margin between two labels, a borderless search field, a link-style button with a star symbol in the link colour, bordered buttons (one with green text), and a magenta-coloured link drawn in the link colour. Pest: 223 passed on NTS and ZTS.

List, collection and tree (2026-11-22, a scratch harness, NTS and ZTS, and by screenshot): code changes post nothing; select, open, close and activate post; disabled items post nothing; removal. All sixteen primitives of that day's three batches also render from one Sharp file.

Table and text area (2026-11-22, a scratch harness, NTS and ZTS): fill, focus, code changes post nothing, the user's selection and typing post, line selection, scroll to a line, removal.

Scroll view, tab view, split view and grid (2026-11-22, a scratch harness in a real window, untouched, NTS and ZTS): sizes, fill through a plain row, code changes post nothing, tab choice, removal. The divider dragged through AppKit's own tracking loop by posted events: one `SplitMoved` with the last position, and the pane stays there.

Separator, progress bar, spinner, slider, toggle button, segmented control and image (2026-11-22, a scratch harness, 25 checks in a real window on NTS and ZTS): sizes in a column and a row; code changes post nothing; the user's slide, press and choice post their mail; disabled posts nothing; PNG and SVG show, another file is refused; removal. Looked at in a screenshot.

Text input, combo box, date picker and link (2026-11-21, a scratch real-window harness, 30 checks, active and inactive window): code changes post nothing; typing, Return, option, completion and pick post one mail each; completions keep focus and hide on Esc, choice and focus leaving; disabled posts nothing; removal. The link is not clicked.

Check box, switch and dropdown (2026-11-21, a scratch real-window harness, 11 checks): changes from code post nothing; the user's toggle, flip and choice each post one mail with the new value; new options with a selection post nothing; nothing from inside a disabled column; removal. Driven by performClick and, for the popup, selectItemAtIndex plus sendActionTo.

The real-window harness (a scratch topside-dev, 35 checks) through these classes passes: building, natives inside their containers, fixed frames, label text, alignment and font, a native click posting `ButtonClicked`, the enabled cascade, `focus()` moving between two buttons with `hasFocus()`, reordering, transitions, text colour, removal, close. Commit 6eb1d79.

[^native]: AppkitNative
