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

## Files (added, not wired in yet)

- `resources/js/components/wind-loader.jsx`: `<WindLoader variant="signature|breeze" size={px} tone="brand|current|white" label="Loading" />`
- `resources/js/components/wind-loader.css`: the animation and the nav pill styles (imported by the component).
- `resources/js/components/nav-loader.jsx`: the page-change pill, wired to Inertia router events.
- `resources/views/partials/ws-splash.blade.php`: the first-load splash (plain HTML + CSS).
- `public/brand/loader/windsms-loader-signature.svg`, `windsms-loader-breeze.svg`: standalone animated SVGs.

## Wiring it in

1. **First-load splash.** In `resources/views/app.blade.php`, make this the first line inside `<body>`,
   above `@inertia`:

   ```blade
   @include('partials.ws-splash')
   ```

   It shows before the JS bundle has downloaded. Its background matches the `html` background colours
   already set in that file, so nothing flashes, and the logo only fades in after 0.3s, so fast loads
   show nothing.

2. **Remove the splash and add the nav pill** in `resources/js/app.jsx`:

   ```jsx
   import NavLoader from './components/nav-loader';

   createInertiaApp({
       // ...title, resolve unchanged
       setup({ el, App, props }) {
           createRoot(el).render(
               <StrictMode>
                   <App {...props} />
                   <NavLoader />
               </StrictMode>,
           );
           requestAnimationFrame(() => {
               const splash = document.getElementById('ws-splash');
               if (!splash) return;
               splash.classList.add('is-done');
               setTimeout(() => splash.remove(), 300);
           });
       },
       progress: false, // NavLoader replaces the thin blue bar
   });
   ```

3. **Page changes.** `NavLoader` listens to `router.on('start')` and `router.on('finish')`. It waits
   250ms before showing (fast pages never flash it), then stays at least 400ms (no flicker). It skips
   prefetch and background requests (`showProgress: false`, which Inertia sets for async reloads and
   polling), so polling the campaign progress page won't keep popping it up. Tune with
   `<NavLoader delay={250} minVisible={400} />`. To keep Inertia's thin top bar as well, leave
   `progress: { color: '#1B66C9', delay: 250 }` instead of `false`.

4. **Buttons and inline spinners.** `resources/js/components/ui/spinner.jsx` is the shared spinner
   (lucide `Loader2Icon`, about 23 uses in 18 files on transactional-emails). Swap its body for
   `<WindLoader variant="breeze" tone="current" size={16} className={className} />` and every spinner
   becomes the brand one. Two other `animate-spin` uses outside it need a look by hand.

## Notes

- `pathLength="100"` on the W lets the CSS draw it without measuring the path, at any size.
- The sun dot stays Sunbeam yellow everywhere, per the brand rules.
- The app renders client-side (`createRoot`, no SSR), so the Blade splash covers the blank first load.
  If SSR is turned on later, the splash only needs to cover hydration.
