# windsms loader

Branded loading animation built from the real logo: the swirl W (same path as
`public/brand/logo/windsms-mark.svg`) and the Sunbeam dot. Pure SVG + CSS, no libraries.
Chosen 26 Dec 2026: **Signature** for the first load, **Breeze** for buttons, inline spinners and slow
page changes. Preview: https://claude.ai/artifact/HAbzCJaFM9tmN5AcEhUdm7 (the Typing version shown there
was not chosen and is not included).

| Variant | What it does | Loop | Use for |
|---|---|---|---|
| `signature` | W writes itself, sun dot drops in, bounces, small ripple; ends as the exact logo | 2.6s | Full-screen first load |
| `breeze` | W writes itself then blows away from the start, sun dot pops; seamless | 1.6s | Buttons, inline, page-change pill |

Breeze Blue on light, white in dark mode (`.dark` on `<html>`, as the app already does).
`tone="current"` takes the text colour (white on a blue button). With Reduce Motion on, both show the
still logo fading gently in and out instead.

## Files

- `resources/js/components/wind-loader.jsx`: `<WindLoader variant="signature|breeze" size={px} tone="brand|current|white" label="Loading" />`.
  `size` is the height, and wins over the size buttons give the icons inside them.
- `resources/js/components/wind-loader.css`: the animation and the nav pill styles (imported by the component).
- `resources/js/components/nav-loader.jsx`: the page-change pill, wired to Inertia router events.
- `resources/js/components/ui/spinner.jsx`: `<Spinner />`, Breeze in the surrounding text colour. Use this in buttons.
- `resources/views/partials/ws-splash.blade.php`: the first-load splash (plain HTML + CSS).
- `public/brand/loader/windsms-loader-signature.svg`, `windsms-loader-breeze.svg`: standalone animated SVGs, not used by the app.

## How it is wired

1. **First load.** `app.blade.php` includes the splash above `@inertia`, so it shows before the JS has downloaded.
   The logo only fades in after 0.3s, and starts drawing then, so fast loads show nothing. `SplashEnd` in `app.jsx`
   removes it once React has put the page on screen.
2. **Page changes.** `NavLoader` sits next to `<App />` and replaces Inertia's thin bar (`progress: false`). It waits
   250ms before showing, then stays at least 400ms. Prefetch and background requests (`showProgress: false`) never
   show it, and neither do form submissions, because the pressed button has its own. It listens to `before` as well as `start`, because opening a page that is still being fetched ahead of
   time sends no `start`; the phone tabs do this on a slow network.
3. **Buttons.** `Spinner` wraps Breeze, so every button that had a spinner has it.

The app always runs light for now, so `app.blade.php` no longer follows the phone's dark setting: the splash would
have been dark and then snapped to a light page. The dark styles are ready for when dark mode is turned on.

## Notes

- `pathLength="100"` on the W lets the CSS draw it without measuring the path, at any size.
- The sun dot stays Sunbeam yellow everywhere, per the brand rules.
- The app renders client-side (`createRoot`, no SSR), so the Blade splash covers the blank first load.
  If SSR is turned on later, the splash only needs to cover hydration.
